<?php

/**
 * REST routes for the news categories in the front-end editor.
 *
 *   GET    /kriswebb/v1/categories          all categories
 *   POST   /kriswebb/v1/categories          { name }   adds one
 *   POST   /kriswebb/v1/categories/<id>     { name }   renames one
 *   DELETE /kriswebb/v1/categories/<id>                removes one; its news moves to the default category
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

final class CategoriesController
{
    public static function register(): void
    {
        $permission = static fn() => current_user_can('manage_categories');
        register_rest_route(
            RestController::ROUTE_NAMESPACE,
            '/categories',
            [
                [
                    'methods' => WP_REST_Server::READABLE,
                    'permission_callback' => $permission,
                    'callback' => static fn() => new WP_REST_Response(self::all()),
                ],
                [
                    'methods' => WP_REST_Server::CREATABLE,
                    'permission_callback' => $permission,
                    'callback' => [self::class, 'create'],
                ],
            ],
        );
        register_rest_route(
            RestController::ROUTE_NAMESPACE,
            '/categories/(?P<id>\d+)',
            [
                [
                    'methods' => WP_REST_Server::CREATABLE,
                    'permission_callback' => $permission,
                    'callback' => [self::class, 'rename'],
                ],
                [
                    'methods' => WP_REST_Server::DELETABLE,
                    'permission_callback' => $permission,
                    'callback' => [self::class, 'delete'],
                ],
            ],
        );
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function all(): array
    {
        $default = (int) get_option('default_category');
        return array_map(
            static fn(\WP_Term $term) => [
                'id' => $term->term_id,
                'name' => $term->name,
                'count' => (int) $term->count,
                'isDefault' => $term->term_id === $default,
            ],
            get_categories(['hide_empty' => false]),
        );
    }

    private static function name(WP_REST_Request $request): string|WP_Error
    {
        $name = Sanitize::text($request['name'] ?? '');
        return '' === $name ? new WP_Error('kriswebb_no_name', __('A name is needed.', 'kriswebb'), ['status' => 400]) : $name;
    }

    public static function create(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $name = self::name($request);
        if ($name instanceof WP_Error) {
            return $name;
        }
        $result = wp_insert_term($name, 'category');
        if ($result instanceof WP_Error) {
            return new WP_Error('kriswebb_category', 'term_exists' === $result->get_error_code() ? __('A category with that name already exists.', 'kriswebb') : $result->get_error_message(), ['status' => 400]);
        }
        \Kriswebb\Theme\Cache::purge();
        return new WP_REST_Response(self::all());
    }

    public static function rename(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $name = self::name($request);
        if ($name instanceof WP_Error) {
            return $name;
        }
        $result = wp_update_term((int) $request['id'], 'category', ['name' => $name]);
        if ($result instanceof WP_Error) {
            return new WP_Error('kriswebb_category', 'duplicate_term_slug' === $result->get_error_code() ? __('A category with that name already exists.', 'kriswebb') : $result->get_error_message(), ['status' => 400]);
        }
        \Kriswebb\Theme\Cache::purge();
        return new WP_REST_Response(self::all());
    }

    public static function delete(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $id = (int) $request['id'];
        if ($id === (int) get_option('default_category')) {
            return new WP_Error('kriswebb_forbidden', __('The default category cannot be removed.', 'kriswebb'), ['status' => 403]);
        }
        $result = wp_delete_term($id, 'category');
        if (true !== $result) {
            return new WP_Error('kriswebb_failed', __('The category could not be removed.', 'kriswebb'), ['status' => 500]);
        }
        \Kriswebb\Theme\Cache::purge();
        return new WP_REST_Response(self::all());
    }
}
