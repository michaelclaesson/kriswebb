<?php
/**
 * Single post.
 *
 * @package Kriswebb
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) {
	the_post();
	?>
	<article <?php post_class(); ?>>
		<div class="container container--heading">
			<h1 class="page-title"><?php the_title(); ?></h1>
			<p class="post-card__meta">
				<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
				<?php Kriswebb\Theme\Posts::categories(); ?>
			</p>
			<?php if ( has_excerpt() ) : ?>
				<p class="post-lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
			<?php endif; ?>
		</div>
		<?php // The modules of the news item; the front-end editor works on this element. ?>
		<div class="modules entry-content"><?php the_content(); ?></div>
	</article>
	<?php
}

get_footer();
