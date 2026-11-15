<?php
/**
 * Customizer settings: dark-mode logo, brand colors and footer, plus live preview with edit pencils.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Theme;

defined( 'ABSPATH' ) || exit;

final class Customizer {

	public static function boot(): void {
		add_action( 'customize_register', array( self::class, 'register' ) );
	}

	public static function register( \WP_Customize_Manager $wp_customize ): void {
		self::registerLogo( $wp_customize );
		self::registerColors( $wp_customize );
		self::registerFooter( $wp_customize );
		self::registerPartials( $wp_customize );
	}

	/**
	 * Dark-mode logo (Site Identity).
	 */
	private static function registerLogo( \WP_Customize_Manager $wp_customize ): void {
		$wp_customize->add_setting(
			'kriswebb_logo_dark',
			array(
				'default'           => 0,
				'sanitize_callback' => 'absint',
			)
		);
		$wp_customize->add_control(
			new \WP_Customize_Media_Control(
				$wp_customize,
				'kriswebb_logo_dark',
				array(
					'label'       => __( 'Dark mode logo', 'kriswebb' ),
					'description' => __( 'Optional. Shown instead of the logo in dark mode, for example a light version of the logo.', 'kriswebb' ),
					'section'     => 'title_tagline',
					'mime_type'   => 'image',
					'priority'    => 9,
				)
			)
		);
	}

	private static function registerColors( \WP_Customize_Manager $wp_customize ): void {
		$wp_customize->add_section(
			'kriswebb_colors',
			array(
				'title'       => __( 'Brand colors', 'kriswebb' ),
				'description' => __( 'Buttons, links, hover states and the footer follow these colors. Text colors are adjusted automatically so they stay readable (WCAG AA).', 'kriswebb' ),
				'priority'    => 30,
			)
		);

		$colors = array(
			'kriswebb_color_primary'   => array( __( 'Primary color', 'kriswebb' ), Colors::DEFAULT_PRIMARY, __( 'Used for buttons, links and accents.', 'kriswebb' ) ),
			'kriswebb_color_secondary' => array( __( 'Secondary color', 'kriswebb' ), Colors::DEFAULT_SECONDARY, __( 'Used for the footer and as a hover background.', 'kriswebb' ) ),
			'kriswebb_color_clear'     => array( __( 'All clear color', 'kriswebb' ), Colors::DEFAULT_CLEAR, __( 'Background of an all clear message in the banner module. Its text color is chosen automatically.', 'kriswebb' ) ),
			'kriswebb_color_notice'    => array( __( 'Notice color', 'kriswebb' ), Colors::DEFAULT_NOTICE, __( 'Background of a notice in the banner module. Its text color is chosen automatically.', 'kriswebb' ) ),
			'kriswebb_color_warning'   => array( __( 'Warning color', 'kriswebb' ), Colors::DEFAULT_WARNING, __( 'Background of a warning in the banner module. Its text color is chosen automatically.', 'kriswebb' ) ),
		);
		foreach ( $colors as $id => $color ) {
			$wp_customize->add_setting(
				$id,
				array(
					'default'           => $color[1],
					'sanitize_callback' => 'sanitize_hex_color',
				)
			);
			$wp_customize->add_control(
				new \WP_Customize_Color_Control(
					$wp_customize,
					$id,
					array(
						'label'       => $color[0],
						'description' => $color[2],
						'section'     => 'kriswebb_colors',
					)
				)
			);
		}
	}

	private static function registerFooter( \WP_Customize_Manager $wp_customize ): void {
		$wp_customize->add_section(
			'kriswebb_footer',
			array(
				'title'       => __( 'Footer', 'kriswebb' ),
				'description' => __( 'Clear a field to hide that part of the footer. The link list is a menu: edit it under Menus (location "Footer links").', 'kriswebb' ),
				'priority'    => 130,
			)
		);

		$fields = array(
			'kriswebb_footer_col1' => array( __( 'Footer column 1', 'kriswebb' ), 'textarea', 'wp_kses_post', __( 'Basic HTML is allowed.', 'kriswebb' ) ),
			'kriswebb_footer_col2' => array( __( 'Footer column 2', 'kriswebb' ), 'textarea', 'wp_kses_post', __( 'Basic HTML is allowed.', 'kriswebb' ) ),
			'kriswebb_footer_copy' => array( __( 'Copyright text', 'kriswebb' ), 'text', 'sanitize_text_field', __( 'Use {year} for the current year and {site_name} for the site name.', 'kriswebb' ) ),
		);
		$defaults = Footer::defaults();
		foreach ( $fields as $id => $field ) {
			$wp_customize->add_setting(
				$id,
				array(
					'default'           => $defaults[ $id ],
					'sanitize_callback' => $field[2],
				)
			);
			$wp_customize->add_control(
				$id,
				array(
					'label'       => $field[0],
					'type'        => $field[1],
					'description' => $field[3],
					'section'     => 'kriswebb_footer',
				)
			);
		}
	}

	/**
	 * Live preview with edit shortcuts (pencils). The partials show a pencil in the Customizer
	 * preview that jumps to the right control, and update the markup without a page reload.
	 * They do nothing on the public site.
	 */
	private static function registerPartials( \WP_Customize_Manager $wp_customize ): void {
		if ( ! isset( $wp_customize->selective_refresh ) ) {
			return;
		}
		$wp_customize->selective_refresh->add_partial(
			'kriswebb_brand',
			array(
				'selector'            => '.site-brand',
				'settings'            => array( 'custom_logo', 'kriswebb_logo_dark', 'blogname' ),
				'render_callback'     => array( Header::class, 'brand' ),
				'container_inclusive' => true,
			)
		);
		$wp_customize->selective_refresh->add_partial(
			'kriswebb_footer',
			array(
				'selector'            => '.site-footer',
				'settings'            => array( 'kriswebb_footer_col1', 'kriswebb_footer_col2', 'kriswebb_footer_copy' ),
				'render_callback'     => array( Footer::class, 'render' ),
				'container_inclusive' => true,
			)
		);
	}
}
