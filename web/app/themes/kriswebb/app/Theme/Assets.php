<?php

/**
 * Reads the Vite manifest and loads CSS/JS with content-hashed file names (cache busting).
 *
 * @package Kriswebb
 */

namespace Kriswebb\Theme;

defined('ABSPATH') || exit;

final class Assets
{
    /**
     * @var array<string,array<string,mixed>>|null
     */
    private static ?array $manifest = null;

    public static function boot(): void
    {
        add_action('wp_enqueue_scripts', [self::class, 'enqueue']);
        add_action('admin_notices', [self::class, 'notifyIfNotBuilt']);
    }

    /**
     * The manifest entry for a source file, e.g. "src/js/main.js". Null if the manifest or the entry is missing.
     *
     * @return array<string,mixed>|null
     */
    public static function entry(string $entry): ?array
    {
        if (null === self::$manifest) {
            self::$manifest = [];
            $path = get_template_directory() . '/dist/.vite/manifest.json';
            if (is_readable($path)) {
                $data = json_decode((string) file_get_contents($path), true);
                if (is_array($data)) {
                    self::$manifest = $data;
                }
            }
        }
        return self::$manifest[$entry] ?? null;
    }

    /**
     * URL of a built file. Empty string if the file is not in the manifest.
     */
    public static function url(string $entry): string
    {
        $item = self::entry($entry);
        return $item ? get_template_directory_uri() . '/dist/' . $item['file'] : '';
    }

    public static function enqueue(): void
    {
        $css = self::url('src/scss/main.scss');
        if ($css) {
            // Version is null: the file name already contains a hash, so ?ver= is not needed.
            wp_enqueue_style('kriswebb', $css, [], null); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
        }

        $js = self::url('src/js/main.js');
        if ($js) {
            wp_enqueue_script_module('kriswebb', $js, [], null);
        }
    }

    public static function notifyIfNotBuilt(): void
    {
        if (! current_user_can('switch_themes') || self::entry('src/js/main.js')) {
            return;
        }
        echo '<div class="notice notice-error"><p>' . esc_html__('Kriswebb: theme assets are not built. Run "npm install && npm run build" in the theme directory.', 'kriswebb') . '</p></div>';
    }
}
