<?php
/**
 * Small helpers for the markup of posts.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Theme;

defined('ABSPATH') || exit;

final class Posts
{
    /**
     * Category navigation for the news page and category archives: "All news" and each category
     * that has posts. The current one is marked with aria-current.
     */
    public static function categoryNav(): void
    {
        $terms = get_categories(['hide_empty' => true]);
        if (count($terms) < 1) {
            return;
        }
        $news_page = (int) get_option('page_for_posts');
        $all_url = $news_page ? get_permalink($news_page) : home_url('/');
        $current = is_category() ? get_queried_object_id() : 0;
        ?>
		<nav class="category-nav" aria-label="<?php esc_attr_e('News categories', 'kriswebb'); ?>">
			<ul class="category-nav__list" role="list">
				<li><a href="<?php echo esc_url($all_url); ?>"<?php echo $current ? '' : ' aria-current="page"'; ?>><?php esc_html_e('All news', 'kriswebb'); ?></a></li>
				<?php foreach ($terms as $term) : ?>
					<li><a href="<?php echo esc_url(get_category_link($term)); ?>"<?php echo $current === $term->term_id ? ' aria-current="page"' : ''; ?>><?php echo esc_html($term->name); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</nav>
		<?php
    }

    /**
     * Shows publication and, when separately visible at minute precision, the last WordPress edit.
     */
    public static function timestamps(): void
    {
        $published = get_post_datetime(null, 'date', 'gmt') ?: get_post_datetime();
        if (! $published) {
            return;
        }
        $modified = get_post_datetime(null, 'modified', 'gmt') ?: get_post_datetime(null, 'modified');
        $updated = $modified && intdiv($modified->getTimestamp(), 60) > intdiv($published->getTimestamp(), 60);
        /* translators: Localized PHP date format for a news timestamp. Escape literal letters with a backslash. */
        $format = __('F j, Y \a\t H:i', 'kriswebb');
        ?>
		<span class="post-timestamps">
			<span>
				<strong><?php esc_html_e('Published', 'kriswebb'); ?></strong>
				<time datetime="<?php echo esc_attr($published->format(DATE_W3C)); ?>"><?php echo esc_html(wp_date($format, $published->getTimestamp())); ?></time>
			</span>
			<?php if ($updated) : ?>
				<span class="post-timestamps__updated">
					<strong><?php esc_html_e('Last updated', 'kriswebb'); ?></strong>
					<time datetime="<?php echo esc_attr($modified->format(DATE_W3C)); ?>"><?php echo esc_html(wp_date($format, $modified->getTimestamp())); ?></time>
				</span>
			<?php endif; ?>
		</span>
		<?php
    }

    public static function boot(): void
    {
        add_filter('the_posts', [self::class, 'pinFirstInCategory'], 10, 2);
    }

    /**
     * Class for a news card: "post-card--pinned" when the current post is pinned. WordPress's own
     * "sticky" class only exists on the news page, so the styling does not rely on it.
     *
     * @param string $extra Other classes.
     * @return string[]
     */
    public static function cardClasses(string $extra = 'post-card'): array
    {
        return get_post_class($extra . (is_sticky() ? ' post-card--pinned' : ''));
    }

    /**
     * WordPress puts pinned posts first on the news page only. Do the same on the first page of a
     * category: its pinned posts first, also those that are older than the page's posts.
     *
     * @param \WP_Post[] $posts Posts of the query.
     * @param \WP_Query  $query The query.
     * @return \WP_Post[]
     */
    public static function pinFirstInCategory(array $posts, \WP_Query $query): array
    {
        if (! $query->is_main_query() || ! $query->is_category() || $query->is_paged()) {
            return $posts;
        }
        $sticky = array_map('intval', (array) get_option('sticky_posts'));
        $term = (int) $query->get_queried_object_id();
        if (! $sticky || ! $term) {
            return $posts;
        }
        $pinned = get_posts(
            [
                'post_type' => 'post',
                'post_status' => 'publish',
                'post__in' => $sticky,
                'cat' => $term,
                'posts_per_page' => -1,
                'ignore_sticky_posts' => true,
                'no_found_rows' => true,
            ],
        );
        if (! $pinned) {
            return $posts;
        }
        $pinned_ids = wp_list_pluck($pinned, 'ID');
        $rest = array_filter($posts, static fn(\WP_Post $post) => ! in_array($post->ID, $pinned_ids, true));
        return array_merge($pinned, array_values($rest));
    }

    /**
     * A visible (text, not color alone) mark on the current post when it is pinned.
     */
    public static function pinnedMark(): void
    {
        if (is_sticky()) {
            echo '<span class="post-pinned">' . Icons::svg('pin') . '<span class="screen-reader-text">' . esc_html__('Pinned', 'kriswebb') . '</span></span>';
        }
    }

    /**
     * Prints the categories of the current post as text (not as color alone).
     */
    public static function categories(): void
    {
        $categories = get_the_category();
        if (! $categories) {
            return;
        }
        ?>
		<span class="post-categories"><span class="screen-reader-text"><?php esc_html_e('Category:', 'kriswebb'); ?></span> <?php
            $links = [];
        foreach ($categories as $category) {
            $links[] = '<a href="' . esc_url(get_category_link($category)) . '">' . esc_html($category->name) . '</a>';
        }
        echo implode(', ', $links); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
        ?></span>
		<?php
    }
}
