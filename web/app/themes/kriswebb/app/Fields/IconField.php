<?php

/**
 * One icon from a short list declared by the module: "icons": { "info": "Information", ... }.
 * An empty value means "use the module's own default".
 *
 * @package Kriswebb
 */

namespace Kriswebb\Fields;

use Kriswebb\Theme\Icons;

defined('ABSPATH') || exit;

final class IconField extends FieldType
{
    public function name(): string
    {
        return 'icon';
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
        $value = is_scalar($value) ? (string) $value : '';
        return array_key_exists($value, $field['icons'] ?? []) && Icons::exists($value) ? $value : '';
    }

    public function render(mixed $value, array $field, array $args): string
    {
        return '' === $value ? '' : Icons::svg($value, $args['class'] ?? 'icon');
    }

    /**
     * The editor shows the icons themselves, so it gets their drawings with the list.
     */
    public function editorDeclaration(array $field): array
    {
        $field['choices'] = [];
        foreach ($field['icons'] ?? [] as $name => $label) {
            if (Icons::exists((string) $name)) {
                $field['choices'][] = [
                    'value' => (string) $name,
                    'label' => (string) $label,
                    'svg' => Icons::svg((string) $name, 'kw-icon'),
                ];
            }
        }
        return $field;
    }
}
