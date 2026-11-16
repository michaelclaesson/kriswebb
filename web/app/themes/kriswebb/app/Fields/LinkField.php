<?php

/**
 * A link: address and link text.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Fields;

defined('ABSPATH') || exit;

final class LinkField extends FieldType
{
    public function name(): string
    {
        return 'link';
    }

    public function attributeType(): string
    {
        return 'object';
    }

    public function emptyValue(): mixed
    {
        return [
            'url' => '',
            'label' => '',
            'postId' => 0,
        ];
    }

    public function sanitize(mixed $value, array $field): mixed
    {
        $value = is_array($value) ? $value : [];
        $post_id = absint($value['postId'] ?? 0);
        $url = Sanitize::url($value['url'] ?? '');
        if ($post_id) {
            // A link to a page or news item of the site follows it when it is renamed or moved.
            // If it has been removed or unpublished the link is left out rather than led to an error page.
            $target = get_post($post_id);
            $url = self::isLinkable($target) ? (string) get_permalink($target) : '';
        }
        return [
            'url' => $url,
            'label' => Sanitize::text($value['label'] ?? ''),
            'postId' => $post_id,
        ];
    }

    /**
     * Whether a post is a published page or news item, which is what a link can point to.
     */
    public static function isLinkable(?\WP_Post $post): bool
    {
        return $post instanceof \WP_Post && in_array($post->post_type, ['page', 'post'], true) && 'publish' === $post->post_status;
    }

    /**
     * The editor also needs the title of the page the link points to.
     */
    public function editorValue(mixed $value, array $field): mixed
    {
        $target = $value['postId'] ? get_post($value['postId']) : null;
        $linkable = self::isLinkable($target);
        $value['postTitle'] = $linkable ? get_the_title($target) : '';
        $value['postType'] = $linkable ? $target->post_type : '';
        return $value;
    }

    /**
     * Renders nothing unless both the address and the link text are filled in.
     */
    public function render(mixed $value, array $field, array $args): string
    {
        if ('' === $value['url'] || '' === $value['label']) {
            return '';
        }
        $class = empty($args['class']) ? '' : ' class="' . esc_attr($args['class']) . '"';
        return '<a' . $class . ' href="' . esc_url($value['url']) . '">' . esc_html($value['label']) . '</a>';
    }
}
