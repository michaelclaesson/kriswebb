<?php

/**
 * Fonts chosen in the Customizer: downloaded from Google Fonts once, then served from this site.
 *
 * Visitors never talk to Google. When an editor picks a font, the browser asks the REST route
 * below to fetch it. The route reads Google's stylesheet, keeps the Latin subsets (which cover
 * Swedish), downloads the woff2 files into uploads/kriswebb-fonts/ and remembers them in an option.
 * The page then prints @font-face rules that point at the local files. If anything fails the page
 * keeps the system fonts.
 *
 * What is downloaded is limited three ways: only families in FontCatalog, only the two Google
 * hosts, and only files that really are woff2 and below a size limit. The CSS that is printed is
 * built from validated parts, never copied from Google's answer.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Theme;

use Kriswebb\Editor\RestController;
use WP_Error;
use WP_REST_Request;
use WP_REST_Server;

defined('ABSPATH') || exit;

final class Fonts
{
    public const HEADING = 'kriswebb_font_heading';
    public const BODY = 'kriswebb_font_body';
    public const HEADING_WEIGHT = 'kriswebb_font_heading_weight';
    public const BODY_WEIGHT = 'kriswebb_font_body_weight';

    public const DEFAULT_HEADING_WEIGHT = 700;
    public const DEFAULT_BODY_WEIGHT = 400;

    /**
     * The weights offered while no font is chosen: what system fonts can show.
     */
    public const SYSTEM_WEIGHTS = [400, 500, 600, 700];

    /**
     * Role => [font setting, weight setting, default weight].
     */
    private const ROLES = [
        'heading' => [self::HEADING, self::HEADING_WEIGHT, self::DEFAULT_HEADING_WEIGHT],
        'body' => [self::BODY, self::BODY_WEIGHT, self::DEFAULT_BODY_WEIGHT],
    ];

    /**
     * Version of what is stored per font. A font stored by an older version is downloaded again
     * when it is chosen (older versions kept fewer weights).
     */
    private const VERSION = 2;

    /**
     * Installed fonts: slug => [v, family, faces => [[subset, style, weight, range, file]]].
     */
    private const OPTION = 'kriswebb_fonts';

    /**
     * Subsets that are kept. Latin has å, ä and ö in Latin-1; latin-ext covers names and loanwords.
     */
    private const SUBSETS = ['latin', 'latin-ext'];

    private const DIRECTORY = 'kriswebb-fonts';
    private const MAX_FILE_BYTES = 1500000;

    /**
     * Google serves woff2 only to modern browsers. This is a generic browser string, nothing about the site or its users.
     */
    private const USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36';

    private const SANS_STACK = 'system-ui, -apple-system, "Segoe UI", Roboto, sans-serif';
    private const SERIF_STACK = 'Georgia, "Times New Roman", serif';

    public static function boot(): void
    {
        add_action('wp_enqueue_scripts', [self::class, 'enqueueCss'], 20);
        add_action('wp_head', [self::class, 'printPreloads'], 2);
        add_action('rest_api_init', [self::class, 'registerRoute']);
        add_action('customize_save_after', [self::class, 'removeUnused']);
    }

    // ---------------------------------------------------------------- choosing

    /**
     * Sanitize callback of the two settings: a family from the catalog, or empty (system font).
     */
    public static function sanitize(mixed $value): string
    {
        $value = is_string($value) ? trim($value) : '';
        return isset(FontCatalog::FAMILIES[$value]) ? $value : '';
    }

    /**
     * The chosen family for a role, only if its files are installed.
     */
    private static function chosen(string $setting): ?string
    {
        $family = self::sanitize(get_theme_mod($setting, ''));
        if ('' === $family) {
            return null;
        }
        return isset(self::installed()[self::slug($family)]) ? $family : null;
    }

    /**
     * Sanitize callback of the weight settings: 100 to 900 in steps of 100, else the default.
     */
    public static function sanitizeWeight(mixed $value, int $default): int
    {
        $weight = is_numeric($value) ? (int) $value : 0;
        return ($weight >= 100 && $weight <= 900 && 0 === $weight % 100) ? $weight : $default;
    }

    public static function weightLabel(int $weight): string
    {
        $labels = [
            100 => __('Thin', 'kriswebb'),
            200 => __('Extra light', 'kriswebb'),
            300 => _x('Light', 'font weight', 'kriswebb'),
            400 => __('Regular', 'kriswebb'),
            500 => __('Medium', 'kriswebb'),
            600 => __('Semi-bold', 'kriswebb'),
            700 => __('Bold', 'kriswebb'),
            800 => __('Extra bold', 'kriswebb'),
            900 => __('Black', 'kriswebb'),
        ];
        return $weight . ' – ' . ($labels[$weight] ?? '');
    }

    /**
     * The weights a family can show: those it has when it is installed, else the system weights.
     *
     * @return int[]
     */
    public static function weightsFor(string $family): array
    {
        $font = self::installed()[self::slug($family)] ?? null;
        return $font ? self::availableWeights($font) : self::SYSTEM_WEIGHTS;
    }

    /**
     * The weights an installed font has. A variable font (a range such as "400 800") has every step in it.
     *
     * @param array<string,mixed> $font An entry of the installed fonts.
     * @return int[]
     */
    private static function availableWeights(array $font): array
    {
        $weights = [];
        foreach ($font['faces'] as $face) {
            $range = array_map('intval', explode(' ', $face['weight']));
            for ($weight = $range[0]; $weight <= ($range[1] ?? $range[0]); $weight += 100) {
                $weights[$weight] = $weight;
            }
        }
        sort($weights);
        return array_values($weights);
    }

    /**
     * The available weight closest to the wanted one (the lighter on a tie).
     *
     * @param int[] $available
     */
    public static function snap(int $wanted, array $available): int
    {
        $best = $available[0] ?? $wanted;
        foreach ($available as $weight) {
            if (abs($weight - $wanted) < abs($best - $wanted)) {
                $best = $weight;
            }
        }
        return $best;
    }

    /**
     * The weight used for a role: the chosen one, moved to the closest the font has.
     */
    private static function weightOf(string $role): int
    {
        [$fontSetting, $weightSetting, $default] = self::ROLES[$role];
        $family = self::chosen($fontSetting);
        $weight = self::sanitizeWeight(get_theme_mod($weightSetting, $default), $default);
        return self::snap($weight, null === $family ? self::SYSTEM_WEIGHTS : self::weightsFor($family));
    }

    private static function slug(string $family): string
    {
        return sanitize_title($family);
    }

    /**
     * @return array<string,array<string,mixed>>
     */
    private static function installed(): array
    {
        $installed = get_option(self::OPTION, []);
        return is_array($installed) ? $installed : [];
    }

    // ---------------------------------------------------------------- output

    public static function enqueueCss(): void
    {
        $css = self::css();
        if ('' !== $css) {
            wp_add_inline_style('kriswebb', $css);
        }
    }

    /**
     * @font-face rules for the chosen fonts and the variables the theme CSS reads. A variable is
     * only printed when it differs from the theme's own default, so with nothing chosen this is empty.
     */
    public static function css(): string
    {
        $installed = self::installed();
        $base = trailingslashit(self::baseUrl());

        $faces = '';
        $variables = '';
        $printed = [];
        foreach (self::ROLES as $role => [$fontSetting, , $default]) {
            $family = self::chosen($fontSetting);
            if (null !== $family) {
                if (! isset($printed[$family])) {
                    $printed[$family] = true;
                    foreach ($installed[self::slug($family)]['faces'] as $face) {
                        $faces .= sprintf(
                            '@font-face{font-family:"%s";font-style:%s;font-weight:%s;font-display:swap;src:url(%s) format("woff2");unicode-range:%s}',
                            $family,
                            $face['style'],
                            $face['weight'],
                            esc_url($base . $face['file']),
                            $face['range'],
                        );
                    }
                }
                $fallback = 'serif' === FontCatalog::FAMILIES[$family] ? self::SERIF_STACK : self::SANS_STACK;
                $variables .= sprintf('--font-%s:"%s",%s;', $role, $family, $fallback);
            }

            $weight = self::weightOf($role);
            if ($weight !== $default) {
                $variables .= sprintf('--font-%s-weight:%d;', $role, $weight);
            }
        }

        return '' === $variables ? '' : $faces . ':root{' . $variables . '}';
    }

    /**
     * Preloads the Latin file of each chosen font, in the weight that is used, so the text does not swap late.
     */
    public static function printPreloads(): void
    {
        $installed = self::installed();
        $base = trailingslashit(self::baseUrl());
        $done = [];
        foreach (array_keys(self::ROLES) as $role) {
            $family = self::chosen(self::ROLES[$role][0]);
            if (null === $family) {
                continue;
            }
            $weight = self::weightOf($role);
            foreach ($installed[self::slug($family)]['faces'] as $face) {
                $range = array_map('intval', explode(' ', $face['weight']));
                if (
                    'latin' === $face['subset'] && 'normal' === $face['style']
                    && $weight >= $range[0] && $weight <= ($range[1] ?? $range[0])
                    && ! isset($done[$face['file']])
                ) {
                    $done[$face['file']] = true;
                    printf(
                        '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
                        esc_url($base . $face['file']),
                    );
                    break;
                }
            }
        }
    }

    // ---------------------------------------------------------------- installing

    public static function registerRoute(): void
    {
        register_rest_route(
            RestController::ROUTE_NAMESPACE,
            '/fonts',
            [
                'methods' => WP_REST_Server::CREATABLE,
                'permission_callback' => static fn() => current_user_can('edit_theme_options'),
                'callback' => [self::class, 'handleInstall'],
                'args' => [
                    'family' => [
                        'type' => 'string',
                        'required' => true,
                    ],
                ],
            ],
        );
    }

    /**
     * @return array<string,mixed>|WP_Error
     */
    public static function handleInstall(WP_REST_Request $request): array|WP_Error
    {
        $family = self::sanitize($request['family']);
        if ('' === $family) {
            return new WP_Error('kriswebb_font_unknown', __('That font is not in the list.', 'kriswebb'), ['status' => 400]);
        }
        $result = self::install($family);
        return is_wp_error($result) ? $result : ['family' => $family, 'weights' => self::weightsFor($family)];
    }

    /**
     * Downloads a family (once) and remembers it.
     *
     * @param string $family A family from FontCatalog::FAMILIES.
     */
    public static function install(string $family): true|WP_Error
    {
        if (! isset(FontCatalog::FAMILIES[$family])) {
            return new WP_Error('kriswebb_font_unknown', __('That font is not in the list.', 'kriswebb'), ['status' => 400]);
        }

        $slug = self::slug($family);
        if (self::isComplete($slug)) {
            return true;
        }

        $directory = self::directory();
        if (is_wp_error($directory)) {
            return $directory;
        }
        $directory .= '/' . $slug;
        if (! wp_mkdir_p($directory)) {
            return new WP_Error('kriswebb_font_directory', __('The font folder could not be created. Check that the uploads folder is writable.', 'kriswebb'), ['status' => 500]);
        }

        $css = self::fetchStylesheet($family);
        if (is_wp_error($css)) {
            return $css;
        }
        $faces = self::parseStylesheet($css);
        if ([] === $faces) {
            return new WP_Error('kriswebb_font_parse', __('The font could not be read. Try another font.', 'kriswebb'), ['status' => 502]);
        }

        $stored = [];
        foreach ($faces as $face) {
            $file = $slug . '/' . substr(sha1($face['url']), 0, 12) . '.woff2';
            $written = self::download($face['url'], dirname($directory) . '/' . $file);
            if (is_wp_error($written)) {
                self::deleteDirectory($directory);
                return $written;
            }
            $stored[] = [
                'subset' => $face['subset'],
                'style' => $face['style'],
                'weight' => $face['weight'],
                'range' => $face['range'],
                'file' => self::DIRECTORY . '/' . $file,
            ];
        }

        $installed = self::installed();
        $installed[$slug] = ['v' => self::VERSION, 'family' => $family, 'faces' => $stored];
        update_option(self::OPTION, $installed);
        return true;
    }

    /**
     * Installed, and every file still there (the uploads folder could have been emptied).
     */
    private static function isComplete(string $slug): bool
    {
        $installed = self::installed();
        if (self::VERSION !== ($installed[$slug]['v'] ?? 0) || ! isset($installed[$slug]['faces'])) {
            return false;
        }
        $root = self::uploadsPath();
        foreach ($installed[$slug]['faces'] as $face) {
            if (! is_readable($root . '/' . $face['file'])) {
                return false;
            }
        }
        return true;
    }

    /**
     * Google's stylesheet for every weight the family has. The old stylesheet API silently leaves
     * out weights a family lacks, so it tells which there are. The new API then gives the files:
     * one variable file per subset when the family is variable (it accepts a range), else one
     * file per weight.
     */
    private static function fetchStylesheet(string $family): string|WP_Error
    {
        $name = str_replace(' ', '+', $family);

        $probe = self::get('https://fonts.googleapis.com/css?family=' . $name . ':100,200,300,400,500,600,700,800,900');
        if (is_wp_error($probe)) {
            return $probe;
        }
        preg_match_all('~font-weight:\s*(\d{3});~', $probe, $found);
        $weights = array_values(array_unique(array_filter(
            array_map('intval', $found[1]),
            static fn(int $weight) => $weight >= 100 && $weight <= 900 && 0 === $weight % 100,
        )));
        sort($weights);
        if ([] === $weights) {
            return new WP_Error('kriswebb_font_missing', __('Google Fonts has no such font.', 'kriswebb'), ['status' => 502]);
        }

        $axes = [':wght@' . implode(';', $weights)];
        if (count($weights) > 1) {
            array_unshift($axes, ':wght@' . $weights[0] . '..' . end($weights));
        }
        foreach ($axes as $axis) {
            $css = self::get('https://fonts.googleapis.com/css2?family=' . $name . $axis . '&display=swap');
            if (! is_wp_error($css)) {
                return $css;
            }
            if ('kriswebb_font_refused' !== $css->get_error_code()) {
                return $css;
            }
        }
        return new WP_Error('kriswebb_font_missing', __('Google Fonts has no such font.', 'kriswebb'), ['status' => 502]);
    }

    /**
     * One request to Google's stylesheet service. An error with the code "kriswebb_font_refused" means
     * Google answered 400 (it does not have what was asked for), which the caller may answer with another request.
     */
    private static function get(string $url): string|WP_Error
    {
        $response = wp_safe_remote_get($url, ['timeout' => 15, 'user-agent' => self::USER_AGENT]);
        if (is_wp_error($response)) {
            return new WP_Error('kriswebb_font_network', __('Could not reach Google Fonts. Try again in a moment.', 'kriswebb'), ['status' => 502]);
        }
        $code = wp_remote_retrieve_response_code($response);
        if (200 === $code) {
            return wp_remote_retrieve_body($response);
        }
        if (400 === $code || 404 === $code) {
            return new WP_Error('kriswebb_font_refused', __('Google Fonts has no such font.', 'kriswebb'), ['status' => 502]);
        }
        return new WP_Error('kriswebb_font_network', __('Google Fonts did not answer as expected. Try again in a moment.', 'kriswebb'), ['status' => 502]);
    }

    /**
     * Picks the wanted parts out of Google's stylesheet. Every value is matched against a strict
     * pattern; a block that does not match is skipped.
     *
     * @return array<int,array{subset:string,style:string,weight:string,range:string,url:string}>
     */
    private static function parseStylesheet(string $css): array
    {
        preg_match_all('~/\*\s*([a-z-]+)\s*\*/\s*@font-face\s*\{([^}]*)\}~i', $css, $blocks, PREG_SET_ORDER);

        $faces = [];
        $hasLatin = false;
        foreach ($blocks as $block) {
            $subset = strtolower($block[1]);
            if (! in_array($subset, self::SUBSETS, true)) {
                continue;
            }
            $body = $block[2];
            if (
                1 !== preg_match('~font-style:\s*(normal|italic)\s*;~', $body, $style)
                || 1 !== preg_match('~font-weight:\s*(\d{3}(?: \d{3})?)\s*;~', $body, $weight)
                || 1 !== preg_match('~src:\s*url\((https://fonts\.gstatic\.com/[A-Za-z0-9/_.\-]+\.woff2)\)~', $body, $url)
                || 1 !== preg_match('~unicode-range:\s*([U+0-9A-Fa-f,\s?\-]+);~', $body, $range)
            ) {
                continue;
            }
            $hasLatin = $hasLatin || 'latin' === $subset;
            $faces[] = [
                'subset' => $subset,
                'style' => $style[1],
                'weight' => $weight[1],
                'range' => trim($range[1]),
                'url' => $url[1],
            ];
        }
        return $hasLatin ? $faces : [];
    }

    private static function download(string $url, string $path): true|WP_Error
    {
        // The same file serves several weights of a variable font.
        if (is_readable($path)) {
            return true;
        }
        $response = wp_safe_remote_get(
            $url,
            [
                'timeout' => 20,
                'user-agent' => self::USER_AGENT,
                'limit_response_size' => self::MAX_FILE_BYTES,
            ],
        );
        $body = is_wp_error($response) ? '' : wp_remote_retrieve_body($response);
        if (is_wp_error($response) || 200 !== wp_remote_retrieve_response_code($response) || ! str_starts_with($body, 'wOF2')) {
            return new WP_Error('kriswebb_font_download', __('A font file could not be downloaded. Try again in a moment.', 'kriswebb'), ['status' => 502]);
        }
        if (false === file_put_contents($path, $body)) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- A font in uploads.
            return new WP_Error('kriswebb_font_write', __('A font file could not be saved. Check that the uploads folder is writable.', 'kriswebb'), ['status' => 500]);
        }
        return true;
    }

    // ---------------------------------------------------------------- clean-up

    /**
     * After a save: forget fonts that neither setting uses, so the uploads folder does not collect
     * fonts that were only tried in the preview.
     */
    public static function removeUnused(): void
    {
        $keep = [];
        foreach ([self::HEADING, self::BODY] as $setting) {
            $family = self::sanitize(get_theme_mod($setting, ''));
            if ('' !== $family) {
                $keep[self::slug($family)] = true;
            }
        }

        $installed = self::installed();
        $root = self::uploadsPath() . '/' . self::DIRECTORY;
        foreach (array_keys($installed) as $slug) {
            if (! isset($keep[$slug])) {
                self::deleteDirectory($root . '/' . $slug);
                unset($installed[$slug]);
            }
        }
        update_option(self::OPTION, $installed);
    }

    private static function deleteDirectory(string $directory): void
    {
        foreach (glob($directory . '/*.woff2') ?: [] as $file) {
            wp_delete_file($file);
        }
        if (is_dir($directory)) {
            rmdir($directory); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- Our own, now empty, folder.
        }
    }

    // ---------------------------------------------------------------- places

    private static function uploadsPath(): string
    {
        return wp_upload_dir(null, false)['basedir'];
    }

    private static function baseUrl(): string
    {
        return wp_upload_dir(null, false)['baseurl'];
    }

    /**
     * The font folder inside uploads, created if needed.
     */
    private static function directory(): string|WP_Error
    {
        $uploads = wp_upload_dir(null, true);
        $directory = $uploads['basedir'] . '/' . self::DIRECTORY;
        if (! empty($uploads['error']) || ! wp_mkdir_p($directory)) {
            return new WP_Error('kriswebb_font_directory', __('The font folder could not be created. Check that the uploads folder is writable.', 'kriswebb'), ['status' => 500]);
        }
        return $directory;
    }
}
