<?php

/**
 * Plain text on one line.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Fields;

defined('ABSPATH') || exit;

final class TextField extends FieldType
{
    public function name(): string
    {
        return 'text';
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
        return Sanitize::text($value);
    }

    public function render(mixed $value, array $field, array $args): string
    {
        // The stored text may contain entities (see Sanitize::text); esc_html does not double encode.
        return esc_html($value);
    }
}
