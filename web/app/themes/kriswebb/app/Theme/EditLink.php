<?php
/**
 * A small pencil link from the public site to the matching place in the Customizer.
 * Only for users who may customize the theme. It is invisible until the area is hovered
 * or the link has keyboard focus (CSS); on touch screens it is always visible.
 * Not shown inside the Customizer preview, which has its own pencils.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Theme;

defined('ABSPATH') || exit;

final class EditLink
{
    /**
     * @param string $section Customizer section to open.
     * @param string $label   Accessible name, for example "Edit footer".
     * @param string $action  Front-end editor dialog to open: site-header or site-footer.
     */
    public static function render(string $section, string $label, string $action = 'site-header'): void
    {
        if (is_customize_preview() || ! current_user_can('customize')) {
            return;
        }
        ?>
		<?php // Editors with the front-end editor change it in a dialog on the page; others go to the Customizer.?>
		<?php if (\Kriswebb\Editor\Dock::isVisible()) : ?>
		<button type="button" class="edit-link" data-kw-action="<?php echo esc_attr($action); ?>">
		<?php else : ?>
		<a class="edit-link" href="<?php echo esc_url(self::url($section)); ?>">
		<?php endif; ?>
			<svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
			<span class="screen-reader-text"><?php echo esc_html($label); ?></span>
		<?php echo \Kriswebb\Editor\Dock::isVisible() ? '</button>' : '</a>'; ?>
		<?php
    }

    /**
     * Customizer URL that opens the section and returns to the current page.
     */
    public static function url(string $section): string
    {
        global $wp;
        $current = home_url($wp instanceof \WP ? $wp->request : '');

        return add_query_arg(
            [
                'autofocus' => ['section' => $section],
                'url' => rawurlencode($current),
            ],
            admin_url('customize.php'),
        );
    }
}
