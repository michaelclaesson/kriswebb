<?php
/**
 * Breadcrumbs shown at the top of every subpage.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Theme;

defined('ABSPATH') || exit;

final class Breadcrumbs
{
    private static bool $after_hero = false;

    public static function boot(): void
    {
        add_filter('render_block_kriswebb/hero', [self::class, 'afterHero'], 10, 2);
    }

    /**
     * True when the page starts with a visible hero: the breadcrumbs then come below it, not above.
     */
    private static function startsWithHero(): bool
    {
        if (! is_singular()) {
            return false;
        }
        foreach (parse_blocks((string) get_post_field('post_content', get_queried_object_id())) as $block) {
            if (empty($block['blockName'])) {
                continue; // Whitespace between blocks.
            }
            if ('kriswebb/hero' !== $block['blockName']) {
                return false;
            }
            $module = \Kriswebb\Modules\Modules::forBlock($block['blockName']);
            return $module && $module->isEnabled((array) ($block['attrs'] ?? []));
        }
        return false;
    }

    /**
     * Adds the breadcrumbs after the first hero of the page being shown (not in editor previews).
     *
     * @param string $html Rendered hero.
     */
    public static function afterHero(string $html): string
    {
        if ('' === $html || ! self::$after_hero || ! did_action('wp_body_open')) {
            return $html;
        }
        self::$after_hero = false;
        ob_start();
        self::output();
        return $html . ob_get_clean();
    }

    /**
     * The trail for the current request: label and address (empty for the current page).
     *
     * @return array<int,array{0:string,1:string}>
     */
    public static function trail(): array
    {
        if (is_front_page() || is_404()) {
            return [];
        }

        $trail = [[__('Home', 'kriswebb'), home_url('/')]];
        $news_page = (int) get_option('page_for_posts');
        $news = $news_page ? [get_the_title($news_page), (string) get_permalink($news_page)] : null;

        if (is_home()) {
            $trail[] = [single_post_title('', false) ?: __('News', 'kriswebb'), ''];
        } elseif (is_singular('post')) {
            if ($news) {
                $trail[] = $news;
            }
            // The default category says nothing, so it is left out.
            $default = (int) get_option('default_category');
            foreach (get_the_category() as $category) {
                if ($category->term_id !== $default) {
                    /* translators: %s: category name. */
                    $trail[] = [sprintf(__('Category: %s', 'kriswebb'), $category->name), get_category_link($category)];
                    break;
                }
            }
            $trail[] = [get_the_title(), ''];
        } elseif (is_category()) {
            if ($news) {
                $trail[] = $news;
            }
            /* translators: %s: category name. */
            $trail[] = [sprintf(__('Category: %s', 'kriswebb'), single_cat_title('', false)), ''];
        } elseif (is_page()) {
            foreach (array_reverse(get_post_ancestors(get_queried_object_id())) as $ancestor) {
                $trail[] = [get_the_title($ancestor), (string) get_permalink($ancestor)];
            }
            $trail[] = [get_the_title(), ''];
        } else {
            $trail[] = [wp_strip_all_tags(get_the_archive_title()), ''];
        }

        return $trail;
    }

    /**
     * Called from the header: prints the breadcrumbs unless they belong below a hero.
     */
    public static function render(): void
    {
        if (self::startsWithHero()) {
            self::$after_hero = true;
            return;
        }
        self::output();
    }

    private static function output(): void
    {
        $trail = self::trail();
        if (count($trail) < 2) {
            return;
        }
        ?>
		<nav class="breadcrumbs" aria-label="<?php esc_attr_e('Breadcrumb', 'kriswebb'); ?>">
			<div class="container">
				<ol class="breadcrumbs__list">
				<?php foreach ($trail as $item) : ?>
					<li>
						<?php if ($item[1]) : ?>
							<a href="<?php echo esc_url($item[1]); ?>"><?php echo esc_html($item[0]); ?></a>
						<?php else : ?>
							<span aria-current="page"><?php echo esc_html($item[0]); ?></span>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ol>
			</div>
		</nav>
		<?php
    }
}
