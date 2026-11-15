<?php

/**
 * REST routes for creating a page or a news item from the front-end editor.
 *
 *   POST /kriswebb/v1/pages   { title, content, status }
 *   POST /kriswebb/v1/news    { title, excerpt, content, categories[], status }
 *
 * @package Kriswebb
 */

namespace Kriswebb\Editor;

use WP_REST_Server;

defined('ABSPATH') || exit;

final class CreateController
{
    public static function register(): void
    {
        foreach ([
            '/pages' => ['page', 'edit_pages'],
            '/news' => ['post', 'edit_posts'],
        ] as $route => $settings) {
            list($post_type, $capability) = $settings;
            register_rest_route(
                RestController::ROUTE_NAMESPACE,
                $route,
                [
                    'methods' => WP_REST_Server::CREATABLE,
                    'permission_callback' => static fn() => current_user_can($capability),
                    'callback' => static fn($request) => NewContent::create($post_type, $request),
                ],
            );
        }
    }
}
