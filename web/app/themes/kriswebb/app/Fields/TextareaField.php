<?php

/**
 * Plain text over several lines. A blank line starts a new paragraph. No formatting.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Fields;

defined('ABSPATH') || exit;

final class TextareaField extends FieldType
{
    public function name(): string
    {
        return 'textarea';
    }

    public function attributeType(): string
    {
        return 'string';
    }

    public function emptyValue(): mixed
    {
        return '';
    }

    public function sanitize(mixed $value, array $field): mixed
    {
        return is_scalar($value) ? trim(sanitize_textarea_field(wp_specialchars_decode((string) $value, ENT_QUOTES))) : '';
    }

    public function render(mixed $value, array $field, array $args): string
    {
        return '' === $value ? '' : trim(wpautop(esc_html($value)));
    }
}
