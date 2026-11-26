<?php
/**
 * Post list used by the news page and archives.
 *
 * @package Kriswebb
 */

defined('ABSPATH') || exit;

if (! have_posts()) {
    echo '<p>' . esc_html__('No posts yet.', 'kriswebb') . '</p>';
    return;
}
?>
<div class="post-list">
	<?php
    while (have_posts()) {
        the_post();
        ?>
		<article class="<?php echo esc_attr(implode(' ', Kriswebb\Theme\Posts::cardClasses())); ?>">
			<?php Kriswebb\Theme\Posts::pinnedMark(); ?>
			<?php Kriswebb\Theme\Posts::categories(); ?>
			<h2 class="post-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?> <span class="post-card__arrow" aria-hidden="true">→</span></a></h2>
			<div class="post-card__excerpt"><?php the_excerpt(); ?></div>
			<p class="post-card__footer"><?php Kriswebb\Theme\Posts::timestamps(); ?></p>
		</article>
		<?php
    }
?>
</div>
<?php
the_posts_pagination(
    [
        'mid_size' => 1,
        'prev_text' => esc_html__('Previous', 'kriswebb'),
        'next_text' => esc_html__('Next', 'kriswebb'),
        'screen_reader_text' => esc_html__('Posts navigation', 'kriswebb'),
        'aria_label' => esc_attr__('Posts', 'kriswebb'),
    ],
);
