<?php

/**
 * REST route for the header and footer in the front-end editor. It saves the same settings as
 * the Customizer: logo, dark mode logo, site name and the footer texts.
 *
 *   POST /kriswebb/v1/site   { logo, logoDark, name, showMenu, burger, col1, col2, copy }   logo and logoDark are attachment ids
 *
 * @package Kriswebb
 */

namespace Kriswebb\Editor;

use Kriswebb\Fields\Sanitize;
use Kriswebb\Theme\Footer;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

defined('ABSPATH') || exit;

final class SiteController
{
    public static function register(): void
    {
        register_rest_route(
            RestController::ROUTE_NAMESPACE,
            '/site',
            [
                'methods' => WP_REST_Server::CREATABLE,
                'permission_callback' => static fn() => self::allowed(),
                'callback' => [self::class, 'update'],
            ],
        );
    }

    /**
     * The same right the Customizer asks for.
     */
    public static function allowed(): bool
    {
        return current_user_can('customize');
    }

    /**
     * What the dialog needs: where to save and the current values.
     *
     * @return array<string,mixed>
     */
    public static function data(): array
    {
        $defaults = Footer::defaults();
        return [
            'path' => '/' . RestController::ROUTE_NAMESPACE . '/site',
            'values' => [
                'name' => get_option('blogname'),
                'burger' => (bool) get_theme_mod('kriswebb_mainmenu_burger', false),
                'showMenu' => (bool) get_theme_mod('kriswebb_show_mainmenu', true),
                'logo' => self::image((int) get_theme_mod('custom_logo')),
                'logoDark' => self::image((int) get_theme_mod('kriswebb_logo_dark')),
                'col1' => (string) get_theme_mod('kriswebb_footer_col1', $defaults['kriswebb_footer_col1']),
                'col2' => (string) get_theme_mod('kriswebb_footer_col2', $defaults['kriswebb_footer_col2']),
                'copy' => (string) get_theme_mod('kriswebb_footer_copy', $defaults['kriswebb_footer_copy']),
            ],
            'hasMainMenu' => has_nav_menu('mainmenu'),
            'menus' => [
                'url' => admin_url('nav-menus.php'),
            ],
        ];
    }

    /**
     * @return array{id:int,url:string}
     */
    private static function image(int $id): array
    {
        $url = $id ? wp_get_attachment_image_url($id, 'medium') : '';
        return ['id' => $url ? $id : 0, 'url' => (string) $url];
    }

    private static function attachment(mixed $value): int
    {
        $id = absint(is_array($value) ? ($value['id'] ?? 0) : 0);
        return ($id && wp_attachment_is_image($id)) ? $id : 0;
    }

    public static function update(WP_REST_Request $request): WP_REST_Response
    {
        if (isset($request['name'])) {
            $name = Sanitize::text($request['name']);
            if ('' !== $name) {
                update_option('blogname', $name);
            }
        }
        if (isset($request['showMenu'])) {
            set_theme_mod('kriswebb_show_mainmenu', rest_sanitize_boolean($request['showMenu']));
        }
        if (isset($request['burger'])) {
            set_theme_mod('kriswebb_mainmenu_burger', rest_sanitize_boolean($request['burger']));
        }
        if (isset($request['logo'])) {
            $logo = self::attachment($request['logo']);
            $logo ? set_theme_mod('custom_logo', $logo) : remove_theme_mod('custom_logo');
        }
        if (isset($request['logoDark'])) {
            set_theme_mod('kriswebb_logo_dark', self::attachment($request['logoDark']));
        }
        // An empty footer field is saved as empty: that hides the part (the default is not used again).
        if (isset($request['col1'])) {
            set_theme_mod('kriswebb_footer_col1', wp_kses_post((string) $request['col1']));
        }
        if (isset($request['col2'])) {
            set_theme_mod('kriswebb_footer_col2', wp_kses_post((string) $request['col2']));
        }
        if (isset($request['copy'])) {
            set_theme_mod('kriswebb_footer_copy', Sanitize::text($request['copy']));
        }
        \Kriswebb\Theme\Cache::purge();

        return new WP_REST_Response(['saved' => true]);
    }
}
