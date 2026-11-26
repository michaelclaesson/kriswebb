<?php

/**
 * REST routes for the settings of one page or news item in the front-end editor.
 *
 *   POST   /kriswebb/v1/posts/<id>   { title, excerpt, categories, pinned, status, locks }   status: publish or draft; locks (administrators): { add, remove, move }
 *   DELETE /kriswebb/v1/posts/<id>                                 moves it to the trash
 *
 * @package Kriswebb
 */

namespace Kriswebb\Editor;

use Kriswebb\Fields\Sanitize;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

defined('ABSPATH') || exit;

final class SettingsController
{
    public static function register(): void
    {
        register_rest_route(
            RestController::ROUTE_NAMESPACE,
            '/posts/(?P<id>\d+)',
            [
                [
                    'methods' => WP_REST_Server::CREATABLE,
                    'permission_callback' => static fn(WP_REST_Request $request) => self::editable((int) $request['id']) && current_user_can('edit_post', (int) $request['id']),
                    'callback' => [self::class, 'update'],
                ],
                [
                    'methods' => WP_REST_Server::DELETABLE,
                    'permission_callback' => static fn(WP_REST_Request $request) => self::editable((int) $request['id']) && current_user_can('delete_post', (int) $request['id']),
                    'callback' => [self::class, 'trash'],
                ],
            ],
        );
    }

    /**
     * Only pages and news items. The front page and the news page cannot be removed or unpublished here.
     */
    public static function editable(int $id): bool
    {
        $post = get_post($id);
        return $post && in_array($post->post_type, ['page', 'post'], true);
    }

    /**
     * Whether the page is one the site depends on (front page, news page).
     */
    public static function isEssential(int $id): bool
    {
        return in_array($id, [(int) get_option('page_on_front'), (int) get_option('page_for_posts')], true);
    }

    public static function update(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $post = get_post((int) $request['id']);
        $locked = Lock::refusal($post->ID, Lock::token($request));
        if ($locked) {
            return $locked;
        }
        $data = ['ID' => $post->ID];

        if (isset($request['title'])) {
            $title = Sanitize::text($request['title']);
            if ('' === $title) {
                return new WP_Error('kriswebb_no_title', __('A heading is needed.', 'kriswebb'), ['status' => 400]);
            }
            $data['post_title'] = $title;
        }
        if (isset($request['excerpt']) && 'post' === $post->post_type) {
            $data['post_excerpt'] = NewContent::excerpt($request['excerpt']);
        }
        if (isset($request['categories']) && 'post' === $post->post_type) {
            // An empty list leaves WordPress to use the default category.
            $data['post_category'] = NewContent::categories($request['categories']);
        }
        if (isset($request['status']) && in_array($request['status'], ['publish', 'draft'], true) && $request['status'] !== $post->post_status) {
            if (self::isEssential($post->ID) || ('publish' === $request['status'] && ! current_user_can('publish_post', $post->ID))) {
                return new WP_Error('kriswebb_forbidden', __('The status of this page cannot be changed.', 'kriswebb'), ['status' => 403]);
            }
            $data['post_status'] = $request['status'];
        }

        // Pinned news is WordPress's own "sticky" setting. Pinning is a publishing decision.
        $pin = null;
        if (isset($request['pinned']) && 'post' === $post->post_type) {
            if (! current_user_can('publish_post', $post->ID)) {
                return Permissions::forbidden(__('You are not allowed to pin news.', 'kriswebb'));
            }
            $pin = rest_sanitize_boolean($request['pinned']);
        }

        // The locks for editors are an administrator's: anyone else asking for them is refused.
        $locks = $request['locks'];
        if (null !== $locks && ! Permissions::isAdmin()) {
            return Permissions::forbidden(__('Only an administrator can lock this page.', 'kriswebb'));
        }

        $result = wp_update_post(wp_slash($data), true);
        if ($result instanceof WP_Error) {
            return $result;
        }
        if (null !== $pin) {
            $pin ? stick_post($post->ID) : unstick_post($post->ID);
        }
        if (is_array($locks)) {
            Permissions::savePageLocks($post->ID, $locks);
        }
        \Kriswebb\Theme\Cache::purge();

        return new WP_REST_Response(
            [
                'status' => get_post_status($post->ID),
                'url' => (string) get_permalink($post->ID),
            ],
        );
    }

    public static function trash(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $id = (int) $request['id'];
        if (self::isEssential($id)) {
            return new WP_Error('kriswebb_forbidden', __('This page cannot be removed.', 'kriswebb'), ['status' => 403]);
        }
        $locked = Lock::refusal($id, Lock::token($request));
        if ($locked) {
            return $locked;
        }
        if (! wp_trash_post($id)) {
            return new WP_Error('kriswebb_failed', __('The page could not be removed.', 'kriswebb'), ['status' => 500]);
        }
        \Kriswebb\Theme\Cache::purge();
        return new WP_REST_Response(['url' => home_url('/')]);
    }
}
