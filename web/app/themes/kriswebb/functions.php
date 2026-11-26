<?php

/**
 * Kriswebb – theme bootstrap.
 *
 * @package Kriswebb
 */

defined('ABSPATH') || exit;

define('KRISWEBB_VERSION', '1.0.0');

// Classes: Kriswebb\Fields\TextField is loaded from app/Fields/TextField.php (PSR-4).
spl_autoload_register(
    static function ($class_name) {
        if (str_starts_with($class_name, 'Kriswebb\\')) {
            $file = __DIR__ . '/app/' . str_replace('\\', '/', substr($class_name, 9)) . '.php';
            if (is_readable($file)) {
                require $file;
            }
        }
    },
);

Kriswebb\Theme\Assets::boot();
Kriswebb\Theme\Palette::boot();
Kriswebb\Theme\Fonts::boot();
Kriswebb\Theme\Customizer::boot();
Kriswebb\Theme\Cache::boot();
Kriswebb\Theme\Posts::boot();
Kriswebb\Theme\GlobalNotice::boot();
Kriswebb\Theme\Security::boot();
Kriswebb\Theme\Roles::boot();
Kriswebb\Theme\Breadcrumbs::boot();
Kriswebb\Modules\Modules::boot();
Kriswebb\Editor\Editor::boot();

add_action(
    'after_setup_theme',
    static function () {
        load_theme_textdomain('kriswebb', get_template_directory() . '/languages');

        add_theme_support('title-tag');
        add_theme_support('html5', ['search-form', 'style', 'script']);

        // Live preview and edit shortcuts (pencils) for menus in the Customizer.
        add_theme_support('customize-selective-refresh-widgets');

        // Logo set in the Customizer (Appearance > Customize > Site Identity).
        add_theme_support(
            'custom-logo',
            [
                'height' => 80,
                'width' => 240,
                'flex-height' => true,
                'flex-width' => true,
            ],
        );

        // Menu locations.
        register_nav_menus(
            [
                'mainmenu' => __('Main menu', 'kriswebb'),
                'footermenu' => __('Footer links', 'kriswebb'),
            ],
        );
    },
);
