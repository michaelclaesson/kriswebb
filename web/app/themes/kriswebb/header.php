<?php
/**
 * Header.
 *
 * @package Kriswebb
 */

defined('ABSPATH') || exit;
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo('charset'); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main"><?php esc_html_e('Skip to content', 'kriswebb'); ?></a>
<?php \Kriswebb\Theme\Header::render(); ?>
<?php \Kriswebb\Theme\GlobalNotice::render(); ?>
<?php \Kriswebb\Theme\Breadcrumbs::render(); ?>
<main id="main" tabindex="-1">
