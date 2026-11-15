<?php
/**
 * Single page.
 *
 * @package Kriswebb
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) {
	the_post();
	?>
	<article>
		<div class="container container--heading">
			<h1 class="page-title"><?php the_title(); ?></h1>
		</div>
		<?php // The modules of the page; the front-end editor works on this element. ?>
		<div class="modules entry-content"><?php the_content(); ?></div>
	</article>
	<?php
}

get_footer();
