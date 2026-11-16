<?php

/**
 * REST route for the global notice in the front-end editor.
 *
 *   POST /kriswebb/v1/notice   { enabled, values }   values are the fields of the banner module
 *
 * @package Kriswebb
 */

namespace Kriswebb\Editor;

use Kriswebb\Theme\GlobalNotice;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

defined('ABSPATH') || exit;

final class NoticeController
{
    public static function register(): void
    {
        register_rest_route(
            RestController::ROUTE_NAMESPACE,
            '/notice',
            [
                'methods' => WP_REST_Server::CREATABLE,
                'permission_callback' => static fn() => self::allowed(),
                'callback' => [self::class, 'update'],
            ],
        );
    }

    public static function allowed(): bool
    {
        return current_user_can('edit_pages');
    }

    public static function update(WP_REST_Request $request): WP_REST_Response
    {
        $values = $request['values'];
        GlobalNotice::save(! empty($request['enabled']), is_array($values) ? $values : []);
        return new WP_REST_Response(['enabled' => GlobalNotice::isShown()]);
    }
}
