<?php

/**
 * Creates pages and news items from the front-end editor.
 *
 * Both are ordinary WordPress posts whose content is built from our modules: a new one starts
 * with one Rich text module holding the text that was written in the dialog. Everything is
 * sanitized here, whatever the client sent.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Editor;

use Kriswebb\Fields\Sanitize;
use Kriswebb\Modules\Modules;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

defined('ABSPATH') || exit;

final class NewContent
{
    /**
     * Creates a page ("page") or a news item ("post").
     *
     * A request has: title, content (HTML from the rich text editor), status and, for news,
     * excerpt and categories. Someone who may not publish saves a draft, whatever was asked for.
     *
     * @param string          $post_type "page" or "post".
     * @param WP_REST_Request $request   The request.
     */
    public static function create(string $post_type, WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $title = Sanitize::text($request['title'] ?? '');
        if ('' === $title) {
            return new WP_Error('kriswebb_no_title', __('A heading is needed.', 'kriswebb'), ['status' => 400]);
        }

        $publish = 'publish' === ($request['status'] ?? '') && current_user_can(get_post_type_object($post_type)->cap->publish_posts);
        $status = $publish ? 'publish' : 'draft';

        $data = [
            'post_type' => $post_type,
            'post_status' => $status,
            'post_title' => $title,
            'post_content' => self::content((string) ($request['content'] ?? '')),
        ];
        if ('post' === $post_type) {
            $data['post_excerpt'] = self::excerpt($request['excerpt'] ?? '');
            $data['post_category'] = self::categories($request['categories'] ?? []);
        }

        $id = wp_insert_post(wp_slash($data), true);
        if ($id instanceof WP_Error) {
            return $id;
        }
        \Kriswebb\Theme\Cache::purge();

        return new WP_REST_Response(
            [
                'id' => $id,
                'status' => $status,
                'url' => (string) get_permalink($id),
            ],
            201,
        );
    }

    /**
     * Block markup for a new item: a Rich text module with the text, or nothing when it is empty.
     *
     * @param string $html Rich text from the editor (not trusted).
     */
    public static function content(string $html): string
    {
        $module = Modules::all()['richtext'] ?? null;
        if (! $module || '' === Sanitize::richText($html, true)) {
            return '';
        }
        return serialize_block(Modules::newBlock($module, $module->sanitizeAttributes(['body' => $html])));
    }

    public static function excerpt(mixed $value): string
    {
        return is_scalar($value) ? sanitize_textarea_field(wp_specialchars_decode((string) $value, ENT_QUOTES)) : '';
    }

    /**
     * @param mixed $ids Raw category ids.
     * @return int[]
     */
    private static function categories(mixed $ids): array
    {
        $categories = [];
        foreach ((array) $ids as $id) {
            if (is_scalar($id) && term_exists((int) $id, 'category')) {
                $categories[] = (int) $id;
            }
        }
        return $categories;
    }
}
