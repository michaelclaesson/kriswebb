<?php

/**
 * One module, built from its folder:
 *
 *   module.json   title, description, icon, fields, locked, multiple, defaultEnabled and, for
 *                 modules that contain other modules: element, internal, standalone, accepts,
 *                 defaults, slots (see docs/DEVELOPMENT.md); "widths" lists
 *                 the widths an editor may choose from (default: all of WIDTHS) and "defaultWidth"
 *                 the width of a new instance (default: normal)
 *   render.php    markup (the same file on the public page and in the editor preview)
 *   style.css     optional, loaded only on pages where the module is shown
 *
 * Modules are data plus a template. They have no class of their own and do not depend on
 * each other.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Modules;

use Kriswebb\Fields\FieldTypes;

defined('ABSPATH') || exit;

final class Module
{
    /** Widths a module can have on the page, in the order the editor offers them. */
    public const WIDTHS = ['full', 'normal', 'narrow'];

    /**
     * @param string                            $name           Folder name, for example "hero".
     * @param string                            $dir            Absolute path of the folder.
     * @param string                            $title          Name shown to editors.
     * @param string                            $description    Short description shown to editors.
     * @param string                            $icon           Dashicon name.
     * @param bool                              $multiple       May be added more than once.
     * @param bool                              $locked         May not be turned off or removed.
     * @param bool                              $defaultEnabled Shown when newly added.
     * @param array<string,array<string,mixed>> $fields         Normalized field declarations.
     * @param string                            $element        Wrapper element: div, li or ul.
     * @param bool                              $internal       Part of another module (a column): never added on its own.
     * @param bool                              $standalone     May be added directly on the page.
     * @param string[]                          $accepts        Modules that may be added inside this one.
     * @param string[]                          $defaults       Modules a new instance starts with inside it.
     * @param array<string,string>              $slots          Child module and the field that sets how many ("module", "countField").
     * @param string[]                          $widths         Widths an editor may choose from: "full", "normal", "narrow".
     * @param string                            $defaultWidth   Width of an instance that has none stored.
     */
    private function __construct(
        public readonly string $name,
        public readonly string $dir,
        public readonly string $title,
        public readonly string $description,
        public readonly string $icon,
        public readonly bool $multiple,
        public readonly bool $locked,
        public readonly bool $defaultEnabled,
        public readonly array $fields,
        public readonly string $element = 'div',
        public readonly bool $internal = false,
        public readonly bool $standalone = true,
        public readonly array $accepts = [],
        public readonly array $defaults = [],
        public readonly array $slots = [],
        public readonly array $widths = self::WIDTHS,
        public readonly string $defaultWidth = 'normal',
    ) {}

    /**
     * Reads a module folder. Returns null when the folder is not a valid module.
     * Call on or after "init" so that translations are loaded.
     */
    public static function fromDirectory(string $dir): ?self
    {
        $name = basename($dir);
        if (! preg_match('/^[a-z][a-z0-9-]*$/', $name) || ! is_readable($dir . '/module.json') || ! is_readable($dir . '/render.php')) {
            return null;
        }
        $data = json_decode((string) file_get_contents($dir . '/module.json'), true);
        if (! is_array($data)) {
            return null;
        }

        $fields = is_array($data['fields'] ?? null) ? $data['fields'] : [];
        // "enabled" is the on/off attribute; a field may not take its name.
        unset($fields['enabled']);
        $fields = self::translateFields($fields);

        return new self(
            name: $name,
            dir: $dir,
            title: self::translate((string) ($data['title'] ?? $name)),
            description: self::translate((string) ($data['description'] ?? '')),
            icon: sanitize_key($data['icon'] ?? 'block-default'),
            multiple: (bool) ($data['multiple'] ?? true),
            locked: (bool) ($data['locked'] ?? false),
            defaultEnabled: (bool) ($data['defaultEnabled'] ?? true),
            fields: FieldTypes::normalize($fields),
            element: in_array($data['element'] ?? '', ['li', 'ul'], true) ? $data['element'] : 'div',
            internal: (bool) ($data['internal'] ?? false),
            standalone: (bool) ($data['standalone'] ?? true),
            accepts: self::names($data['accepts'] ?? []),
            defaults: self::names($data['defaults'] ?? []),
            slots: is_array($data['slots'] ?? null) ? [
                'module' => sanitize_key($data['slots']['module'] ?? ''),
                'countField' => (string) ($data['slots']['countField'] ?? ''),
            ] : [],
            widths: self::widthList($data['widths'] ?? null),
            defaultWidth: self::defaultWidthOf($data),
        );
    }

    /**
     * @param mixed $names List of module folder names from module.json.
     * @return string[]
     */
    private static function names(mixed $names): array
    {
        return array_values(array_filter(array_map('sanitize_key', is_array($names) ? $names : [])));
    }

    /**
     * Translates the labels, help texts and defaults of field declarations, sub-fields included.
     *
     * @param array<string,mixed> $fields Field declarations from module.json.
     * @return array<string,mixed>
     */
    private static function translateFields(array $fields): array
    {
        foreach ($fields as $key => $field) {
            if (! is_array($field)) {
                continue;
            }
            foreach (['label', 'help', 'default', 'options', 'icons', 'rowLabel', 'addLabel'] as $translatable) {
                if (isset($field[$translatable])) {
                    $fields[$key][$translatable] = self::translate($field[$translatable]);
                }
            }
            if (is_array($field['fields'] ?? null)) {
                $fields[$key]['fields'] = self::translateFields($field['fields']);
            }
        }
        return $fields;
    }

    /**
     * Translates a string from module.json (the Swedish text lives in languages/sv_SE.po).
     *
     * @param mixed $value String, or array of strings (field defaults).
     */
    private static function translate(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map(self::translate(...), $value);
        }
        // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText,WordPress.WP.I18n.LowLevelTranslationFunction -- Strings are declared in module.json.
        return is_string($value) && '' !== $value ? translate($value, 'kriswebb') : $value;
    }

    public function blockName(): string
    {
        return Modules::BLOCK_NAMESPACE . $this->name;
    }

    /**
     * Style handle of style.css, or an empty string when the module has no CSS.
     */
    public function styleHandle(): string
    {
        return is_readable($this->dir . '/style.css') ? 'kriswebb-module-' . $this->name : '';
    }

    /**
     * Whether an instance is shown. Locked modules cannot be turned off.
     *
     * @param array<string,mixed> $attrs Block attributes.
     */
    public function isEnabled(array $attrs): bool
    {
        return $this->locked || (bool) ($attrs['enabled'] ?? $this->defaultEnabled);
    }

    /**
     * Keeps the known widths, in the order they are offered. "normal" is always allowed.
     *
     * @param mixed $value "widths" from module.json.
     * @return string[]
     */
    private static function widthList(mixed $value): array
    {
        if (! is_array($value)) {
            return self::WIDTHS;
        }
        $list = array_values(array_intersect(self::WIDTHS, $value));
        return in_array('normal', $list, true) ? $list : array_merge(['normal'], $list);
    }

    /**
     * The default width from module.json: one of the module's widths, otherwise "normal".
     *
     * @param array<string,mixed> $data module.json.
     */
    private static function defaultWidthOf(array $data): string
    {
        $width = $data['defaultWidth'] ?? 'normal';
        return is_string($width) && in_array($width, self::widthList($data['widths'] ?? null), true) ? $width : 'normal';
    }

    /**
     * The width of an instance: the stored one if it is allowed, otherwise the default.
     *
     * @param array<string,mixed> $attrs Block attributes.
     */
    public function widthOf(array $attrs): string
    {
        $width = $attrs['width'] ?? '';
        return is_string($width) && in_array($width, $this->widths, true) ? $width : $this->defaultWidth;
    }

    /**
     * Whether the space above ("top") or below ("bottom") is on for an instance.
     * Modules have space below, not above, so two modules in a row never double it.
     *
     * @param array<string,mixed> $attrs Block attributes.
     * @param string              $side  "top" or "bottom".
     */
    public function spaceOn(array $attrs, string $side): bool
    {
        $key = 'top' === $side ? 'spaceTop' : 'spaceBottom';
        return isset($attrs[$key]) ? (bool) $attrs[$key] : 'bottom' === $side;
    }

    /**
     * Block attribute schema: "enabled" plus one attribute per field.
     *
     * @return array<string,array<string,mixed>>
     */
    public function blockAttributes(): array
    {
        $enabled = [
            'type' => 'boolean',
            'default' => $this->defaultEnabled,
        ];

        // Space above and below on the page (a module in a column never has it); on unless turned off.
        $attributes = [
            'enabled' => $enabled,
            'spaceTop' => ['type' => 'boolean', 'default' => false],
            'spaceBottom' => ['type' => 'boolean', 'default' => true],
            'width' => ['type' => 'string', 'default' => $this->defaultWidth],
            // Set by an administrator: editors cannot change, move or remove the module.
            'editorLock' => ['type' => 'string', 'default' => ''],
        ];
        $types = FieldTypes::all();
        foreach ($this->fields as $name => $field) {
            $attributes[$name] = [
                'type' => $types[$field['type']]->attributeType(),
                'default' => $field['default'],
            ];
        }
        return $attributes;
    }

    /**
     * Sanitizes stored block attributes before they are saved.
     *
     * Only values that are present are touched, so defaults are not frozen into the content.
     * Unknown attributes are dropped.
     *
     * @param array<string,mixed> $attrs Raw block attributes.
     * @return array<string,mixed>
     */
    public function sanitizeAttributes(array $attrs): array
    {
        $clean = [];
        foreach ($attrs as $key => $value) {
            if (isset($this->fields[$key])) {
                $clean[$key] = FieldTypes::sanitize($this->fields[$key], $value);
            } elseif ('enabled' === $key) {
                $clean[$key] = $this->locked || (bool) $value;
            } elseif (in_array($key, ['spaceTop', 'spaceBottom'], true)) {
                $clean[$key] = (bool) $value;
            } elseif ('editorLock' === $key) {
                // Only a lock is stored, never the default.
                if ('structure' === $value) {
                    $clean[$key] = 'structure';
                } elseif (true === $value || 'full' === $value) {
                    $clean[$key] = 'full';
                }
            } elseif ('width' === $key) {
                // The default width is not stored.
                if (is_string($value) && in_array($value, $this->widths, true) && $value !== $this->defaultWidth) {
                    $clean[$key] = $value;
                }
            } elseif (in_array($key, ['lock', 'metadata'], true)) {
                // Set by the block editor itself.
                $clean[$key] = $value;
            }
        }
        return $clean;
    }

    /**
     * Renders an instance. Values are sanitized again on the way out: stored data is never trusted.
     *
     * @param array<string,mixed> $attrs Block attributes.
     * @param \WP_Block|null      $block Block with its inner blocks, for modules that contain others.
     */
    public function render(array $attrs, ?\WP_Block $block = null): string
    {
        $width = $this->widthOf($attrs);
        $html = $this->includeTemplate(FieldTypes::sanitizeValues($this->fields, $attrs), $block, $width);
        $classes = 'module module-' . $this->name;
        $classes .= 'normal' === $width ? '' : " module--width-$width";
        foreach (['top', 'bottom'] as $side) {
            $classes .= $this->spaceOn($attrs, $side) ? " module--space-$side" : '';
        }
        return '' === $html ? '' : '<' . $this->element . ' class="' . esc_attr($classes) . '">' . $html . '</' . $this->element . '>';
    }

    /**
     * Field values of an instance, prepared for the front-end editor.
     *
     * @param array<string,mixed> $attrs Block attributes.
     * @return array<string,mixed>
     */
    public function editorValues(array $attrs): array
    {
        return FieldTypes::editorValues($this->fields, FieldTypes::sanitizeValues($this->fields, $attrs));
    }

    /**
     * Runs render.php. Available in the template:
     *  - $fields: sanitized values, field name to value.
     *  - $render: callable( string $field, array $args = array() ): string, safe HTML for a field.
     *  - $module: this module.
     *  - $block: the WP_Block (null when there is none). $block->inner_blocks are the children.
     *  - $children: callable(): string, the rendered children in order.
     *
     * @param array<string,mixed> $fields Sanitized field values.
     */
    private function includeTemplate(array $fields, ?\WP_Block $block, string $width = 'normal'): string
    {
        $module = $this;
        $children = static function () use ($block): string {
            $html = '';
            foreach ($block ? $block->inner_blocks : [] as $inner) {
                $html .= $inner->render();
            }
            return $html;
        };
        $render = static function (string $field, array $args = []) use ($module, $fields): string {
            return isset($module->fields[$field]) ? FieldTypes::render($module->fields[$field], $fields[$field], $args) : '';
        };
        $file = $this->dir . '/render.php';
        // PageHeading needs to know which module asks for a heading element.
        return PageHeading::during(
            $this->name,
            static function () use ($file, $fields, $render, $module, $block, $children, $width): string {
                ob_start();
                include $file;
                return trim((string) ob_get_clean());
            },
        );
    }

    /**
     * What an editor interface needs to list the module and build its form.
     *
     * @return array<string,mixed>
     */
    public function catalogEntry(): array
    {
        return [
            'name' => $this->name,
            'block' => $this->blockName(),
            'title' => $this->title,
            'description' => $this->description,
            'icon' => $this->icon,
            'multiple' => $this->multiple,
            'locked' => $this->locked,
            'defaultEnabled' => $this->defaultEnabled,
            'fields' => FieldTypes::editorDeclarations($this->fields),
            'internal' => $this->internal,
            'standalone' => $this->standalone,
            'accepts' => $this->accepts,
            'slots' => $this->slots,
        ];
    }
}
