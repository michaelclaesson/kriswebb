<?php

/**
 * The generated color palette.
 *
 * The editor chooses a primary and a secondary brand color. Everything else (hover states,
 * link color, text on buttons) is derived so that text always reaches WCAG AA contrast (4.5:1),
 * whatever colors are chosen.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Theme;

defined('ABSPATH') || exit;

final class Palette
{
    /**
     * The inline script in <head>. Security::policy() allows exactly this text by its hash, so
     * the Content-Security-Policy follows any change made here.
     */
    public const EARLY_SCRIPT = 'try{var d=document.documentElement,t=localStorage.getItem("kriswebb-theme"),c=localStorage.getItem("kriswebb-contrast");if(t==="light"||t==="dark"){d.dataset.theme=t}if(c==="more"||c==="standard"){d.dataset.contrast=c}}catch(e){}';

    public static function boot(): void
    {
        add_action('wp_enqueue_scripts', [self::class, 'enqueueCss'], 20);
        add_action('wp_head', [self::class, 'printEarlyPreferences'], 1);
    }

    public static function enqueueCss(): void
    {
        wp_add_inline_style('kriswebb', self::css());
    }

    /**
     * Applies the visitor's saved display choices before first paint (prevents a flash of the wrong theme).
     * The choice is stored in localStorage only; the HTML is identical for everyone, so page caching is unaffected.
     */
    public static function printEarlyPreferences(): void
    {
        echo '<meta name="color-scheme" content="light dark">' . "\n";
        echo '<script>' . self::EARLY_SCRIPT . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed script.
    }

    /**
     * The four display modes: color scheme x contrast.
     *
     * Normal modes target WCAG AA (4.5:1); high contrast modes target AAA (7:1).
     *
     * @return array<string,array<string,mixed>>
     */
    public static function modes(): array
    {
        return [
            'light' => ['bg' => '#ffffff', 'text' => '#1a1a1a', 'muted' => '#4a4a4a', 'border' => '#767676', 'min' => 4.5, 'high' => false],
            'dark' => ['bg' => '#121212', 'text' => '#ececec', 'muted' => '#b8b8b8', 'border' => '#8c8c8c', 'min' => 4.5, 'high' => false],
            'light-hc' => ['bg' => '#ffffff', 'text' => '#000000', 'muted' => '#000000', 'border' => '#000000', 'min' => 7, 'high' => true],
            'dark-hc' => ['bg' => '#000000', 'text' => '#ffffff', 'muted' => '#ffffff', 'border' => '#ffffff', 'min' => 7, 'high' => true],
        ];
    }

    /**
     * Derives all color tokens for one mode from the two brand colors.
     *
     * @param array<string,mixed> $mode One entry from modes().
     * @return array<string,string> Token name (without --) to value.
     */
    public static function forMode(string $brand, string $secondary, array $mode, string $notice = Colors::DEFAULT_NOTICE, string $warning = Colors::DEFAULT_WARNING, string $clear = Colors::DEFAULT_CLEAR): array
    {
        $bg = $mode['bg'];
        $min = $mode['min'];
        $dark = Colors::luminance($bg) < 0.5;

        // Links: the brand color moved until it is readable on the page background.
        $link = Colors::ensureContrast($brand, $bg, $min);
        $link_hover = Colors::ensureContrast(Colors::mix($link, $dark ? '#ffffff' : '#000000', 0.3), $bg, $min);

        // Buttons: on dark backgrounds the button takes the lightened brand color so it stands out.
        $primary = $dark ? $link : $brand;
        $on_primary = Colors::readableOn($primary);
        $primary = Colors::ensureContrast($primary, $on_primary, $min);

        $darker = Colors::mix($primary, '#000000', 0.2);
        $lighter = Colors::mix($primary, '#ffffff', 0.25);
        $hover = Colors::contrast($on_primary, $darker) >= Colors::contrast($on_primary, $lighter) ? $darker : $lighter;
        if (Colors::contrast($on_primary, $hover) < $min) {
            $hover = $primary;
        }
        // A button that is hard to tell from the page gets an outline in its text color.
        $primary_border = Colors::contrast($primary, $bg) >= 3 ? $primary : $on_primary;
        if ($mode['high']) {
            $primary_border = $mode['text'];
        }

        // Secondary: surface color (footer, hovered secondary buttons) with readable text.
        if ($mode['high']) {
            $surface = $bg;
            $on_secondary = $mode['text'];
        } else {
            $surface = $dark ? Colors::mix($secondary, $bg, 0.85) : $secondary;
            $on_secondary = Colors::readableOn($surface);
            $surface = Colors::ensureContrast($surface, $on_secondary, $min);
        }

        // Buttons placed on the secondary surface (for example in the hero) need an edge that shows there too.
        $primary_border_on_secondary = Colors::contrast($primary, $surface) >= 3 ? $primary : $on_secondary;
        if ($mode['high']) {
            $primary_border_on_secondary = $mode['text'];
        }

        // Banner colors: the chosen color is the surface; the text is white or near black and the
        // surface is moved only if the pair would fall short of the minimum contrast.
        $notice_text = Colors::readableOn($notice);
        $notice = Colors::ensureContrast($notice, $notice_text, $min);
        $warning_text = Colors::readableOn($warning);
        $warning = Colors::ensureContrast($warning, $warning_text, $min);
        $clear_text = Colors::readableOn($clear);
        $clear = Colors::ensureContrast($clear, $clear_text, $min);

        $panel = $mode['high'] ? $bg : Colors::mix($bg, $link, 0.05);

        return [
            'color-bg' => $bg,
            'color-panel' => $panel,
            'color-panel-edge' => $mode['high'] ? $mode['border'] : Colors::mix($panel, $mode['border'], 0.23),
            'color-link-on-panel' => Colors::ensureContrast($link, $panel, $min),
            'color-text' => $mode['text'],
            'color-muted' => $mode['muted'],
            'color-border' => $mode['border'],
            'color-brand' => $brand,
            'color-accent' => $link,
            'color-primary' => $primary,
            'color-primary-hover' => $hover,
            'color-primary-border' => $primary_border,
            'color-on-primary' => $on_primary,
            'color-link' => $link,
            'color-link-hover' => $link_hover,
            'color-secondary' => $surface,
            'color-on-secondary' => $on_secondary,
            'color-primary-border-on-secondary' => $primary_border_on_secondary,
            'color-notice' => $notice,
            'color-on-notice' => $notice_text,
            'color-warning' => $warning,
            'color-on-warning' => $warning_text,
            'color-clear' => $clear,
            'color-on-clear' => $clear_text,
            // Which logo variant is visible (only matters when a dark-mode logo is set).
            'logo-light-display' => $dark ? 'none' : 'block',
            'logo-dark-display' => $dark ? 'block' : 'none',
        ];
    }

    /**
     * The palette for one mode, from the Customizer settings.
     *
     * @param string $mode One of the keys from modes().
     * @return array<string,string>
     */
    public static function palette(string $mode = 'light'): array
    {
        $brand = sanitize_hex_color(get_theme_mod('kriswebb_color_primary', Colors::DEFAULT_PRIMARY)) ?: Colors::DEFAULT_PRIMARY;
        $secondary = sanitize_hex_color(get_theme_mod('kriswebb_color_secondary', Colors::DEFAULT_SECONDARY)) ?: Colors::DEFAULT_SECONDARY;
        $notice = sanitize_hex_color(get_theme_mod('kriswebb_color_notice', Colors::DEFAULT_NOTICE)) ?: Colors::DEFAULT_NOTICE;
        $warning = sanitize_hex_color(get_theme_mod('kriswebb_color_warning', Colors::DEFAULT_WARNING)) ?: Colors::DEFAULT_WARNING;
        $clear = sanitize_hex_color(get_theme_mod('kriswebb_color_clear', Colors::DEFAULT_CLEAR)) ?: Colors::DEFAULT_CLEAR;
        $modes = self::modes();
        return self::forMode($brand, $secondary, $modes[$mode], $notice, $warning, $clear);
    }

    /**
     * CSS declarations for one mode.
     */
    public static function declarations(string $mode): string
    {
        $css = 'color-scheme:' . (str_starts_with($mode, 'dark') ? 'dark' : 'light') . ';';
        foreach (self::palette($mode) as $name => $value) {
            $css .= '--' . $name . ':' . $value . ';';
        }
        return $css;
    }

    /**
     * All palettes as CSS.
     *
     * Effective scheme = visitor's choice (data-theme on <html>) or else the system setting.
     * Effective contrast = visitor's choice (data-contrast) or else the system setting.
     * Rules are ordered so later, more specific combinations win.
     */
    public static function css(): string
    {
        $m = [];
        foreach (array_keys(self::modes()) as $mode) {
            $m[$mode] = self::declarations($mode);
        }

        return implode(
            '',
            [
                ":root{{$m['light']}}",
                // Dark: system, or chosen.
                "@media (prefers-color-scheme:dark){:root:not([data-theme]){{$m['dark']}}}",
                ":root[data-theme=dark]{{$m['dark']}}",
                // High contrast from the system (unless the visitor chose a contrast).
                "@media (prefers-contrast:more){:root:not([data-contrast]){{$m['light-hc']}}}",
                "@media (prefers-contrast:more) and (prefers-color-scheme:dark){:root:not([data-contrast]):not([data-theme]){{$m['dark-hc']}}}",
                "@media (prefers-contrast:more){:root:not([data-contrast])[data-theme=dark]{{$m['dark-hc']}}}",
                // High contrast chosen by the visitor.
                ":root[data-contrast=more]{{$m['light-hc']}}",
                "@media (prefers-color-scheme:dark){:root[data-contrast=more]:not([data-theme]){{$m['dark-hc']}}}",
                ":root[data-contrast=more][data-theme=dark]{{$m['dark-hc']}}",
            ],
        );
    }
}
