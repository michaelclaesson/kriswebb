<?php
/**
 * Reads the Vite manifest and loads CSS/JS with content-hashed file names (cache busting).
 *
 * @package Kriswebb
 */

defined( 'ABSPATH' ) || exit;

/**
 * Gets the manifest entry for a source file, e.g. "src/js/main.js".
 *
 * @param string $entry Path as used in the manifest.
 * @return array|null Entry data, or null if the manifest or the entry is missing.
 */
function kriswebb_manifest_entry( $entry ) {
	static $manifest = null;

	if ( null === $manifest ) {
		$manifest = array();
		$path     = get_template_directory() . '/dist/.vite/manifest.json';
		if ( is_readable( $path ) ) {
			$data = json_decode( (string) file_get_contents( $path ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file.
			if ( is_array( $data ) ) {
				$manifest = $data;
			}
		}
	}

	return $manifest[ $entry ] ?? null;
}

/**
 * Builds the URL of a built file from its manifest entry.
 *
 * @param string $entry Path as used in the manifest.
 * @return string Empty string if the file is not in the manifest.
 */
function kriswebb_asset_url( $entry ) {
	$item = kriswebb_manifest_entry( $entry );
	return $item ? get_template_directory_uri() . '/dist/' . $item['file'] : '';
}

add_action(
	'wp_enqueue_scripts',
	static function () {
		$css = kriswebb_asset_url( 'src/scss/main.scss' );
		if ( $css ) {
			// Version is null: the file name already contains a hash, so ?ver= is not needed.
			wp_enqueue_style( 'kriswebb', $css, array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
		}

		$js = kriswebb_asset_url( 'src/js/main.js' );
		if ( $js ) {
			wp_enqueue_script_module( 'kriswebb', $js, array(), null );
		}
	}
);

add_action(
	'admin_notices',
	static function () {
		if ( ! current_user_can( 'switch_themes' ) || kriswebb_manifest_entry( 'src/js/main.js' ) ) {
			return;
		}
		echo '<div class="notice notice-error"><p>' . esc_html__( 'Kriswebb: theme assets are not built. Run "npm install && npm run build" in the theme directory.', 'kriswebb' ) . '</p></div>';
	}
);
