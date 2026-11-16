<?php

/**
 * The editing lock: one person at a time edits a page or news item. It is the WordPress post lock
 * (the `_edit_lock` meta), so the admin screen of the page and the front-end editor respect each other.
 *
 *   GET  /kriswebb/v1/posts/<id>/lock   who is editing, and the version of the content
 *   POST /kriswebb/v1/posts/<id>/lock   keeps the lock of the current user alive
 *
 * The lock is taken and released by the editing session (VersionsController::session). A lock that
 * is not renewed runs out by itself (the WordPress window, 150 seconds).
 *
 * WordPress locks per user. The same person in two tabs would get past that, so the lock also
 * remembers which tab took it: every page load sends its own token in the X-Kriswebb-Lock header.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Editor;

use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
use WP_User;

defined('ABSPATH') || exit;

final class Lock
{
    /** Who may take over a lock that someone else holds. */
    private const TAKE_OVER_CAPABILITY = 'manage_options';

    /** Post meta with the token of the tab that holds the lock. */
    private const TOKEN_META = '_kriswebb_edit_lock_tab';

    public static function register(): void
    {
        $permission = static fn(WP_REST_Request $request) => SettingsController::editable((int) $request['id']) && current_user_can('edit_post', (int) $request['id']);

        register_rest_route(
            RestController::ROUTE_NAMESPACE,
            '/posts/(?P<id>\d+)/lock',
            [
                [
                    'methods' => WP_REST_Server::READABLE,
                    'permission_callback' => $permission,
                    'callback' => static fn(WP_REST_Request $request) => new WP_REST_Response(self::status((int) $request['id'], self::token($request))),
                ],
                [
                    'methods' => WP_REST_Server::CREATABLE,
                    'permission_callback' => $permission,
                    'callback' => static fn(WP_REST_Request $request) => self::acquire((int) $request['id'], self::token($request)) ?? new WP_REST_Response(['ok' => true]),
                ],
            ],
        );
    }

    /**
     * The token of the tab a request comes from. Empty when it sent none.
     */
    public static function token(WP_REST_Request $request): string
    {
        return substr((string) preg_replace('/[^A-Za-z0-9-]/', '', (string) $request->get_header('x_kriswebb_lock')), 0, 64);
    }

    /**
     * What a page that is open needs to know: who else is editing (holder; null when nobody is),
     * and whether the content changed.
     *
     * @return array{holder:?array<string,mixed>,version:string}
     */
    public static function status(int $post_id, string $token = ''): array
    {
        $refusal = self::refusal($post_id, $token);
        return [
            'holder' => $refusal ? array_diff_key($refusal->get_error_data(), ['status' => 0]) : null,
            'version' => PageModules::version(get_post($post_id)),
        ];
    }

    /**
     * The other person who is editing the post right now, if there is one.
     */
    public static function holder(int $post_id): ?WP_User
    {
        self::load();
        $user_id = wp_check_post_lock($post_id);
        $user = $user_id ? get_userdata($user_id) : false;
        return $user ?: null;
    }

    /**
     * The user who last held the lock, also when it has run out. 0 when there is none.
     */
    public static function lastHolderId(int $post_id): int
    {
        $lock = explode(':', (string) get_post_meta($post_id, '_edit_lock', true));
        return (int) ($lock[1] ?? 0);
    }

    /**
     * Takes or renews the lock for the current user. Refused while someone else holds it, unless
     * the user asks to take it over and may do so.
     */
    public static function acquire(int $post_id, string $token, bool $take_over = false): ?WP_Error
    {
        $refusal = self::refusal($post_id, $token);
        if ($refusal && ! ($take_over && $refusal->get_error_data()['canTakeOver'])) {
            return $refusal;
        }
        wp_set_post_lock($post_id);
        update_post_meta($post_id, self::TOKEN_META, $token);
        return null;
    }

    /**
     * The error to answer with when the post is being edited somewhere else: by another person, or
     * by the same person in another tab. Null when the request may change the post.
     */
    public static function refusal(int $post_id, string $token): ?WP_Error
    {
        $holder = self::holder($post_id);
        if ($holder) {
            return new WP_Error(
                'kriswebb_locked',
                /* translators: %s: name of the person editing the page */
                sprintf(__('%s is editing this page right now.', 'kriswebb'), $holder->display_name),
                [
                    'status' => 423,
                    'name' => $holder->display_name,
                    'mine' => false,
                    'canTakeOver' => current_user_can(self::TAKE_OVER_CAPABILITY),
                ],
            );
        }
        $tab = (string) get_post_meta($post_id, self::TOKEN_META, true);
        if ('' !== $tab && $tab !== $token && self::ownLockActive($post_id)) {
            // Your own lock is yours to take over.
            return new WP_Error(
                'kriswebb_locked',
                __('You are editing this page in another tab or window.', 'kriswebb'),
                [
                    'status' => 423,
                    'name' => '',
                    'mine' => true,
                    'canTakeOver' => true,
                ],
            );
        }
        return null;
    }

    /**
     * Gives the lock up, if the tab the request comes from is the one holding it.
     */
    public static function release(int $post_id, string $token): void
    {
        if (self::lastHolderId($post_id) === get_current_user_id() && ! self::refusal($post_id, $token)) {
            delete_post_meta($post_id, '_edit_lock');
            delete_post_meta($post_id, self::TOKEN_META);
        }
    }

    /**
     * Whether the current user holds a lock that has not run out.
     */
    private static function ownLockActive(int $post_id): bool
    {
        $lock = explode(':', (string) get_post_meta($post_id, '_edit_lock', true));
        /** This filter is documented in wp-admin/includes/ajax-actions.php */
        $window = (int) apply_filters('wp_check_post_lock_window', 150);
        return (int) ($lock[1] ?? 0) === get_current_user_id() && (int) $lock[0] > time() - $window;
    }

    /**
     * The lock functions of WordPress live in an admin file.
     */
    private static function load(): void
    {
        if (! function_exists('wp_check_post_lock')) {
            require_once ABSPATH . 'wp-admin/includes/post.php';
        }
    }
}
