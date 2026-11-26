<?php

/**
 * REST routes of the front-end editor.
 *
 *   GET  /kriswebb/v1/pages/<id>/modules   the modules of a page
 *   POST /kriswebb/v1/pages/<id>/modules   one change: { version, op: { type, ... } }
 *
 * Every request needs the REST nonce and the capability to edit that page. A change is only
 * saved when "version" matches the content on the server (nobody else saved in between), and
 * never while someone else holds the editing lock (see Lock).
 *
 * @package Kriswebb
 */

namespace Kriswebb\Editor;

use WP_Error;
use WP_Post;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

defined('ABSPATH') || exit;

final class RestController
{
    public const ROUTE_NAMESPACE = 'kriswebb/v1';

    public static function register(): void
    {
        // Pages and news items only, like the settings routes.
        $permission = static fn(WP_REST_Request $request) => SettingsController::editable((int) $request['id']) && current_user_can('edit_post', (int) $request['id']);

        register_rest_route(
            self::ROUTE_NAMESPACE,
            '/pages/(?P<id>\d+)/modules',
            [
                [
                    'methods' => WP_REST_Server::READABLE,
                    'permission_callback' => $permission,
                    'callback' => [self::class, 'read'],
                ],
                [
                    'methods' => WP_REST_Server::CREATABLE,
                    'permission_callback' => $permission,
                    'callback' => [self::class, 'change'],
                    'args' => [
                        'version' => [
                            'type' => 'string',
                            'required' => true,
                        ],
                        'op' => [
                            'type' => 'object',
                            'required' => true,
                        ],
                    ],
                ],
            ],
        );
    }

    public static function read(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $post = self::post($request);
        return $post instanceof WP_Error ? $post : new WP_REST_Response(PageModules::describe($post));
    }

    public static function change(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $post = self::post($request);
        if ($post instanceof WP_Error) {
            return $post;
        }
        $locked = Lock::refusal($post->ID, Lock::token($request));
        if ($locked) {
            return $locked;
        }
        if (! hash_equals(PageModules::version($post), (string) $request['version'])) {
            return new WP_Error('kriswebb_conflict', __('The page was changed by someone else.', 'kriswebb'), ['status' => 409]);
        }

        $blocks = PageModules::apply(PageModules::blocks($post), (array) $request['op'], $post->ID);
        if ($blocks instanceof WP_Error) {
            return $blocks;
        }
        $saved = PageModules::save($post, $blocks);
        if ($saved instanceof WP_Error) {
            return $saved;
        }

        return new WP_REST_Response(PageModules::describe(get_post($post->ID)));
    }

    private static function post(WP_REST_Request $request): WP_Post|WP_Error
    {
        $post = get_post((int) $request['id']);
        return $post instanceof WP_Post ? $post : new WP_Error('kriswebb_not_found', __('The page was not found.', 'kriswebb'), ['status' => 404]);
    }
}
