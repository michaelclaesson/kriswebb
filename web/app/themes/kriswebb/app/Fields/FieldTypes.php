<?php

/**
 * Registry of field types, and the operations on field declarations and values.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Fields;

defined('ABSPATH') || exit;

final class FieldTypes
{
    /**
     * @var array<string,FieldType>|null
     */
    private static ?array $types = null;

    /**
     * All field types by name.
     *
     * @return array<string,FieldType>
     */
    public static function all(): array
    {
        if (null === self::$types) {
            /**
             * Filters the field types. A type added here is available to all modules.
             *
             * @param FieldType[] $types Field types.
             */
            $types = apply_filters(
                'kriswebb_field_types',
                [new TextField(), new SelectField(), new TextareaField(), new IconField(), new RichTextField(), new LinkField(), new ImageField(), new RepeaterField()],
            );

            self::$types = [];
            foreach ($types as $type) {
                if ($type instanceof FieldType) {
                    self::$types[$type->name()] = $type;
                }
            }
        }
        return self::$types;
    }

    /**
     * Validates field declarations (from module.json) and fills in what is left out.
     * Fields with an unknown type are dropped.
     *
     * @param mixed $fields Field name to declaration.
     * @return array<string,array<string,mixed>>
     */
    public static function normalize(mixed $fields): array
    {
        $types = self::all();
        $result = [];
        foreach (is_array($fields) ? $fields : [] as $name => $field) {
            $type = is_array($field) ? ($types[$field['type'] ?? ''] ?? null) : null;
            if (! $type || ! is_string($name) || ! preg_match('/^[a-z][a-zA-Z0-9]*$/', $name)) {
                continue;
            }
            $field['label'] = isset($field['label']) ? (string) $field['label'] : $name;
            $field['help'] = isset($field['help']) ? (string) $field['help'] : '';
            // "showIf": the editor shows the field only when other fields have these values, for example {"display": "cards"}.
            $conditions = self::conditions($field['showIf'] ?? null);
            unset($field['showIf']);
            if ($conditions) {
                $field['showIf'] = $conditions;
            }
            // Sub-fields (repeater rows) follow the same rules.
            if (isset($field['fields'])) {
                $field['fields'] = self::normalize($field['fields']);
            }
            // Options named by a source (for example "categories") are resolved here.
            if (isset($field['options']) && is_string($field['options'])) {
                $field['options'] = self::optionsFromSource($field['options']);
            }
            $field['default'] = $type->sanitize($field['default'] ?? $type->emptyValue(), $field);
            $result[$name] = $field;
        }
        return $result;
    }

    /**
     * Keeps the usable part of a "showIf" declaration: field name to a value or a list of values.
     *
     * @param mixed $value Raw declaration.
     * @return array<string,string|string[]>
     */
    private static function conditions(mixed $value): array
    {
        $result = [];
        foreach (is_array($value) ? $value : [] as $name => $expected) {
            if (! is_string($name) || ! preg_match('/^[a-z][a-zA-Z0-9]*$/', $name)) {
                continue;
            }
            $list = array_values(array_filter(array_map('strval', array_filter((array) $expected, 'is_scalar')), static fn($v) => '' !== $v));
            if ($list) {
                $result[$name] = 1 === count($list) ? $list[0] : $list;
            }
        }
        return $result;
    }

    /**
     * Options for a select field whose list comes from the site, for example the categories.
     *
     * @param string $source Source name from module.json.
     * @return array<string,string> Value to label.
     */
    private static function optionsFromSource(string $source): array
    {
        $options = [];
        if ('categories' === $source) {
            $options[''] = __('All categories', 'kriswebb');
            foreach (get_categories(['hide_empty' => false]) as $category) {
                $options[(string) $category->term_id] = $category->name;
            }
        }
        /**
         * Filters the options of a select field with a named source.
         *
         * @param array<string,string> $options Value to label.
         * @param string               $source  Source name.
         */
        return apply_filters('kriswebb_select_sources', $options, $source);
    }

    /**
     * Sanitizes one value against its field declaration.
     *
     * @param array<string,mixed> $field Normalized field declaration.
     * @param mixed               $value Raw value.
     */
    public static function sanitize(array $field, mixed $value): mixed
    {
        return self::all()[$field['type']]->sanitize($value, $field);
    }

    /**
     * Sanitizes a set of values against field declarations.
     *
     * Unknown keys are dropped. A missing value gets the default of the field; a value that is
     * present but empty stays empty (the editor cleared it on purpose).
     *
     * @param array<string,array<string,mixed>> $fields Normalized field declarations.
     * @param array<string,mixed>               $values Raw values.
     * @return array<string,mixed>
     */
    public static function sanitizeValues(array $fields, array $values): array
    {
        $result = [];
        foreach ($fields as $name => $field) {
            $result[$name] = array_key_exists($name, $values) ? self::sanitize($field, $values[$name]) : $field['default'];
        }
        return $result;
    }

    /**
     * Renders one sanitized value as safe HTML.
     *
     * @param array<string,mixed> $field Normalized field declaration.
     * @param mixed               $value Sanitized value.
     * @param array<string,mixed> $args  Options for the type, for example "class".
     */
    public static function render(array $field, mixed $value, array $args = []): string
    {
        return self::all()[$field['type']]->render($value, $field, $args);
    }

    /**
     * Field declarations prepared for the front-end editor.
     *
     * @param array<string,array<string,mixed>> $fields Normalized field declarations.
     * @return array<string,array<string,mixed>>
     */
    public static function editorDeclarations(array $fields): array
    {
        $types = self::all();
        foreach ($fields as $name => $field) {
            $fields[$name] = $types[$field['type']]->editorDeclaration($field);
            if (isset($field['fields'])) {
                $fields[$name]['fields'] = self::editorDeclarations($field['fields']);
            }
        }
        return $fields;
    }

    /**
     * Sanitized values prepared for the front-end editor.
     *
     * @param array<string,array<string,mixed>> $fields Normalized field declarations.
     * @param array<string,mixed>               $values Sanitized values.
     * @return array<string,mixed>
     */
    public static function editorValues(array $fields, array $values): array
    {
        $result = [];
        foreach ($fields as $name => $field) {
            $result[$name] = self::all()[$field['type']]->editorValue($values[$name], $field);
        }
        return $result;
    }
}
