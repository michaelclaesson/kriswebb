<?php

/**
 * One choice from a fixed list.
 *
 * The list is declared in module.json as "options": { "value": "Label" }. The stored value is
 * always one of the keys; anything else falls back to the default.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Fields;

defined('ABSPATH') || exit;

final class SelectField extends FieldType
{
    public function name(): string
    {
        return 'select';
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
        $options = array_map('strval', array_keys($field['options'] ?? []));
        $value = is_scalar($value) ? (string) $value : '';
        if (in_array($value, $options, true)) {
            return $value;
        }
        $default = isset($field['default']) && is_scalar($field['default']) ? (string) $field['default'] : '';
        return in_array($default, $options, true) ? $default : ($options[0] ?? '');
    }

    public function render(mixed $value, array $field, array $args): string
    {
        return esc_html((string) ($field['options'][$value] ?? ''));
    }
}
