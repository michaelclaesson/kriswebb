<?php
/**
 * Not found.
 *
 * @package Kriswebb
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="container">
	<h1 class="page-title"><?php esc_html_e( 'Page not found', 'kriswebb' ); ?></h1>
	<p><?php esc_html_e( 'The page you are looking for does not exist or has been moved.', 'kriswebb' ); ?></p>
	<p><a class="button" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Go to the start page', 'kriswebb' ); ?></a></p>
</div>
<?php
get_footer();
