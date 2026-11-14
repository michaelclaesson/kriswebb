<?php
/**
 * Header.
 *
 * @package Kriswebb
 */

defined( 'ABSPATH' ) || exit;
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main"><?php esc_html_e( 'Skip to content', 'kriswebb' ); ?></a>
<header class="site-header">
	<div class="site-header__inner">
		<?php kriswebb_the_brand(); ?>

		<?php if ( has_nav_menu( 'mainmenu' ) ) : ?>
			<button type="button" class="nav-toggle" aria-expanded="false" aria-controls="main-nav" hidden>
				<?php esc_html_e( 'Menu', 'kriswebb' ); ?>
			</button>
			<?php kriswebb_the_main_menu(); ?>
		<?php endif; ?>

		<div class="header-tools">
			<?php kriswebb_the_display_settings(); ?>
			<?php kriswebb_the_account(); ?>
		</div>
	</div>
</header>
<main id="main" tabindex="-1">
