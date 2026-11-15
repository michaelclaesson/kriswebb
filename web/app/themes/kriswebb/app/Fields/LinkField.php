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
        ];
    }

    public function sanitize(mixed $value, array $field): mixed
    {
        $value = is_array($value) ? $value : [];
        return [
            'url' => Sanitize::url($value['url'] ?? ''),
            'label' => Sanitize::text($value['label'] ?? ''),
        ];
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
