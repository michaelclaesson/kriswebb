<?php

/**
 * An image from the media library, with alt text or marked as decorative.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Fields;

defined('ABSPATH') || exit;

final class ImageField extends FieldType
{
    public function name(): string
    {
        return 'image';
    }

    public function attributeType(): string
    {
        return 'object';
    }

    public function emptyValue(): mixed
    {
        return [
            'id' => 0,
            'alt' => '',
            'decorative' => false,
        ];
    }

    public function sanitize(mixed $value, array $field): mixed
    {
        $value = is_array($value) ? $value : [];
        $id = absint($value['id'] ?? 0);
        if ($id && ! wp_attachment_is_image($id)) {
            $id = 0;
        }
        return [
            'id' => $id,
            'alt' => Sanitize::text($value['alt'] ?? ''),
            'decorative' => ! empty($value['decorative']),
        ];
    }

    /**
     * A decorative image gets an empty alt so screen readers skip it (WCAG 1.1.1).
     */
    public function render(mixed $value, array $field, array $args): string
    {
        if (! $value['id']) {
            return '';
        }
        $attr = ['alt' => $value['decorative'] ? '' : $value['alt']];
        foreach (['class', 'sizes', 'loading', 'fetchpriority'] as $name) {
            if (! empty($args[$name])) {
                $attr[$name] = $args[$name];
            }
        }
        return wp_get_attachment_image($value['id'], $args['size'] ?? 'large', false, $attr);
    }

    /**
     * Adds the address of a preview image.
     */
    public function editorValue(mixed $value, array $field): mixed
    {
        $value['url'] = $value['id'] ? (string) wp_get_attachment_image_url($value['id'], 'medium') : '';
        return $value;
    }
}
