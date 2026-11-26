<?php
/**
 * News: the latest posts with category, summary (the excerpt) and a link to each.
 *
 * @package Kriswebb
 *
 * @var array<string,mixed> $fields Sanitized field values.
 * @var callable            $render Returns safe HTML for a field.
 * @var Kriswebb\Modules\Module $module The module.
 */

defined('ABSPATH') || exit;

$count = max(1, min(12, (int) $fields['count']));
$args = [
    'post_type' => 'post',
    'post_status' => 'publish',
    'ignore_sticky_posts' => true,
    'no_found_rows' => true,
    'fields' => 'ids',
];
if ('' !== $fields['category']) {
    $args['cat'] = (int) $fields['category'];
}
// Pinned news (WordPress "sticky" posts) always comes first, newest first, then the latest of the rest.
$sticky = array_map('intval', (array) get_option('sticky_posts'));
$pinned = $sticky ? (new WP_Query($args + ['post__in' => $sticky, 'posts_per_page' => $count]))->posts : [];
$rest = count($pinned) < $count ? (new WP_Query($args + ['post__not_in' => $sticky, 'posts_per_page' => $count - count($pinned)]))->posts : [];
$ids = array_map('intval', array_merge($pinned, $rest));
$query = new WP_Query(
    [
        'post_type' => 'post',
        'post_status' => 'publish',
        'post__in' => $ids ?: [0],
        'orderby' => 'post__in',
        'posts_per_page' => $count,
        'ignore_sticky_posts' => true,
        'no_found_rows' => true,
    ],
);
$has_posts = $query->have_posts();

$heading = $render('heading');
$heading_tag = '' !== $heading ? Kriswebb\Modules\PageHeading::tag() : '';
$item_tag = 'h1' === $heading_tag || '' === $heading_tag ? 'h2' : 'h3';

// The button always leads to the news page (the page set as "Posts page"), or to the front page
// when posts are shown there. Only its text is chosen.
$archive_label = $render('archiveLabel');
$posts_page = (int) get_option('page_for_posts');
$archive_url = $posts_page ? (string) get_permalink($posts_page) : home_url('/');

// Values are escaped by the field types and by the escaping functions below.
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
?>
<div class="module-news__inner">
	<?php
    if ('' !== $heading) {
        printf('<%1$s class="module-news__heading">%2$s</%1$s>', $heading_tag, $heading);
    }
?>
	<?php if (! $has_posts) : ?>
		<p class="module-news__empty"><?php esc_html_e('There is no news right now.', 'kriswebb'); ?></p>
	<?php else : ?>
	<ul role="list" class="module-news__list<?php echo 'cards' === $fields['display'] ? ' module-news__list--cards module-news__list--columns-' . (int) $fields['columns'] : ''; ?>">
		<?php
    while ($query->have_posts()) {
        $query->the_post();
        ?>
			<li class="<?php echo esc_attr(implode(' ', Kriswebb\Theme\Posts::cardClasses('module-news__item post-card'))); ?>">
				<?php Kriswebb\Theme\Posts::pinnedMark(); ?>
				<?php if ('yes' === $fields['showCategories']) : ?>
					<?php Kriswebb\Theme\Posts::categories(); ?>
				<?php endif; ?>
				<?php printf('<%1$s class="post-card__title"><a href="%2$s">%3$s <span class="post-card__arrow" aria-hidden="true">→</span></a></%1$s>', $item_tag, esc_url(get_permalink()), esc_html(get_the_title())); ?>
				<?php if (has_excerpt()) : ?>
					<p class="post-card__excerpt"><?php echo esc_html(get_the_excerpt()); ?></p>
				<?php endif; ?>
				<p class="post-card__footer"><?php Kriswebb\Theme\Posts::timestamps(); ?></p>
			</li>
			<?php
    }
wp_reset_postdata();
?>
	</ul>
	<?php endif; ?>
	<?php if ($has_posts && '' !== $archive_label) : ?>
		<p class="module-news__actions"><a class="button" href="<?php echo esc_url($archive_url); ?>"><?php echo $archive_label; ?></a></p>
	<?php endif; ?>
</div>
