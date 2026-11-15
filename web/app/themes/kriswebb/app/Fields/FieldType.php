<?php

/**
 * Base class for field types.
 *
 * A field type is defined once and is then available to every module. It says how the value is
 * stored (block attribute type), sanitized on the server and rendered as HTML. Modules only
 * declare fields as data in module.json; they never write their own sanitizing.
 *
 * The control of each type in the front-end editor is in src/js/editor/fields.js.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Fields;

defined('ABSPATH') || exit;

abstract class FieldType
{
    /**
     * Name used as "type" in module.json.
     */
    abstract public function name(): string;

    /**
     * JSON schema type of the stored value (block attribute).
     */
    abstract public function attributeType(): string;

    /**
     * The value of an empty field.
     */
    abstract public function emptyValue(): mixed;

    /**
     * Sanitizes a raw value. Always runs on the server, on save and again on output.
     *
     * @param mixed               $value Raw value.
     * @param array<string,mixed> $field Field declaration.
     */
    abstract public function sanitize(mixed $value, array $field): mixed;

    /**
     * Renders a sanitized value as safe HTML.
     *
     * @param mixed               $value Sanitized value.
     * @param array<string,mixed> $field Field declaration.
     * @param array<string,mixed> $args  Options from the template, for example "class".
     */
    abstract public function render(mixed $value, array $field, array $args): string;

    /**
     * The field declaration as the front-end editor needs it. Types may add display data (for
     * example the drawings of icons).
     *
     * @param array<string,mixed> $field Field declaration.
     * @return array<string,mixed>
     */
    public function editorDeclaration(array $field): array
    {
        return $field;
    }

    /**
     * The value as the front-end editor needs it. Types may add display data (for example an
     * image address); anything extra is dropped again by sanitize() when the value is saved.
     *
     * @param mixed               $value Sanitized value.
     * @param array<string,mixed> $field Field declaration.
     */
    public function editorValue(mixed $value, array $field): mixed
    {
        return $value;
    }
}
