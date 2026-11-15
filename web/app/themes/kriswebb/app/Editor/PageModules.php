<?php

/**
 * The modules of one page as a list that the front-end editor can read and change.
 *
 * Reads with parse_blocks(), changes attributes or order, and writes with serialize_block().
 * Values are sanitized by Modules::sanitizeOnSave() like every other save.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Editor;

use Kriswebb\Modules\Module;
use Kriswebb\Modules\Modules;
use Kriswebb\Modules\PageHeading;
use WP_Error;
use WP_Post;

defined('ABSPATH') || exit;

final class PageModules
{
    /**
     * Top-level blocks of the page, without the whitespace between them.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function blocks(WP_Post $post): array
    {
        return array_values(
            array_filter(
                parse_blocks($post->post_content),
                static fn(array $block) => null !== $block['blockName'] || '' !== trim((string) $block['innerHTML']),
            ),
        );
    }

    /**
     * Identifies the content a client has read. A save is refused when it no longer matches.
     */
    public static function version(WP_Post $post): string
    {
        return md5($post->post_content);
    }

    /**
     * Everything the editor needs: the items in order with their rendered markup, and the catalog.
     *
     * @return array<string,mixed>
     */
    public static function describe(WP_Post $post): array
    {
        // Block rendering may read the global post (for example a block that shows the page title).
        $GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
        setup_postdata($post);

        // The same rule as front-page.php and page.php, so the heading levels match the public page.
        if ('page' === $post->post_type) {
            PageHeading::offerFor($post);
        }

        $items = self::describeBlocks(self::blocks($post), []);
        PageHeading::wasTaken();
        wp_reset_postdata();

        return [
            'version' => self::version($post),
            'items' => $items,
            'catalog' => Modules::catalog(),
        ];
    }

    /**
     * The items of a list of blocks, with their children, for the editor.
     *
     * @param array<int,array<string,mixed>> $blocks Blocks.
     * @param int[]                          $parent Path of the container ([] at the top).
     * @return array<int,array<string,mixed>>
     */
    private static function describeBlocks(array $blocks, array $parent): array
    {
        $items = [];
        foreach (array_values($blocks) as $index => $block) {
            $path = array_merge($parent, [$index]);
            $module = Modules::forBlock($block['blockName']);
            $attrs = (array) ($block['attrs'] ?? []);
            if (! $module) {
                $items[] = [
                    'index' => $index,
                    'path' => $path,
                    'kind' => 'block',
                    'html' => render_block($block),
                ];
                continue;
            }
            $enabled = $module->isEnabled($attrs);
            // Modules that are turned off are rendered too, so the editor shows what turning them on gives.
            $forced = $block;
            $forced['attrs']['enabled'] = true;
            $items[] = [
                'index' => $index,
                'path' => $path,
                'kind' => 'module',
                'name' => $module->name,
                'title' => $module->title,
                'icon' => $module->icon,
                'enabled' => $enabled,
                'locked' => $module->locked,
                'spaceTop' => $module->spaceOn($attrs, 'top'),
                'spaceBottom' => $module->spaceOn($attrs, 'bottom'),
                'width' => $module->widthOf($attrs),
                'widths' => $module->widths,
                'values' => $module->editorValues($attrs),
                'html' => $enabled ? render_block($block) : PageHeading::without(static fn() => render_block($forced)),
                'children' => self::describeBlocks((array) ($block['innerBlocks'] ?? []), $path),
            ];
        }
        return $items;
    }

    /**
     * Applies one change to the list of blocks.
     *
     * @param array<int,array<string,mixed>> $blocks Blocks from blocks().
     * @param array<string,mixed>            $op     The change: "type" plus its arguments.
     * @return array<int,array<string,mixed>>|WP_Error
     */
    public static function apply(array $blocks, array $op): array|WP_Error
    {
        $type = (string) ($op['type'] ?? '');
        // "add" names the container it goes into ("parent", [] for the page); the others name the block ("path").
        $path = self::path('add' === $type ? ($op['parent'] ?? []) : ($op['path'] ?? (isset($op['index']) ? [$op['index']] : null)));
        if (null === $path || ('add' !== $type && ! $path)) {
            return self::invalid();
        }

        // For changes to a block, work in the list that contains it.
        $target = null;
        if ('add' !== $type) {
            $target = array_pop($path);
        }
        return self::within(
            $blocks,
            $path,
            null,
            static fn(array $siblings, ?Module $container) => self::change($siblings, $container, $type, $target, $op),
        );
    }

    /**
     * Runs $change on the list of blocks inside the container at $path, and puts the result back.
     *
     * @param array<int,array<string,mixed>> $blocks    Blocks.
     * @param int[]                          $path      Path to the container ([] is the list itself).
     * @param Module|null                    $container Module of the list's parent.
     * @param callable                       $change    function( array $siblings, ?Module $container ): array|WP_Error.
     * @return array<int,array<string,mixed>>|WP_Error
     */
    private static function within(array $blocks, array $path, ?Module $container, callable $change): array|WP_Error
    {
        if (! $path) {
            return $change($blocks, $container);
        }
        $index = array_shift($path);
        if (! isset($blocks[$index])) {
            return self::invalid();
        }
        $module = Modules::forBlock($blocks[$index]['blockName']);
        if (! $module) {
            return self::invalid();
        }
        $inner = self::within((array) $blocks[$index]['innerBlocks'], $path, $module, $change);
        if ($inner instanceof WP_Error) {
            return $inner;
        }
        $blocks[$index] = Modules::withInnerBlocks($blocks[$index], $inner);
        return $blocks;
    }

    /**
     * One change to a list of sibling blocks.
     *
     * @param array<int,array<string,mixed>> $blocks    Sibling blocks.
     * @param Module|null                    $container The module they are inside (null at the top of the page).
     * @param int|null                       $index     Index of the block to change (not for "add").
     * @param array<string,mixed>            $op        The change.
     * @return array<int,array<string,mixed>>|WP_Error
     */
    private static function change(array $blocks, ?Module $container, string $type, ?int $index, array $op): array|WP_Error
    {
        if ('add' === $type) {
            $module = Modules::all()[(string) ($op['module'] ?? '')] ?? null;
            $position = (int) ($op['position'] ?? count($blocks));
            if (! $module || $position < 0 || $position > count($blocks)) {
                return self::invalid();
            }
            // Inside a container only what it accepts; on the page only modules that stand on their own.
            $allowed = $container ? in_array($module->name, $container->accepts, true) : ($module->standalone && ! $module->internal);
            if (! $allowed) {
                return self::invalid();
            }
            if (! $container && ! $module->multiple && self::has($blocks, $module)) {
                return new WP_Error('kriswebb_single', __('This module can only be added once.', 'kriswebb'), ['status' => 400]);
            }
            // No attributes: the module starts with its default content.
            array_splice($blocks, $position, 0, [Modules::newBlock($module, [])]);
            return $blocks;
        }

        if (! isset($blocks[$index])) {
            return self::invalid();
        }

        if ('move' === $type) {
            $to = (int) ($op['to'] ?? -1);
            $moving = Modules::forBlock($blocks[$index]['blockName']);
            if (! isset($blocks[$to]) || ($moving && $moving->internal)) {
                return self::invalid();
            }
            $moved = array_splice($blocks, $index, 1);
            array_splice($blocks, $to, 0, $moved);
            return $blocks;
        }

        // The remaining changes only apply to modules; other blocks are edited in the block editor.
        $module = Modules::forBlock($blocks[$index]['blockName']);
        // A slot (a column) is part of its container: it cannot be changed or moved on its own.
        if (! $module || $module->internal) {
            return self::invalid();
        }
        $attrs = (array) ($blocks[$index]['attrs'] ?? []);

        switch ($type) {
            case 'update':
                foreach (array_intersect_key((array) ($op['values'] ?? []), $module->fields) as $name => $value) {
                    $attrs[$name] = $value;
                }
                $blocks[$index]['attrs'] = $module->sanitizeAttributes($attrs);
                return $blocks;

            case 'toggle':
                if ($module->locked) {
                    return self::locked();
                }
                $attrs['enabled'] = ! empty($op['enabled']);
                $blocks[$index]['attrs'] = $attrs;
                return $blocks;

            case 'space':
                // Only for modules on the page; in a column the column sets the spacing.
                $key = 'top' === ($op['side'] ?? '') ? 'spaceTop' : ('bottom' === ($op['side'] ?? '') ? 'spaceBottom' : '');
                if ('' === $key || $container) {
                    return self::invalid();
                }
                if (! empty($op['value']) === $module->spaceOn([], $op['side'])) {
                    unset($attrs[$key]); // The default needs no attribute: keep the content clean.
                } else {
                    $attrs[$key] = ! empty($op['value']);
                }
                $blocks[$index]['attrs'] = $attrs;
                return $blocks;

            case 'width':
                // Only for modules on the page; in a column the column sets the width.
                $width = (string) ($op['value'] ?? '');
                if ($container || ! in_array($width, $module->widths, true)) {
                    return self::invalid();
                }
                if ($module->defaultWidth === $width) {
                    unset($attrs['width']); // The default needs no attribute: keep the content clean.
                } else {
                    $attrs['width'] = $width;
                }
                $blocks[$index]['attrs'] = $attrs;
                return $blocks;

            case 'duplicate':
                if (! $container && ! $module->multiple) {
                    return new WP_Error('kriswebb_single', __('This module can only be added once.', 'kriswebb'), ['status' => 400]);
                }
                // The copy keeps what is inside it (the cards of a columns module).
                array_splice($blocks, $index + 1, 0, [$blocks[$index]]);
                return $blocks;

            case 'remove':
                if ($module->locked) {
                    return self::locked();
                }
                array_splice($blocks, $index, 1);
                return $blocks;
        }

        return self::invalid();
    }

    /**
     * A path from a request: a list of non-negative integers.
     *
     * @param mixed $value Raw value.
     * @return int[]|null
     */
    private static function path(mixed $value): ?array
    {
        if (! is_array($value) || count($value) > 4) {
            return null;
        }
        $path = [];
        foreach ($value as $step) {
            if (! is_int($step) && ! (is_string($step) && ctype_digit($step))) {
                return null;
            }
            $path[] = (int) $step;
        }
        return $path;
    }

    /**
     * Saves the blocks as the content of the page and empties the page cache, since a module
     * may be visible on more than one page.
     *
     * @param array<int,array<string,mixed>> $blocks Blocks.
     */
    public static function save(WP_Post $post, array $blocks): true|WP_Error
    {
        $result = wp_update_post(
            wp_slash(
                [
                    'ID' => $post->ID,
                    'post_content' => implode("\n\n", array_map('serialize_block', $blocks)),
                ],
            ),
            true,
        );
        if (is_wp_error($result)) {
            return $result;
        }
        \Kriswebb\Theme\Cache::purge();
        return true;
    }

    /**
     * @param array<int,array<string,mixed>> $blocks Blocks.
     */
    private static function has(array $blocks, Module $module): bool
    {
        return in_array($module->blockName(), array_column($blocks, 'blockName'), true);
    }

    private static function invalid(): WP_Error
    {
        return new WP_Error('kriswebb_invalid_change', __('The change could not be made.', 'kriswebb'), ['status' => 400]);
    }

    private static function locked(): WP_Error
    {
        return new WP_Error('kriswebb_locked', __('This module is always shown and cannot be hidden or removed.', 'kriswebb'), ['status' => 400]);
    }
}
