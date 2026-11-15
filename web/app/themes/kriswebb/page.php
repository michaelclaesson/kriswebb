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
	// A hero heading becomes the h1 of the page and replaces the page title; without one the
	// page title is shown. The content is rendered first to know which.
	Kriswebb\Modules\PageHeading::offerFor( get_post() );
	$content = apply_filters( 'the_content', get_the_content() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core filter.
	?>
	<article>
		<?php if ( ! Kriswebb\Modules\PageHeading::wasTaken() ) : ?>
			<div class="container container--heading">
				<h1 class="page-title"><?php the_title(); ?></h1>
			</div>
		<?php endif; ?>
		<?php // The modules of the page; the front-end editor works on this element. ?>
		<div class="modules entry-content"><?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Filtered post content. ?></div>
	</article>
	<?php
}

get_footer();
