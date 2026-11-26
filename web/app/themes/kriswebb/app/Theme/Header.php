<?php
/**
 * The site header: logo, main menu, display settings and account.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Theme;

defined('ABSPATH') || exit;

final class Header
{
    public static function render(): void
    {
        ?>
<header class="site-header<?php echo self::menuVisible() && get_theme_mod('kriswebb_mainmenu_burger', false) ? ' site-header--burger' : ''; ?>">
	<div class="site-header__inner">
		<?php self::brand(); ?>

		<?php if (self::menuVisible()) : ?>
			<button type="button" class="nav-toggle" aria-expanded="false" aria-controls="main-nav" aria-label="<?php esc_attr_e('Menu', 'kriswebb'); ?>" hidden>
				<svg class="nav-toggle__icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
			</button>
			<?php self::mainMenu(); ?>
		<?php endif; ?>

		<div class="header-tools">
			<?php EditLink::render('title_tagline', __('Edit header', 'kriswebb'), 'site-header'); ?>
			<?php self::displaySettings(); ?>
			<?php self::account(); ?>
		</div>
	</div>
</header>
		<?php
    }

    /**
     * The logo from the Customizer, or the site name as text if no logo is set.
     *
     * The link always has an accessible name. If a dark-mode logo is set, both
     * images are output and CSS shows the one matching the current mode.
     */
    public static function brand(): void
    {
        $name = get_bloginfo('name');
        $logo_id = (int) get_theme_mod('custom_logo');
        $dark_id = (int) get_theme_mod('kriswebb_logo_dark');
        $light = $logo_id ? self::logoImage($logo_id, 'site-logo site-logo--light', $name) : '';
        $dark = ($logo_id && $dark_id) ? self::logoImage($dark_id, 'site-logo site-logo--dark', $name) : '';

        if ($light) {
            echo '<a class="site-brand" href="' . esc_url(home_url('/')) . '" rel="home">' . $light . $dark . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markup from WordPress.
            return;
        }

        echo '<a class="site-brand site-brand--text" href="' . esc_url(home_url('/')) . '" rel="home">' . esc_html($name) . '</a>';
    }

    /**
     * A logo <img> with a guaranteed alt text.
     */
    private static function logoImage(int $attachment_id, string $class, string $fallback_alt): string
    {
        $alt = trim((string) get_post_meta($attachment_id, '_wp_attachment_image_alt', true));
        return wp_get_attachment_image(
            $attachment_id,
            'full',
            false,
            [
                'class' => $class,
                'alt' => '' !== $alt ? $alt : $fallback_alt,
            ],
        );
    }

    /**
     * Whether the main menu is shown: a menu is assigned and it has not been switched off.
     */
    public static function menuVisible(): bool
    {
        return has_nav_menu('mainmenu') && (bool) get_theme_mod('kriswebb_show_mainmenu', true);
    }

    /**
     * The main menu, only if a menu is assigned to the "mainmenu" location and it is switched on.
     */
    public static function mainMenu(): void
    {
        if (! self::menuVisible()) {
            return;
        }
        ?>
		<nav class="main-nav" id="main-nav" aria-label="<?php echo esc_attr__('Main menu', 'kriswebb'); ?>">
			<?php
            wp_nav_menu(
                [
                    'theme_location' => 'mainmenu',
                    'container' => false,
                    'menu_class' => 'main-nav__list',
                    'fallback_cb' => false,
                    'depth' => 2,
                ],
            );
        ?>
		</nav>
		<?php
    }

    /**
     * Initials for the avatar: first letters of the first and last name, or the first two letters.
     */
    public static function initials(\WP_User $user): string
    {
        $name = trim($user->display_name ?: $user->user_login);
        $parts = preg_split('/\s+/u', $name);
        if (count($parts) > 1) {
            $initials = mb_substr($parts[0], 0, 1) . mb_substr(end($parts), 0, 1);
        } else {
            $initials = mb_substr($name, 0, 2);
        }
        return mb_strtoupper($initials);
    }

    /**
     * The login button, or an avatar with an account menu (current user and logout).
     *
     * The menu is a native <details> disclosure: it opens on click or Enter/Space,
     * works without JavaScript and is not hover-only (hover does not work for touch or keyboard users).
     */
    public static function account(): void
    {
        if (! is_user_logged_in()) {
            ?>
			<a class="button button--small" href="<?php echo esc_url(wp_login_url(home_url('/'))); ?>"><?php esc_html_e('Log in', 'kriswebb'); ?></a>
			<?php
            return;
        }

        $user = wp_get_current_user();
        ?>
		<details class="header-tool account">
			<summary class="header-tool__button">
				<span class="avatar" aria-hidden="true"><?php echo esc_html(self::initials($user)); ?></span>
				<span class="screen-reader-text">
					<?php
                    /* translators: %s: the user's display name */
                    echo esc_html(sprintf(__('Account menu for %s', 'kriswebb'), $user->display_name));
        ?>
				</span>
			</summary>
			<div class="popover">
				<p class="popover__title">
					<?php
        printf(
            /* translators: %s: the user's display name */
            esc_html__('Logged in as %s', 'kriswebb'),
            '<strong>' . esc_html($user->display_name) . '</strong>',
        );
        ?>
				</p>
				<a class="button button--secondary button--small" href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>"><?php esc_html_e('Log out', 'kriswebb'); ?></a>
			</div>
		</details>
		<?php
    }

    /**
     * The display settings (color scheme and contrast) as a round icon button with a popover.
     *
     * Hidden until JavaScript enables it; system preferences (dark mode, high
     * contrast) work without JavaScript. Choices are saved in localStorage.
     */
    public static function displaySettings(): void
    {
        ?>
		<details class="header-tool display-settings" data-display-settings hidden>
			<summary class="header-tool__button header-tool__button--icon">
				<svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 14.5A8 8 0 0 1 9.5 4 8 8 0 1 0 20 14.5z"/></svg>
				<span class="screen-reader-text"><?php esc_html_e('Display settings', 'kriswebb'); ?></span>
			</summary>
			<div class="popover">
				<fieldset class="pref-group">
					<legend><?php esc_html_e('Theme', 'kriswebb'); ?></legend>
					<?php
                    self::radio('kriswebb-theme', '', __('System', 'kriswebb'), true);
        self::radio('kriswebb-theme', 'light', __('Light', 'kriswebb'));
        self::radio('kriswebb-theme', 'dark', __('Dark', 'kriswebb'));
        ?>
				</fieldset>
				<fieldset class="pref-group">
					<legend><?php esc_html_e('Contrast', 'kriswebb'); ?></legend>
					<?php
        self::radio('kriswebb-contrast', '', __('System', 'kriswebb'), true);
        self::radio('kriswebb-contrast', 'standard', __('Standard', 'kriswebb'));
        self::radio('kriswebb-contrast', 'more', __('High', 'kriswebb'));
        ?>
				</fieldset>
			</div>
		</details>
		<?php
    }

    /**
     * One radio option. An empty value means "follow the system".
     */
    private static function radio(string $name, string $value, string $label, bool $checked = false): void
    {
        ?>
		<label class="pref-option">
			<input type="radio" name="<?php echo esc_attr($name); ?>" value="<?php echo esc_attr($value); ?>" <?php checked($checked); ?>>
			<span><?php echo esc_html($label); ?></span>
		</label>
		<?php
    }
}
