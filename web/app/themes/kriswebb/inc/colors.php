<?php
/**
 * Color helpers and the generated color palette.
 *
 * The editor chooses a primary and a secondary brand color. Everything else
 * (hover states, link color, text on buttons) is derived so that text always
 * reaches WCAG AA contrast (4.5:1), whatever colors are chosen.
 *
 * @package Kriswebb
 */

defined( 'ABSPATH' ) || exit;

const KRISWEBB_DEFAULT_PRIMARY   = '#334155';
const KRISWEBB_DEFAULT_SECONDARY = '#e2e8f0';
const KRISWEBB_MIN_CONTRAST      = 4.5;

/**
 * Converts #rrggbb to an array of 0-255 integers.
 *
 * @param string $hex Hex color.
 * @return int[]
 */
function kriswebb_hex_to_rgb( $hex ) {
	$hex = ltrim( $hex, '#' );
	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}
	return array( hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ) );
}

/**
 * Converts 0-255 integers to #rrggbb.
 *
 * @param int[] $rgb Red, green, blue.
 * @return string
 */
function kriswebb_rgb_to_hex( array $rgb ) {
	return sprintf( '#%02x%02x%02x', round( $rgb[0] ), round( $rgb[1] ), round( $rgb[2] ) );
}

/**
 * Relative luminance as defined by WCAG.
 *
 * @param string $hex Hex color.
 * @return float
 */
function kriswebb_luminance( $hex ) {
	$channels = array_map(
		static function ( $value ) {
			$value /= 255;
			return $value <= 0.03928 ? $value / 12.92 : pow( ( $value + 0.055 ) / 1.055, 2.4 );
		},
		kriswebb_hex_to_rgb( $hex )
	);
	return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
}

/**
 * WCAG contrast ratio between two colors.
 *
 * @param string $a Hex color.
 * @param string $b Hex color.
 * @return float
 */
function kriswebb_contrast( $a, $b ) {
	$la = kriswebb_luminance( $a );
	$lb = kriswebb_luminance( $b );
	return ( max( $la, $lb ) + 0.05 ) / ( min( $la, $lb ) + 0.05 );
}

/**
 * Mixes two colors.
 *
 * @param string $from   Hex color.
 * @param string $to     Hex color.
 * @param float  $weight Share of $to, 0 to 1.
 * @return string
 */
function kriswebb_mix( $from, $to, $weight ) {
	$a = kriswebb_hex_to_rgb( $from );
	$b = kriswebb_hex_to_rgb( $to );
	return kriswebb_rgb_to_hex(
		array(
			$a[0] + ( $b[0] - $a[0] ) * $weight,
			$a[1] + ( $b[1] - $a[1] ) * $weight,
			$a[2] + ( $b[2] - $a[2] ) * $weight,
		)
	);
}

/**
 * Picks white or near-black text, whichever is more readable on $background.
 *
 * @param string $background Hex color.
 * @return string
 */
function kriswebb_readable_on( $background ) {
	return kriswebb_contrast( '#ffffff', $background ) >= kriswebb_contrast( '#111111', $background ) ? '#ffffff' : '#111111';
}

/**
 * Moves $color away from $other until the pair reaches the minimum contrast.
 *
 * @param string $color Color to adjust.
 * @param string $other Color it must contrast with.
 * @param float  $min   Minimum contrast ratio.
 * @return string
 */
function kriswebb_ensure_contrast( $color, $other, $min = KRISWEBB_MIN_CONTRAST ) {
	$target = kriswebb_luminance( $other ) > 0.5 ? '#000000' : '#ffffff';
	for ( $i = 0; $i < 60 && kriswebb_contrast( $color, $other ) < $min; $i++ ) {
		$color = kriswebb_mix( $color, $target, 0.04 );
	}
	return $color;
}

/**
 * The four display modes: color scheme x contrast.
 *
 * Normal modes target WCAG AA (4.5:1); high contrast modes target AAA (7:1).
 *
 * @return array<string,array<string,mixed>>
 */
function kriswebb_modes() {
	return array(
		'light'    => array( 'bg' => '#ffffff', 'text' => '#1a1a1a', 'muted' => '#4a4a4a', 'border' => '#767676', 'min' => 4.5, 'high' => false ),
		'dark'     => array( 'bg' => '#121212', 'text' => '#ececec', 'muted' => '#b8b8b8', 'border' => '#8c8c8c', 'min' => 4.5, 'high' => false ),
		'light-hc' => array( 'bg' => '#ffffff', 'text' => '#000000', 'muted' => '#000000', 'border' => '#000000', 'min' => 7, 'high' => true ),
		'dark-hc'  => array( 'bg' => '#000000', 'text' => '#ffffff', 'muted' => '#ffffff', 'border' => '#ffffff', 'min' => 7, 'high' => true ),
	);
}

/**
 * Derives all color tokens for one mode from the two brand colors.
 *
 * @param string               $brand     Primary brand color.
 * @param string               $secondary Secondary brand color.
 * @param array<string,mixed>  $mode      One entry from kriswebb_modes().
 * @return array<string,string> Token name (without --) to value.
 */
function kriswebb_mode_palette( $brand, $secondary, array $mode ) {
	$bg   = $mode['bg'];
	$min  = $mode['min'];
	$dark = kriswebb_luminance( $bg ) < 0.5;

	// Links: the brand color moved until it is readable on the page background.
	$link       = kriswebb_ensure_contrast( $brand, $bg, $min );
	$link_hover = kriswebb_ensure_contrast( kriswebb_mix( $link, $dark ? '#ffffff' : '#000000', 0.3 ), $bg, $min );

	// Buttons: on dark backgrounds the button takes the lightened brand color so it stands out.
	$primary    = $dark ? $link : $brand;
	$on_primary = kriswebb_readable_on( $primary );
	$primary    = kriswebb_ensure_contrast( $primary, $on_primary, $min );

	$darker  = kriswebb_mix( $primary, '#000000', 0.2 );
	$lighter = kriswebb_mix( $primary, '#ffffff', 0.25 );
	$hover   = kriswebb_contrast( $on_primary, $darker ) >= kriswebb_contrast( $on_primary, $lighter ) ? $darker : $lighter;
	if ( kriswebb_contrast( $on_primary, $hover ) < $min ) {
		$hover = $primary;
	}
	// A button that is hard to tell from the page gets an outline in its text color.
	$primary_border = kriswebb_contrast( $primary, $bg ) >= 3 ? $primary : $on_primary;
	if ( $mode['high'] ) {
		$primary_border = $mode['text'];
	}

	// Secondary: surface color (footer, hovered secondary buttons) with readable text.
	if ( $mode['high'] ) {
		$surface      = $bg;
		$on_secondary = $mode['text'];
	} else {
		$surface      = $dark ? kriswebb_mix( $secondary, $bg, 0.85 ) : $secondary;
		$on_secondary = kriswebb_readable_on( $surface );
		$surface      = kriswebb_ensure_contrast( $surface, $on_secondary, $min );
	}

	return array(
		'color-bg'             => $bg,
		'color-text'           => $mode['text'],
		'color-muted'          => $mode['muted'],
		'color-border'         => $mode['border'],
		'color-brand'          => $brand,
		'color-accent'         => $link,
		'color-primary'        => $primary,
		'color-primary-hover'  => $hover,
		'color-primary-border' => $primary_border,
		'color-on-primary'     => $on_primary,
		'color-link'           => $link,
		'color-link-hover'     => $link_hover,
		'color-secondary'      => $surface,
		'color-on-secondary'   => $on_secondary,
		// Which logo variant is visible (only matters when a dark-mode logo is set).
		'logo-light-display'   => $dark ? 'none' : 'block',
		'logo-dark-display'    => $dark ? 'block' : 'none',
	);
}

/**
 * Builds the palette for one mode from the Customizer settings.
 *
 * @param string $mode One of the keys from kriswebb_modes().
 * @return array<string,string>
 */
function kriswebb_palette( $mode = 'light' ) {
	$brand     = sanitize_hex_color( get_theme_mod( 'kriswebb_color_primary', KRISWEBB_DEFAULT_PRIMARY ) ) ?: KRISWEBB_DEFAULT_PRIMARY;
	$secondary = sanitize_hex_color( get_theme_mod( 'kriswebb_color_secondary', KRISWEBB_DEFAULT_SECONDARY ) ) ?: KRISWEBB_DEFAULT_SECONDARY;
	$modes     = kriswebb_modes();
	return kriswebb_mode_palette( $brand, $secondary, $modes[ $mode ] );
}

/**
 * Declarations for one mode.
 *
 * @param string $mode Mode key.
 * @return string
 */
function kriswebb_mode_declarations( $mode ) {
	$css = 'color-scheme:' . ( str_starts_with( $mode, 'dark' ) ? 'dark' : 'light' ) . ';';
	foreach ( kriswebb_palette( $mode ) as $name => $value ) {
		$css .= '--' . $name . ':' . $value . ';';
	}
	return $css;
}

/**
 * All palettes as CSS.
 *
 * Effective scheme = visitor's choice (data-theme on <html>) or else the system setting.
 * Effective contrast = visitor's choice (data-contrast) or else the system setting.
 * Rules are ordered so later, more specific combinations win.
 *
 * @return string
 */
function kriswebb_palette_css() {
	$m = array();
	foreach ( array_keys( kriswebb_modes() ) as $mode ) {
		$m[ $mode ] = kriswebb_mode_declarations( $mode );
	}

	return implode(
		'',
		array(
			":root{{$m['light']}}",
			// Dark: system, or chosen.
			"@media (prefers-color-scheme:dark){:root:not([data-theme]){{$m['dark']}}}",
			":root[data-theme=dark]{{$m['dark']}}",
			// High contrast from the system (unless the visitor chose a contrast).
			"@media (prefers-contrast:more){:root:not([data-contrast]){{$m['light-hc']}}}",
			"@media (prefers-contrast:more) and (prefers-color-scheme:dark){:root:not([data-contrast]):not([data-theme]){{$m['dark-hc']}}}",
			"@media (prefers-contrast:more){:root:not([data-contrast])[data-theme=dark]{{$m['dark-hc']}}}",
			// High contrast chosen by the visitor.
			":root[data-contrast=more]{{$m['light-hc']}}",
			"@media (prefers-color-scheme:dark){:root[data-contrast=more]:not([data-theme]){{$m['dark-hc']}}}",
			":root[data-contrast=more][data-theme=dark]{{$m['dark-hc']}}",
		)
	);
}

add_action(
	'wp_enqueue_scripts',
	static function () {
		wp_add_inline_style( 'kriswebb', kriswebb_palette_css() );
	},
	20
);

/**
 * Applies the visitor's saved display choices before first paint (prevents a flash of the wrong theme).
 * The choice is stored in localStorage only; the HTML is identical for everyone, so page caching is unaffected.
 */
add_action(
	'wp_head',
	static function () {
		echo '<meta name="color-scheme" content="light dark">' . "\n";
		echo '<script>try{var d=document.documentElement,t=localStorage.getItem("kriswebb-theme"),c=localStorage.getItem("kriswebb-contrast");if(t==="light"||t==="dark"){d.dataset.theme=t}if(c==="more"||c==="standard"){d.dataset.contrast=c}}catch(e){}</script>' . "\n";
	},
	1
);
