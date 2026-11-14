<?php
/**
 * Front page: renders the modules (blocks) of the page in order.
 *
 * @package Kriswebb
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) {
	the_post();

	// The first module heading (normally the hero) becomes the h1 of the page.
	Kriswebb\Modules\PageHeading::offer();
	$content = apply_filters( 'the_content', get_the_content() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core filter.

	// No module heading on the page: keep a hidden h1 so there is always exactly one.
	if ( ! Kriswebb\Modules\PageHeading::wasTaken() ) {
		?>
		<h1 class="screen-reader-text"><?php the_title(); ?></h1>
		<?php
	}
	?>
	<div class="modules entry-content"><?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Filtered post content. ?></div>
	<?php
}

get_footer();
