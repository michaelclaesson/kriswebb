<?php
/**
 * Customizer settings: colors and footer.
 *
 * @package Kriswebb
 */

defined( 'ABSPATH' ) || exit;

/**
 * Neutral default footer content. An editor turns a part off by clearing its field.
 *
 * @return array<string,string>
 */
function kriswebb_footer_defaults() {
	return array(
		'kriswebb_footer_col1' => '<strong>' . __( 'Contact', 'kriswebb' ) . '</strong><br>' . __( 'Phone:', 'kriswebb' ) . ' 000-000 00 00<br>' . __( 'Email:', 'kriswebb' ) . ' <a href="mailto:info@example.com">info@example.com</a>',
		'kriswebb_footer_col2' => '<strong>' . __( 'About this website', 'kriswebb' ) . '</strong><br>' . __( 'This website provides information during disruptions and crises.', 'kriswebb' ),
		'kriswebb_footer_copy' => '© {year} {site_name}',
	);
}

add_action(
	'customize_register',
	static function ( WP_Customize_Manager $wp_customize ) {
		// ---------- Dark-mode logo (Site Identity) ----------
		$wp_customize->add_setting(
			'kriswebb_logo_dark',
			array(
				'default'           => 0,
				'sanitize_callback' => 'absint',
			)
		);
		$wp_customize->add_control(
			new WP_Customize_Media_Control(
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

		// ---------- Colors ----------
		$wp_customize->add_section(
			'kriswebb_colors',
			array(
				'title'       => __( 'Brand colors', 'kriswebb' ),
				'description' => __( 'Buttons, links, hover states and the footer follow these colors. Text colors are adjusted automatically so they stay readable (WCAG AA).', 'kriswebb' ),
				'priority'    => 30,
			)
		);

		$colors = array(
			'kriswebb_color_primary'   => array( __( 'Primary color', 'kriswebb' ), KRISWEBB_DEFAULT_PRIMARY, __( 'Used for buttons, links and accents.', 'kriswebb' ) ),
			'kriswebb_color_secondary' => array( __( 'Secondary color', 'kriswebb' ), KRISWEBB_DEFAULT_SECONDARY, __( 'Used for the footer and as a hover background.', 'kriswebb' ) ),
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
				new WP_Customize_Color_Control(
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

		// ---------- Footer ----------
		$wp_customize->add_section(
			'kriswebb_footer',
			array(
				'title'       => __( 'Footer', 'kriswebb' ),
				'description' => __( 'Clear a field to hide that part of the footer. The link list is a menu: edit it under Menus (location "Footer links").', 'kriswebb' ),
				'priority'    => 130,
			)
		);

		$footer = array(
			'kriswebb_footer_col1' => array( __( 'Footer column 1', 'kriswebb' ), 'textarea', 'wp_kses_post', __( 'Basic HTML is allowed.', 'kriswebb' ) ),
			'kriswebb_footer_col2' => array( __( 'Footer column 2', 'kriswebb' ), 'textarea', 'wp_kses_post', __( 'Basic HTML is allowed.', 'kriswebb' ) ),
			'kriswebb_footer_copy' => array( __( 'Copyright text', 'kriswebb' ), 'text', 'sanitize_text_field', __( 'Use {year} for the current year and {site_name} for the site name.', 'kriswebb' ) ),
		);
		$footer_defaults = kriswebb_footer_defaults();
		foreach ( $footer as $id => $field ) {
			$wp_customize->add_setting(
				$id,
				array(
					'default'           => $footer_defaults[ $id ],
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
);

/**
 * Empties the page cache when appearance changes, since every page is affected.
 */
function kriswebb_purge_page_cache() {
	global $nginx_purger;
	if ( isset( $nginx_purger ) && is_object( $nginx_purger ) && method_exists( $nginx_purger, 'purge_all' ) ) {
		$nginx_purger->purge_all();
	}
}
add_action( 'customize_save_after', 'kriswebb_purge_page_cache' );
add_action( 'wp_update_nav_menu', 'kriswebb_purge_page_cache' );
