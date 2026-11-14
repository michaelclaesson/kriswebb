<?php
/**
 * Template helper functions.
 *
 * @package Kriswebb
 */

defined( 'ABSPATH' ) || exit;

/**
 * Builds a logo <img> with a guaranteed alt text.
 *
 * @param int    $attachment_id Attachment ID.
 * @param string $class         CSS class.
 * @param string $fallback_alt  Used when the image has no alt text.
 * @return string
 */
function kriswebb_logo_image( $attachment_id, $class, $fallback_alt ) {
	$alt = trim( (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) );
	return wp_get_attachment_image(
		$attachment_id,
		'full',
		false,
		array(
			'class' => $class,
			'alt'   => '' !== $alt ? $alt : $fallback_alt,
		)
	);
}

/**
 * Outputs the logo from the Customizer, or the site name as text if no logo is set.
 *
 * The link always has an accessible name. If a dark-mode logo is set, both
 * images are output and CSS shows the one matching the current mode.
 */
function kriswebb_the_brand() {
	$name    = get_bloginfo( 'name' );
	$logo_id = (int) get_theme_mod( 'custom_logo' );
	$dark_id = (int) get_theme_mod( 'kriswebb_logo_dark' );
	$light   = $logo_id ? kriswebb_logo_image( $logo_id, 'site-logo site-logo--light', $name ) : '';
	$dark    = ( $logo_id && $dark_id ) ? kriswebb_logo_image( $dark_id, 'site-logo site-logo--dark', $name ) : '';

	if ( $light ) {
		echo '<a class="site-brand" href="' . esc_url( home_url( '/' ) ) . '" rel="home">' . $light . $dark . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markup from WordPress.
		return;
	}

	echo '<a class="site-brand site-brand--text" href="' . esc_url( home_url( '/' ) ) . '" rel="home">' . esc_html( $name ) . '</a>';
}

/**
 * Outputs the main menu, but only if a menu is assigned to the "mainmenu" location.
 */
function kriswebb_the_main_menu() {
	if ( ! has_nav_menu( 'mainmenu' ) ) {
		return;
	}
	?>
	<nav class="main-nav" id="main-nav" aria-label="<?php echo esc_attr__( 'Main menu', 'kriswebb' ); ?>">
		<?php
		wp_nav_menu(
			array(
				'theme_location' => 'mainmenu',
				'container'      => false,
				'menu_class'     => 'main-nav__list',
				'fallback_cb'    => false,
				'depth'          => 2,
			)
		);
		?>
	</nav>
	<?php
}

/**
 * Initials for the avatar: first letters of the first and last name, or the first two letters.
 *
 * @param WP_User $user User.
 * @return string
 */
function kriswebb_initials( WP_User $user ) {
	$name  = trim( $user->display_name ?: $user->user_login );
	$parts = preg_split( '/\s+/u', $name );
	if ( count( $parts ) > 1 ) {
		$initials = mb_substr( $parts[0], 0, 1 ) . mb_substr( end( $parts ), 0, 1 );
	} else {
		$initials = mb_substr( $name, 0, 2 );
	}
	return mb_strtoupper( $initials );
}

/**
 * Outputs the login button, or an avatar with an account menu (current user and logout).
 *
 * The menu is a native <details> disclosure: it opens on click or Enter/Space,
 * works without JavaScript and is not hover-only (hover does not work for touch or keyboard users).
 */
function kriswebb_the_account() {
	if ( ! is_user_logged_in() ) {
		?>
		<a class="button button--small" href="<?php echo esc_url( wp_login_url( home_url( '/' ) ) ); ?>"><?php esc_html_e( 'Log in', 'kriswebb' ); ?></a>
		<?php
		return;
	}

	$user = wp_get_current_user();
	?>
	<details class="header-tool account">
		<summary class="header-tool__button">
			<span class="avatar" aria-hidden="true"><?php echo esc_html( kriswebb_initials( $user ) ); ?></span>
			<span class="screen-reader-text">
				<?php
				/* translators: %s: the user's display name */
				echo esc_html( sprintf( __( 'Account menu for %s', 'kriswebb' ), $user->display_name ) );
				?>
			</span>
		</summary>
		<div class="popover">
			<p class="popover__title">
				<?php
				printf(
					/* translators: %s: the user's display name */
					esc_html__( 'Logged in as %s', 'kriswebb' ),
					'<strong>' . esc_html( $user->display_name ) . '</strong>'
				);
				?>
			</p>
			<a class="button button--secondary button--small" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><?php esc_html_e( 'Log out', 'kriswebb' ); ?></a>
		</div>
	</details>
	<?php
}

/**
 * Outputs one radio option.
 *
 * @param string $name    Group name.
 * @param string $value   Value ("" = follow the system).
 * @param string $label   Visible label.
 * @param bool   $checked Whether it is selected by default.
 */
function kriswebb_pref_radio( $name, $value, $label, $checked = false ) {
	?>
	<label class="pref-option">
		<input type="radio" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>" <?php checked( $checked ); ?>>
		<span><?php echo esc_html( $label ); ?></span>
	</label>
	<?php
}

/**
 * Outputs the display settings (color scheme and contrast) as a small icon button with a popover.
 *
 * Hidden until JavaScript enables it; system preferences (dark mode, high
 * contrast) work without JavaScript. Choices are saved in localStorage.
 */
function kriswebb_the_display_settings() {
	?>
	<details class="header-tool display-settings" data-display-settings hidden>
		<summary class="header-tool__button header-tool__button--icon">
			<svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="22" height="22"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2"/><path d="M12 3a9 9 0 0 1 0 18z" fill="currentColor"/></svg>
			<span class="screen-reader-text"><?php esc_html_e( 'Display settings', 'kriswebb' ); ?></span>
		</summary>
		<div class="popover">
			<fieldset class="pref-group">
				<legend><?php esc_html_e( 'Theme', 'kriswebb' ); ?></legend>
				<?php
				kriswebb_pref_radio( 'kriswebb-theme', '', __( 'System', 'kriswebb' ), true );
				kriswebb_pref_radio( 'kriswebb-theme', 'light', __( 'Light', 'kriswebb' ) );
				kriswebb_pref_radio( 'kriswebb-theme', 'dark', __( 'Dark', 'kriswebb' ) );
				?>
			</fieldset>
			<fieldset class="pref-group">
				<legend><?php esc_html_e( 'Contrast', 'kriswebb' ); ?></legend>
				<?php
				kriswebb_pref_radio( 'kriswebb-contrast', '', __( 'System', 'kriswebb' ), true );
				kriswebb_pref_radio( 'kriswebb-contrast', 'standard', __( 'Standard', 'kriswebb' ) );
				kriswebb_pref_radio( 'kriswebb-contrast', 'more', __( 'High', 'kriswebb' ) );
				?>
			</fieldset>
		</div>
	</details>
	<?php
}

/**
 * Outputs the site footer: two optional text columns, a centered link list and the copyright line.
 */
function kriswebb_the_footer() {
	$defaults = kriswebb_footer_defaults();

	$columns = array_filter(
		array(
			(string) get_theme_mod( 'kriswebb_footer_col1', $defaults['kriswebb_footer_col1'] ),
			(string) get_theme_mod( 'kriswebb_footer_col2', $defaults['kriswebb_footer_col2'] ),
		),
		static function ( $text ) {
			return '' !== trim( $text );
		}
	);

	// An empty field hides the copyright line.
	$copyright = trim( (string) get_theme_mod( 'kriswebb_footer_copy', $defaults['kriswebb_footer_copy'] ) );
	$copyright = str_replace( array( '{year}', '{site_name}' ), array( wp_date( 'Y' ), get_bloginfo( 'name' ) ), $copyright );
	?>
	<footer class="site-footer">
		<div class="site-footer__inner">
			<?php if ( $columns ) : ?>
				<div class="site-footer__columns site-footer__columns--<?php echo count( $columns ); ?>">
					<?php foreach ( $columns as $text ) : ?>
						<div class="site-footer__column"><?php echo wp_kses_post( wpautop( $text ) ); ?></div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<?php if ( has_nav_menu( 'footermenu' ) ) : ?>
				<nav class="site-footer__nav" aria-label="<?php echo esc_attr__( 'Footer menu', 'kriswebb' ); ?>">
					<?php
					wp_nav_menu(
						array(
							'theme_location' => 'footermenu',
							'container'      => false,
							'menu_class'     => 'site-footer__links',
							'fallback_cb'    => false,
							'depth'          => 1,
						)
					);
					?>
				</nav>
			<?php endif; ?>

			<?php if ( '' !== $copyright ) : ?>
				<p class="site-footer__copyright"><?php echo esc_html( $copyright ); ?></p>
			<?php endif; ?>
		</div>
	</footer>
	<?php
}
