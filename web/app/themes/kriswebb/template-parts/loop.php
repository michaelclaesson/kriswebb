<?php
/**
 * Post list used by the news page and archives.
 *
 * @package Kriswebb
 */

defined( 'ABSPATH' ) || exit;

if ( ! have_posts() ) {
	echo '<p>' . esc_html__( 'No posts yet.', 'kriswebb' ) . '</p>';
	return;
}
?>
<div class="post-list">
	<?php
	while ( have_posts() ) {
		the_post();
		?>
		<article <?php post_class( 'post-card' ); ?>>
			<p class="post-card__meta"><time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time> <?php Kriswebb\Theme\Posts::categories(); ?></p>
			<h2 class="post-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
			<div class="post-card__excerpt"><?php the_excerpt(); ?></div>
		</article>
		<?php
	}
	?>
</div>
<?php
the_posts_pagination(
	array(
		'mid_size'           => 1,
		'prev_text'          => esc_html__( 'Previous', 'kriswebb' ),
		'next_text'          => esc_html__( 'Next', 'kriswebb' ),
		'screen_reader_text' => esc_html__( 'Posts navigation', 'kriswebb' ),
		'aria_label'         => esc_attr__( 'Posts', 'kriswebb' ),
	)
);
