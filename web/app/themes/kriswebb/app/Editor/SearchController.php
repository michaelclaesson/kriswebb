<?php

/**
 * REST route that finds pages and news items by title, for the link fields in the front-end editor.
 *
 *   GET /kriswebb/v1/search?q=<text>   up to 10 published pages and news items; without text the latest
 *
 * @package Kriswebb
 */

namespace Kriswebb\Editor;

use WP_Query;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

defined('ABSPATH') || exit;

final class SearchController
{
    public static function register(): void
    {
        register_rest_route(
            RestController::ROUTE_NAMESPACE,
            '/search',
            [
                'methods' => WP_REST_Server::READABLE,
                'permission_callback' => static fn() => current_user_can('edit_posts'),
                'callback' => [self::class, 'search'],
            ],
        );
    }

    public static function search(WP_REST_Request $request): WP_REST_Response
    {
        $text = trim(sanitize_text_field((string) $request['q']));
        $query = new WP_Query(
            [
                'post_type' => ['page', 'post'],
                'post_status' => 'publish',
                'posts_per_page' => 10,
                's' => $text,
                'orderby' => '' === $text ? 'modified' : 'relevance',
                'order' => 'DESC',
                'no_found_rows' => true,
                'ignore_sticky_posts' => true,
            ],
        );
        $items = array_map(
            static fn(\WP_Post $post) => [
                'id' => $post->ID,
                'title' => get_the_title($post),
                'type' => $post->post_type,
                'url' => (string) get_permalink($post),
            ],
            $query->posts,
        );
        return new WP_REST_Response($items);
    }
}
