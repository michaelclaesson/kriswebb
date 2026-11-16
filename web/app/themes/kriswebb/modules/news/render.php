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

$args = [
    'post_type' => 'post',
    'post_status' => 'publish',
    'posts_per_page' => max(1, min(12, (int) $fields['count'])),
    'ignore_sticky_posts' => true,
    'no_found_rows' => true,
];
if ('' !== $fields['category']) {
    $args['cat'] = (int) $fields['category'];
}
$query = new WP_Query($args);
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
	<ul class="module-news__list<?php echo 'cards' === $fields['display'] ? ' module-news__list--cards module-news__list--columns-' . (int) $fields['columns'] : ''; ?>">
		<?php
    while ($query->have_posts()) {
        $query->the_post();
        $categories = 'yes' === $fields['showCategories'] ? get_the_category() : [];
        ?>
			<li class="module-news__item">
				<p class="module-news__meta">
					<time datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date()); ?></time>
					<?php if ($categories) : ?>
						<span class="module-news__categories">
							<span class="screen-reader-text"><?php esc_html_e('Category:', 'kriswebb'); ?></span>
							<?php
                            $links = [];
        foreach ($categories as $category) {
            $links[] = '<a href="' . esc_url(get_category_link($category)) . '">' . esc_html($category->name) . '</a>';
        }
        echo implode(', ', $links);
        ?>
						</span>
					<?php endif; ?>
				</p>
				<?php printf('<%1$s class="module-news__title"><a href="%2$s">%3$s</a></%1$s>', $item_tag, esc_url(get_permalink()), esc_html(get_the_title())); ?>
				<?php if (has_excerpt()) : ?>
					<p class="module-news__summary"><?php echo esc_html(get_the_excerpt()); ?></p>
				<?php endif; ?>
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
