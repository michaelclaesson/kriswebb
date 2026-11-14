<?php
/**
 * Kriswebb – theme bootstrap.
 *
 * @package Kriswebb
 */

defined( 'ABSPATH' ) || exit;

define( 'KRISWEBB_VERSION', '1.0.0' );

require_once get_template_directory() . '/inc/assets.php';
require_once get_template_directory() . '/inc/colors.php';
require_once get_template_directory() . '/inc/customizer.php';
require_once get_template_directory() . '/inc/template-tags.php';

add_action(
	'after_setup_theme',
	static function () {
		load_theme_textdomain( 'kriswebb', get_template_directory() . '/languages' );

		add_theme_support( 'title-tag' );
		add_theme_support( 'html5', array( 'search-form', 'style', 'script' ) );

		// Logo set in the Customizer (Appearance > Customize > Site Identity).
		add_theme_support(
			'custom-logo',
			array(
				'height'      => 80,
				'width'       => 240,
				'flex-height' => true,
				'flex-width'  => true,
			)
		);

		// Menu locations.
		register_nav_menus(
			array(
				'mainmenu'   => __( 'Main menu', 'kriswebb' ),
				'footermenu' => __( 'Footer links', 'kriswebb' ),
			)
		);
	}
);
