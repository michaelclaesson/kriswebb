<?php
/**
 * Icons from the Lucide library (ISC license, see assets/icons/lucide/LICENSE).
 *
 * Only the icons that are copied into assets/icons/lucide/ exist. They are inlined, always
 * decorative (aria-hidden): the meaning must also be in the text next to them.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Theme;

defined( 'ABSPATH' ) || exit;

final class Icons {

	/**
	 * Inline SVG of an icon, or an empty string when the icon does not exist.
	 *
	 * @param string $name  Icon name, for example "triangle-alert".
	 * @param string $class CSS class for the svg.
	 */
	public static function svg( string $name, string $class = 'icon' ): string {
		if ( ! preg_match( '/^[a-z0-9-]+$/', $name ) ) {
			return '';
		}
		$file = get_template_directory() . '/assets/icons/lucide/' . $name . '.svg';
		if ( ! is_readable( $file ) ) {
			return '';
		}
		$source = (string) file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file.
		if ( ! preg_match( '/<svg[^>]*>(.*)<\/svg>/s', $source, $match ) ) {
			return '';
		}
		return '<svg class="' . esc_attr( $class ) . '" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . trim( $match[1] ) . '</svg>';
	}

	public static function exists( string $name ): bool {
		return preg_match( '/^[a-z0-9-]+$/', $name ) && is_readable( get_template_directory() . '/assets/icons/lucide/' . $name . '.svg' );
	}
}
