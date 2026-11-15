<?php

/**
 * Module core: finds the modules in the theme and connects them to WordPress.
 *
 * Each module is registered as a dynamic block ("kriswebb/<folder>"). Only the attributes are
 * stored in post_content, never markup. On/off is the "enabled" attribute and the order is the
 * order of the blocks.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Modules;

use Kriswebb\Fields\FieldTypes;

defined('ABSPATH') || exit;

final class Modules
{
    public const BLOCK_NAMESPACE = 'kriswebb/';

    /**
     * @var array<string,Module>|null
     */
    private static ?array $modules = null;

    public static function boot(): void
    {
        add_action('init', [self::class, 'registerBlocks']);
        add_filter('register_block_type_args', [self::class, 'limitEditorControls'], 6, 2);
        add_filter('block_categories_all', [self::class, 'addBlockCategory']);
        add_filter('pre_render_block', [self::class, 'skipDisabled'], 10, 2);
        add_filter('wp_insert_post_data', [self::class, 'sanitizeOnSave']);
        add_action('after_setup_theme', [self::class, 'addEditorStyles']);
        add_filter('block_editor_settings_all', [self::class, 'addEditorPalette']);
    }

    /**
     * All modules in the theme, keyed by folder name. Call on or after "init".
     *
     * @return array<string,Module>
     */
    public static function all(): array
    {
        if (null === self::$modules) {
            self::$modules = [];
            $dirs = glob(get_template_directory() . '/modules/*', GLOB_ONLYDIR);
            foreach ($dirs ? $dirs : [] as $dir) {
                $module = Module::fromDirectory($dir);
                if ($module) {
                    self::$modules[$module->name] = $module;
                }
            }
        }
        return self::$modules;
    }

    /**
     * Finds the module behind a block name such as "kriswebb/hero".
     */
    public static function forBlock(mixed $block_name): ?Module
    {
        if (! is_string($block_name) || ! str_starts_with($block_name, self::BLOCK_NAMESPACE)) {
            return null;
        }
        return self::all()[substr($block_name, strlen(self::BLOCK_NAMESPACE))] ?? null;
    }

    /**
     * The catalog for "Add module". Built from module.json only, so a new module needs no extra code.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function catalog(): array
    {
        return array_values(array_map(static fn(Module $module) => $module->catalogEntry(), self::all()));
    }

    /**
     * True while the block editor asks for a preview of a block.
     */
    public static function isEditorPreview(): bool
    {
        return wp_is_serving_rest_request() && str_contains((string) ($_SERVER['REQUEST_URI'] ?? ''), '/block-renderer/'); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Only compared.
    }

    public static function registerBlocks(): void
    {
        foreach (self::all() as $module) {
            $style = $module->styleHandle();
            if ($style) {
                $path = $module->dir . '/style.css';
                wp_register_style($style, get_template_directory_uri() . '/modules/' . $module->name . '/style.css', [], (string) filemtime($path));
                // Lets WordPress inline a small file instead of making a request for it.
                wp_style_add_data($style, 'path', $path);
            }

            register_block_type(
                $module->blockName(),
                [
                    'api_version' => 3,
                    'title' => $module->title,
                    'description' => $module->description,
                    'icon' => $module->icon,
                    'category' => 'kriswebb',
                    'attributes' => $module->blockAttributes(),
                    'supports' => [
                        // Server-rendered preview in the block editor without any JavaScript of our own.
                        // Unstable API in WordPress 7.x: everything else here works without it.
                        'autoRegister' => true,
                        'multiple' => $module->multiple,
                        'html' => false,
                        'customClassName' => false,
                        'reusable' => false,
                    ],
                    'style_handles' => $style ? [$style] : [],
                    'render_callback' => static fn($attrs, $content = '', $block = null) => self::renderBlock($module, is_array($attrs) ? $attrs : [], $block instanceof \WP_Block ? $block : null),
                ],
            );
        }
    }

    /**
     * WordPress gives auto-registered blocks a sidebar control for every text, number and
     * boolean attribute (at priority 5). Fields are edited on the page itself, so only the
     * on/off control is kept, and not even that for locked modules.
     *
     * @param array<string,mixed> $args       Block type arguments.
     * @param string              $block_name Block name.
     * @return array<string,mixed>
     */
    public static function limitEditorControls(array $args, string $block_name): array
    {
        $module = self::forBlock($block_name);
        if ($module) {
            foreach (array_keys((array) ($args['attributes'] ?? [])) as $name) {
                if ('enabled' !== $name || $module->locked) {
                    unset($args['attributes'][$name]['autoGenerateControl']);
                }
            }
        }
        return $args;
    }

    /**
     * @param array<int,array<string,mixed>> $categories Block categories.
     * @return array<int,array<string,mixed>>
     */
    public static function addBlockCategory(array $categories): array
    {
        array_unshift(
            $categories,
            [
                'slug' => 'kriswebb',
                'title' => __('Modules', 'kriswebb'),
            ],
        );
        return $categories;
    }

    /**
     * Modules that are turned off are skipped before WordPress builds the block, so they render
     * nothing and load no CSS.
     *
     * @param string|null         $pre_render   Short-circuit value.
     * @param array<string,mixed> $parsed_block Parsed block.
     */
    public static function skipDisabled(mixed $pre_render, array $parsed_block): mixed
    {
        $module = self::forBlock($parsed_block['blockName'] ?? null);
        if ($module && ! self::isEditorPreview() && ! $module->isEnabled((array) ($parsed_block['attrs'] ?? []))) {
            return '';
        }
        return $pre_render;
    }

    /**
     * @param array<string,mixed> $attrs Block attributes.
     * @param \WP_Block|null      $block Block with inner blocks.
     */
    private static function renderBlock(Module $module, array $attrs, ?\WP_Block $block = null): string
    {
        if ($module->isEnabled($attrs)) {
            return $module->render($attrs, $block);
        }
        if (! self::isEditorPreview()) {
            return '';
        }
        // The block editor needs something to select so the module can be turned on again.
        return '<p style="margin:0;padding:1rem;border:2px dashed currentcolor">' . esc_html(
            /* translators: %s: module name */
            sprintf(__('%s: hidden on the page', 'kriswebb'), $module->title),
        ) . '</p>';
    }

    /**
     * Every save goes through here, whether it comes from the block editor, the front-end
     * editor, REST or WP-CLI. The type check WordPress does on block attributes is not enough.
     *
     * @param array<string,mixed> $data Slashed post data.
     * @return array<string,mixed>
     */
    public static function sanitizeOnSave(array $data): array
    {
        $content = (string) ($data['post_content'] ?? '');
        if (str_contains($content, '<!-- wp:' . self::BLOCK_NAMESPACE)) {
            $blocks = self::sanitizeBlocks(parse_blocks(wp_unslash($content)));
            $data['post_content'] = wp_slash(serialize_blocks($blocks));
        }
        return $data;
    }

    /**
     * Sanitizes the attributes of every module block in a list of parsed blocks.
     *
     * @param array<int,array<string,mixed>> $blocks Parsed blocks.
     * @return array<int,array<string,mixed>>
     */
    public static function sanitizeBlocks(array $blocks): array
    {
        foreach ($blocks as $index => $block) {
            if (! empty($block['innerBlocks'])) {
                $blocks[$index]['innerBlocks'] = self::sanitizeBlocks($block['innerBlocks']);
            }
            $module = self::forBlock($block['blockName'] ?? null);
            if ($module) {
                $blocks[$index]['attrs'] = $module->sanitizeAttributes((array) ($block['attrs'] ?? []));
                $blocks[$index] = self::normalizeChildren($module, $blocks[$index]);
            }
        }
        return $blocks;
    }

    /**
     * Keeps what is inside a container valid: only modules it accepts, and, for a container with
     * slots (columns), exactly as many slots as its count field says. Cards of a slot that is
     * removed move to the last slot that stays, so lowering the count never deletes content.
     *
     * @param Module              $module Container module.
     * @param array<string,mixed> $block  Parsed block.
     * @return array<string,mixed>
     */
    private static function normalizeChildren(Module $module, array $block): array
    {
        if (! $module->accepts && ! $module->slots) {
            return $block;
        }
        $accepted = $module->slots ? [$module->slots['module']] : $module->accepts;
        $children = [];
        foreach ((array) ($block['innerBlocks'] ?? []) as $child) {
            $child_module = self::forBlock($child['blockName'] ?? null);
            if ($child_module && in_array($child_module->name, $accepted, true)) {
                $children[] = $child;
            }
        }

        if ($module->slots) {
            $field = $module->fields[$module->slots['countField']] ?? null;
            $count = $field ? max(1, (int) FieldTypes::sanitize($field, $block['attrs'][$module->slots['countField']] ?? $field['default'])) : count($children);
            while (count($children) > $count) {
                $extra = array_pop($children);
                $last = count($children) - 1;
                $children[$last]['innerBlocks'] = array_merge($children[$last]['innerBlocks'], $extra['innerBlocks']);
                $children[$last] = self::withInnerBlocks($children[$last], $children[$last]['innerBlocks']);
            }
            $slot_module = self::all()[$module->slots['module']] ?? null;
            while ($slot_module && count($children) < $count) {
                $children[] = self::newBlock($slot_module, [], false);
            }
        }
        return self::withInnerBlocks($block, $children);
    }

    /**
     * A new, empty-attribute block for a module. A module starts with its "defaults" inside it
     * (a column with one card), and a container with slots starts with all its slots.
     *
     * @param Module              $module   The module.
     * @param array<string,mixed> $attrs    Block attributes.
     * @param bool                $defaults Whether to fill in the default children.
     * @return array<string,mixed>
     */
    public static function newBlock(Module $module, array $attrs, bool $defaults = true): array
    {
        $children = [];
        if ($defaults) {
            if ($module->slots) {
                $slot = self::all()[$module->slots['module']] ?? null;
                $field = $module->fields[$module->slots['countField']] ?? null;
                for ($i = 0, $n = $slot && $field ? max(1, (int) $field['default']) : 0; $i < $n; $i++) {
                    $children[] = self::newBlock($slot, []);
                }
            }
            foreach ($module->defaults as $name) {
                $child = self::all()[$name] ?? null;
                if ($child) {
                    $children[] = self::newBlock($child, []);
                }
            }
        }
        return self::withInnerBlocks(
            [
                'blockName' => $module->blockName(),
                'attrs' => $attrs,
                'innerBlocks' => [],
                'innerHTML' => '',
                'innerContent' => [],
            ],
            $children,
        );
    }

    /**
     * Sets the inner blocks of a block and the markers that tell serialize_block() where they go.
     *
     * @param array<string,mixed>            $block    Parsed block.
     * @param array<int,array<string,mixed>> $children Inner blocks.
     * @return array<string,mixed>
     */
    public static function withInnerBlocks(array $block, array $children): array
    {
        $children = array_values($children);
        $block['innerBlocks'] = $children;
        $block['innerHTML'] = '';
        $block['innerContent'] = [];
        foreach ($children as $i => $unused) {
            $block['innerContent'][] = 0 === $i ? "\n" : "\n\n";
            $block['innerContent'][] = null;
        }
        if ($children) {
            $block['innerContent'][] = "\n";
        }
        return $block;
    }

    /**
     * Gives the block editor the theme CSS, so the server-rendered preview of a module looks
     * like the public page.
     */
    public static function addEditorStyles(): void
    {
        $css = \Kriswebb\Theme\Assets::entry('src/scss/main.scss');
        if ($css) {
            add_theme_support('editor-styles');
            add_editor_style('dist/' . $css['file']);
        }
    }

    /**
     * The block editor preview uses the light palette and shows modules at full width.
     *
     * @param array<string,mixed> $settings Editor settings.
     * @return array<string,mixed>
     */
    public static function addEditorPalette(array $settings): array
    {
        $settings['styles'][] = ['css' => ':root{' . \Kriswebb\Theme\Palette::declarations('light') . '}'];
        // Modules span the full width in the editor too, as on the public page.
        $settings['styles'][] = ['css' => '.wp-block[data-type^="' . self::BLOCK_NAMESPACE . '"]{max-width:none;margin-left:0;margin-right:0}'];
        return $settings;
    }
}
