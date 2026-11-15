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
			<ul class="category-nav__list">
				<li><a href="<?php echo esc_url($all_url); ?>"<?php echo $current ? '' : ' aria-current="page"'; ?>><?php esc_html_e('All news', 'kriswebb'); ?></a></li>
				<?php foreach ($terms as $term) : ?>
					<li><a href="<?php echo esc_url(get_category_link($term)); ?>"<?php echo $current === $term->term_id ? ' aria-current="page"' : ''; ?>><?php echo esc_html($term->name); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</nav>
		<?php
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
