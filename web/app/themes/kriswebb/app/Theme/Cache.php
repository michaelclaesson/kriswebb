<?php
/**
 * Page cache helper.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Theme;

defined( 'ABSPATH' ) || exit;

final class Cache {

	public static function boot(): void {
		// Appearance and menus affect every page.
		add_action( 'customize_save_after', array( self::class, 'purge' ) );
		add_action( 'wp_update_nav_menu', array( self::class, 'purge' ) );
	}

	/**
	 * Empties the page cache (Nginx Helper), if it is active.
	 */
	public static function purge(): void {
		global $nginx_purger;
		if ( isset( $nginx_purger ) && is_object( $nginx_purger ) && method_exists( $nginx_purger, 'purge_all' ) ) {
			$nginx_purger->purge_all();
		}
	}
}
