<?php

/**
 * Customizer settings: dark-mode logo, brand colors and footer, plus live preview with edit pencils.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Theme;

defined('ABSPATH') || exit;

final class Customizer
{
    public static function boot(): void
    {
        add_action('customize_register', [self::class, 'register']);
        add_action('customize_controls_enqueue_scripts', [self::class, 'enqueueControls']);
    }

    public static function register(\WP_Customize_Manager $wp_customize): void
    {
        self::registerLogo($wp_customize);
        self::registerColors($wp_customize);
        self::registerMenuSwitch($wp_customize);
        self::registerMenuBurger($wp_customize);
        self::registerTypography($wp_customize);
        self::registerFooter($wp_customize);
        self::registerPartials($wp_customize);
    }

    /**
     * Dark-mode logo (Site Identity).
     */
    private static function registerLogo(\WP_Customize_Manager $wp_customize): void
    {
        $wp_customize->add_setting(
            'kriswebb_logo_dark',
            [
                'default' => 0,
                'sanitize_callback' => 'absint',
            ],
        );
        $wp_customize->add_control(
            new \WP_Customize_Media_Control(
                $wp_customize,
                'kriswebb_logo_dark',
                [
                    'label' => __('Dark mode logo', 'kriswebb'),
                    'description' => __('Optional. Shown instead of the logo in dark mode, for example a light version of the logo.', 'kriswebb'),
                    'section' => 'title_tagline',
                    'mime_type' => 'image',
                    'priority' => 9,
                ],
            ),
        );
    }

    /**
     * Switch for the main menu (Site Identity), to hide it for a while.
     */
    private static function registerMenuSwitch(\WP_Customize_Manager $wp_customize): void
    {
        $wp_customize->add_setting(
            'kriswebb_show_mainmenu',
            [
                'default' => true,
                'sanitize_callback' => 'rest_sanitize_boolean',
            ],
        );
        $wp_customize->add_control(
            'kriswebb_show_mainmenu',
            [
                'type' => 'checkbox',
                'label' => __('Show the main menu', 'kriswebb'),
                'description' => __('Untick to hide the main menu for a while. The menu itself is kept.', 'kriswebb'),
                'section' => 'title_tagline',
                'priority' => 10,
            ],
        );
    }

    private static function registerMenuBurger(\WP_Customize_Manager $wp_customize): void
    {
        $wp_customize->add_setting(
            'kriswebb_mainmenu_burger',
            [
                'default' => false,
                'sanitize_callback' => 'rest_sanitize_boolean',
            ],
        );
        $wp_customize->add_control(
            'kriswebb_mainmenu_burger',
            [
                'type' => 'checkbox',
                'label' => __('Hamburger menu on wide screens too', 'kriswebb'),
                'description' => __('The main menu opens from a menu button at the far right, also on desktop.', 'kriswebb'),
                'section' => 'title_tagline',
                'priority' => 11,
                // Only offered while the main menu is shown (checked again when the preview reloads).
                'active_callback' => static fn(): bool => (bool) get_theme_mod('kriswebb_show_mainmenu', true),
            ],
        );
    }

    private static function registerColors(\WP_Customize_Manager $wp_customize): void
    {
        $wp_customize->add_section(
            'kriswebb_colors',
            [
                'title' => __('Brand colors', 'kriswebb'),
                'description' => __('Buttons, links, hover states and the footer follow these colors. Text colors are adjusted automatically so they stay readable (WCAG AA).', 'kriswebb'),
                'priority' => 30,
            ],
        );

        $colors = [
            'kriswebb_color_primary' => [__('Primary color', 'kriswebb'), Colors::DEFAULT_PRIMARY, __('Used for buttons, links and accents.', 'kriswebb')],
            'kriswebb_color_secondary' => [__('Secondary color', 'kriswebb'), Colors::DEFAULT_SECONDARY, __('Used for the footer and as a hover background.', 'kriswebb')],
            'kriswebb_color_clear' => [__('All clear color', 'kriswebb'), Colors::DEFAULT_CLEAR, __('Background of an all clear message in the banner module. Its text color is chosen automatically.', 'kriswebb')],
            'kriswebb_color_notice' => [__('Notice color', 'kriswebb'), Colors::DEFAULT_NOTICE, __('Background of a notice in the banner module. Its text color is chosen automatically.', 'kriswebb')],
            'kriswebb_color_warning' => [__('Warning color', 'kriswebb'), Colors::DEFAULT_WARNING, __('Background of a warning in the banner module. Its text color is chosen automatically.', 'kriswebb')],
        ];
        foreach ($colors as $id => $color) {
            $wp_customize->add_setting(
                $id,
                [
                    'default' => $color[1],
                    'sanitize_callback' => 'sanitize_hex_color',
                ],
            );
            $wp_customize->add_control(
                new \WP_Customize_Color_Control(
                    $wp_customize,
                    $id,
                    [
                        'label' => $color[0],
                        'description' => $color[2],
                        'section' => 'kriswebb_colors',
                    ],
                ),
            );
        }
    }

    /**
     * Fonts for headings and body text. The picker downloads the chosen font from Google Fonts
     * to this site first (see Fonts), so visitors are served from here.
     */
    private static function registerTypography(\WP_Customize_Manager $wp_customize): void
    {
        $wp_customize->add_section(
            'kriswebb_typography',
            [
                'title' => __('Typography', 'kriswebb'),
                'description' => __('Choose fonts from Google Fonts. A chosen font is downloaded to this site once and served from here, so visitors never contact Google. Without a choice the visitor\'s system font is used.', 'kriswebb'),
                'priority' => 35,
            ],
        );

        $fonts = [
            Fonts::HEADING => [Fonts::HEADING_WEIGHT, Fonts::DEFAULT_HEADING_WEIGHT, __('Heading font', 'kriswebb'), __('Used for all headings.', 'kriswebb'), true],
            Fonts::BODY => [Fonts::BODY_WEIGHT, Fonts::DEFAULT_BODY_WEIGHT, __('Body font', 'kriswebb'), __('Used for text, menus and buttons.', 'kriswebb'), false],
        ];
        foreach ($fonts as $id => [$weight_id, $default_weight, $label, $description, $headings]) {
            $wp_customize->add_setting(
                $id,
                [
                    'default' => '',
                    'sanitize_callback' => [Fonts::class, 'sanitize'],
                ],
            );
            $wp_customize->add_setting(
                $weight_id,
                [
                    'default' => $default_weight,
                    'sanitize_callback' => static fn($value) => Fonts::sanitizeWeight($value, $default_weight),
                ],
            );
            $control = new FontControl(
                $wp_customize,
                $id,
                [
                    'label' => $label,
                    'description' => $description,
                    'section' => 'kriswebb_typography',
                    'settings' => ['default' => $id, 'weight' => $weight_id],
                ],
            );
            $control->headings = $headings;
            $wp_customize->add_control($control);
        }
    }

    /**
     * The script behind the font pickers (downloads a font before it is applied).
     */
    public static function enqueueControls(): void
    {
        $file = get_template_directory() . '/assets/js/customizer-fonts.js';
        wp_enqueue_script(
            'kriswebb-customizer-fonts',
            get_template_directory_uri() . '/assets/js/customizer-fonts.js',
            ['customize-controls', 'wp-api-fetch'],
            (string) filemtime($file),
            true,
        );
        wp_localize_script(
            'kriswebb-customizer-fonts',
            'kriswebbFonts',
            [
                'downloading' => __('Downloading the font…', 'kriswebb'),
                'ready' => __('The font is ready.', 'kriswebb'),
                'failed' => __('The font could not be downloaded.', 'kriswebb'),
                'systemWeights' => array_map(
                    static fn(int $weight) => ['value' => $weight, 'label' => Fonts::weightLabel($weight)],
                    Fonts::SYSTEM_WEIGHTS,
                ),
                'defaults' => [
                    Fonts::HEADING_WEIGHT => Fonts::DEFAULT_HEADING_WEIGHT,
                    Fonts::BODY_WEIGHT => Fonts::DEFAULT_BODY_WEIGHT,
                ],
                'labels' => array_combine(
                    range(100, 900, 100),
                    array_map([Fonts::class, 'weightLabel'], range(100, 900, 100)),
                ),
            ],
        );
    }

    private static function registerFooter(\WP_Customize_Manager $wp_customize): void
    {
        $wp_customize->add_section(
            'kriswebb_footer',
            [
                'title' => __('Footer', 'kriswebb'),
                'description' => __('Clear a field to hide that part of the footer. The link list is a menu: edit it under Menus (location "Footer links").', 'kriswebb'),
                'priority' => 130,
            ],
        );

        $fields = [
            'kriswebb_footer_col1' => [__('Footer column 1', 'kriswebb'), 'textarea', 'wp_kses_post', __('Basic HTML is allowed.', 'kriswebb')],
            'kriswebb_footer_col2' => [__('Footer column 2', 'kriswebb'), 'textarea', 'wp_kses_post', __('Basic HTML is allowed.', 'kriswebb')],
            'kriswebb_footer_copy' => [__('Copyright text', 'kriswebb'), 'text', 'sanitize_text_field', __('Use {year} for the current year and {site_name} for the site name.', 'kriswebb')],
        ];
        $defaults = Footer::defaults();
        foreach ($fields as $id => $field) {
            $wp_customize->add_setting(
                $id,
                [
                    'default' => $defaults[$id],
                    'sanitize_callback' => $field[2],
                ],
            );
            $wp_customize->add_control(
                $id,
                [
                    'label' => $field[0],
                    'type' => $field[1],
                    'description' => $field[3],
                    'section' => 'kriswebb_footer',
                ],
            );
        }
    }

    /**
     * Live preview with edit shortcuts (pencils). The partials show a pencil in the Customizer
     * preview that jumps to the right control, and update the markup without a page reload.
     * They do nothing on the public site.
     */
    private static function registerPartials(\WP_Customize_Manager $wp_customize): void
    {
        if (! isset($wp_customize->selective_refresh)) {
            return;
        }
        $wp_customize->selective_refresh->add_partial(
            'kriswebb_brand',
            [
                'selector' => '.site-brand',
                'settings' => ['custom_logo', 'kriswebb_logo_dark', 'blogname', 'kriswebb_show_mainmenu', 'kriswebb_mainmenu_burger'],
                'render_callback' => [Header::class, 'brand'],
                'container_inclusive' => true,
            ],
        );
        $wp_customize->selective_refresh->add_partial(
            'kriswebb_footer',
            [
                'selector' => '.site-footer',
                'settings' => ['kriswebb_footer_col1', 'kriswebb_footer_col2', 'kriswebb_footer_copy'],
                'render_callback' => [Footer::class, 'render'],
                'container_inclusive' => true,
            ],
        );
    }
}
