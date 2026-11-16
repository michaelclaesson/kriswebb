<?php
/**
 * Single post.
 *
 * @package Kriswebb
 */

defined('ABSPATH') || exit;

get_header();

while (have_posts()) {
    the_post();
    ?>
	<article <?php post_class(); ?>>
		<div class="container container--heading">
			<?php echo Kriswebb\Editor\Editor::withPencil(the_title('<h1 class="page-title">', '</h1>', false), __('Edit heading', 'kriswebb')); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the title filters and the helper.?>
			<p class="post-card__meta">
				<time datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date()); ?></time>
				<?php Kriswebb\Theme\Posts::categories(); ?>
			</p>
			<?php
            // The summary, with a pencil while editing (also when there is no summary yet, to add one).
            $lead = has_excerpt()
                ? Kriswebb\Editor\Editor::withPencil('<p class="post-lead">' . esc_html(get_the_excerpt()) . '</p>', __('Edit summary', 'kriswebb'))
                : Kriswebb\Editor\Editor::withPencil('', __('Add a summary', 'kriswebb'));
            echo $lead; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above and by the helper.
            ?>
		</div>
		<?php // The modules of the news item; the front-end editor works on this element.?>
		<div class="modules entry-content"><?php the_content(); ?></div>
	</article>
	<?php
}

get_footer();
