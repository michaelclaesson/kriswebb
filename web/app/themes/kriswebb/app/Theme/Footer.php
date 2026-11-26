<?php
/**
 * The site footer: two optional text columns, a centered link list and the copyright line.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Theme;

defined('ABSPATH') || exit;

final class Footer
{
    /**
     * Neutral default content. An editor turns a part off by clearing its field.
     *
     * @return array<string,string>
     */
    public static function defaults(): array
    {
        return [
            'kriswebb_footer_col1' => '<strong>' . __('Contact', 'kriswebb') . '</strong><br>' . __('Phone:', 'kriswebb') . ' 000-000 00 00<br>' . __('Email:', 'kriswebb') . ' <a href="mailto:info@example.com">info@example.com</a>',
            'kriswebb_footer_col2' => '<strong>' . __('About this website', 'kriswebb') . '</strong><br>' . __('This website provides information during disruptions and crises.', 'kriswebb'),
            'kriswebb_footer_copy' => '© {year} {site_name}',
        ];
    }

    public static function render(): void
    {
        $defaults = self::defaults();

        $columns = array_filter(
            [
                (string) get_theme_mod('kriswebb_footer_col1', $defaults['kriswebb_footer_col1']),
                (string) get_theme_mod('kriswebb_footer_col2', $defaults['kriswebb_footer_col2']),
            ],
            static function ($text) {
                return '' !== trim($text);
            },
        );

        // An empty field hides the copyright line.
        $copyright = trim((string) get_theme_mod('kriswebb_footer_copy', $defaults['kriswebb_footer_copy']));
        $copyright = str_replace(['{year}', '{site_name}'], [wp_date('Y'), get_bloginfo('name')], $copyright);
        ?>
	<footer class="site-footer">
		<?php EditLink::render('kriswebb_footer', __('Edit footer', 'kriswebb'), 'site-footer'); ?>
		<div class="site-footer__inner">
			<?php if ($columns) : ?>
				<div class="site-footer__columns site-footer__columns--<?php echo count($columns); ?>">
					<?php foreach ($columns as $text) : ?>
						<div class="site-footer__column"><?php echo wp_kses_post(wpautop($text)); ?></div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<?php if (has_nav_menu('footermenu')) : ?>
				<nav class="site-footer__nav" aria-label="<?php echo esc_attr__('Footer menu', 'kriswebb'); ?>">
					<?php
                    wp_nav_menu(
                        [
                            'theme_location' => 'footermenu',
                            'container' => false,
                            'menu_class' => 'site-footer__links',
                            'fallback_cb' => false,
                            'depth' => 1,
                        ],
                    );
			    ?>
				</nav>
			<?php endif; ?>

			<?php if ('' !== $copyright) : ?>
				<p class="site-footer__copyright"><?php echo esc_html($copyright); ?></p>
			<?php endif; ?>
		</div>
	</footer>
		<?php
    }
}
