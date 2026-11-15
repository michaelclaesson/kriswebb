<?php
/**
 * Content-Security-Policy for the public pages.
 *
 * The other security headers are set by nginx for every response (docker/nginx/
 * security-headers.conf). The policy is sent from here because it must know the hash of the
 * one inline script the theme prints. nginx stores it with the cached page.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Theme;

defined( 'ABSPATH' ) || exit;

final class Security {

	public static function boot(): void {
		// Front-end page requests only: not the admin, the login page or the REST API.
		add_action( 'send_headers', array( self::class, 'sendPolicy' ) );

		// The emoji loader is an inline script the policy would have to allow. Browsers draw emoji themselves.
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
	}

	public static function sendPolicy(): void {
		if ( headers_sent() ) {
			return;
		}
		header( 'Content-Security-Policy: ' . self::policy( is_user_logged_in() ) );
	}

	/**
	 * The policy as a header value.
	 *
	 * Visitors: scripts only from this site, plus the theme's inline script (by hash) and the
	 * speculation rules WordPress prints. Styles may be inline: WordPress and the modules print
	 * <style> elements, and the columns module sets a custom property in a style attribute.
	 *
	 * Logged-in users get the editing tools of WordPress (media library, text editor, Customizer
	 * preview), which rely on inline scripts and eval, so scripts are not restricted for them.
	 * Framing, forms, plugins and <base> are restricted for everyone.
	 *
	 * @param bool $logged_in Whether the request is from a logged-in user.
	 */
	public static function policy( bool $logged_in ): string {
		$directives = array(
			'default-src'     => array( "'self'" ),
			'script-src'      => array( "'self'", "'sha256-" . base64_encode( hash( 'sha256', Palette::EARLY_SCRIPT, true ) ) . "'", "'inline-speculation-rules'" ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- CSP hash format.
			'style-src'       => array( "'self'", "'unsafe-inline'" ),
			'img-src'         => array( "'self'", 'data:' ),
			'font-src'        => array( "'self'" ),
			'connect-src'     => array( "'self'" ),
			'object-src'      => array( "'none'" ),
			'base-uri'        => array( "'self'" ),
			'form-action'     => array( "'self'" ),
			'frame-ancestors' => array( "'self'" ),
		);

		if ( $logged_in ) {
			$directives['default-src'] = array( "'self'", 'data:', 'blob:' );
			$directives['script-src']  = array( "'self'", "'unsafe-inline'", "'unsafe-eval'", 'blob:' );
			$directives['img-src']     = array( "'self'", 'data:', 'blob:', 'https://secure.gravatar.com' );
		}
		if ( is_ssl() ) {
			$directives['upgrade-insecure-requests'] = array();
		}

		/**
		 * Filters the Content-Security-Policy, for example to allow a video service in frame-src.
		 *
		 * @param array<string,string[]> $directives Directive name to its sources.
		 * @param bool                   $logged_in  Whether the request is from a logged-in user.
		 */
		$directives = (array) apply_filters( 'kriswebb_content_security_policy', $directives, $logged_in );

		$parts = array();
		foreach ( $directives as $name => $sources ) {
			$parts[] = trim( $name . ' ' . implode( ' ', (array) $sources ) );
		}
		return implode( '; ', $parts );
	}
}
