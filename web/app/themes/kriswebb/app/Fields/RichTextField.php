<?php

/**
 * Text with paragraphs, emphasis, lists and links. With "variant": "full" in module.json it
 * also has headings (levels 2 to 4) and quotes.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Fields;

defined('ABSPATH') || exit;

final class RichTextField extends FieldType
{
    public function name(): string
    {
        return 'richtext';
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
        return Sanitize::richText($value, self::isFull($field));
    }

    public function render(mixed $value, array $field, array $args): string
    {
        return '' === $value ? '' : trim(wpautop(Sanitize::richText($value, self::isFull($field))));
    }

    /**
     * @param array<string,mixed> $field Field declaration.
     */
    private static function isFull(array $field): bool
    {
        return 'full' === ($field['variant'] ?? '');
    }
}
