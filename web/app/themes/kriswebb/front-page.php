<?php
/**
 * Front page. The page content (later: the modules) is rendered as is.
 *
 * @package Kriswebb
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) {
	the_post();
	?>
	<div class="container">
		<h1 class="screen-reader-text"><?php the_title(); ?></h1>
		<div class="entry-content"><?php the_content(); ?></div>
	</div>
	<?php
}

get_footer();
