<?php

/**
 * The global notice: one banner shown on every page, directly under the main menu.
 *
 * It is the banner module with its own set of values, kept in an option instead of in a page.
 * Editors change it from the dock menu ("Global notice"); saving it empties the page cache.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Theme;

use Kriswebb\Modules\Module;
use Kriswebb\Modules\Modules;

defined('ABSPATH') || exit;

final class GlobalNotice
{
    public const OPTION = 'kriswebb_global_notice';

    private const MODULE = 'banner';

    public static function boot(): void
    {
        add_action('wp_enqueue_scripts', [self::class, 'enqueue']);
    }

    /**
     * The banner module, which draws and sanitizes the notice.
     */
    public static function module(): ?Module
    {
        return Modules::all()[self::MODULE] ?? null;
    }

    /**
     * What is stored: whether the notice is shown, and the banner values.
     *
     * @return array{enabled:bool,values:array<string,mixed>}
     */
    public static function stored(): array
    {
        $stored = get_option(self::OPTION, []);
        $stored = is_array($stored) ? $stored : [];
        return [
            'enabled' => ! empty($stored['enabled']),
            'values' => is_array($stored['values'] ?? null) ? $stored['values'] : [],
        ];
    }

    /**
     * Sanitizes and stores the notice.
     *
     * @param array<string,mixed> $values Banner field values.
     */
    public static function save(bool $enabled, array $values): void
    {
        $module = self::module();
        $clean = $module ? $module->sanitizeAttributes($values) : [];
        update_option(self::OPTION, ['enabled' => $enabled, 'values' => $clean], false);
        Cache::purge();
    }

    /**
     * Whether there is a notice to show: it is turned on and has a message.
     */
    public static function isShown(): bool
    {
        $stored = self::stored();
        return $stored['enabled'] && '' !== trim((string) ($stored['values']['message'] ?? ''));
    }

    /**
     * The banner needs its stylesheet even on pages that have no banner module.
     */
    public static function enqueue(): void
    {
        $module = self::module();
        if ($module && $module->styleHandle() && self::isShown()) {
            wp_enqueue_style($module->styleHandle());
        }
    }

    public static function render(): void
    {
        $module = self::module();
        if (! $module || ! self::isShown()) {
            return;
        }
        // No space around it: it sits between the menu and the page.
        $html = $module->render(array_merge(self::stored()['values'], ['spaceTop' => false, 'spaceBottom' => false]));
        if ('' !== $html) {
            echo '<div class="global-notice">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the module.
        }
    }
}
