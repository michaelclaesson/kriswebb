<?php
/**
 * The dock: a small floating control in the corner for logged-in editors. It replaces the
 * WordPress toolbar on the public site and holds the shortcuts editors need there. On pages
 * built from modules the front-end editor adds its "Edit page" button to it.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Editor;

defined('ABSPATH') || exit;

final class Dock
{
    public static function boot(): void
    {
        // The dock and the account menu in the header cover what the toolbar was used for.
        add_filter('show_admin_bar', '__return_false');
        add_action('wp_enqueue_scripts', [self::class, 'enqueue'], 25);
        add_action('wp_footer', [self::class, 'render'], 5);
        add_action('wp_body_open', [self::class, 'renderDraftNotice'], 20);
    }

    /**
     * Only people who work with the content get the dock.
     */
    public static function isVisible(): bool
    {
        return is_user_logged_in() && current_user_can('edit_posts') && ! VersionsController::framed();
    }

    public static function enqueue(): void
    {
        $style = self::isVisible() ? \Kriswebb\Theme\Assets::url('src/scss/editor.scss') : '';
        if ($style) {
            wp_enqueue_style('kriswebb-editor', $style, [], null); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Hashed file name.
        }
    }

    /**
     * Shortcuts for the current user and page: label and address.
     *
     * @return array<int,array{0:string,1:string}>
     */
    private static function links(): array
    {
        $links = [];

        if (current_user_can('customize')) {
            $here = home_url(add_query_arg([]));
            $links[] = [__('Customize appearance', 'kriswebb'), add_query_arg('url', rawurlencode($here), wp_customize_url())];
        }
        $links[] = [__('Go to the admin', 'kriswebb'), admin_url()];

        return $links;
    }

    /**
     * Things the editor does on the page itself, as buttons: action name and label. The front-end
     * editor listens for them (data-kw-action).
     *
     * @return array<int,array{0:string,1:string}>
     */
    private static function actions(): array
    {
        $actions = [];
        if (Permissions::canCreate('page')) {
            $actions[] = ['create-page', __('Create page', 'kriswebb')];
        }
        if (Permissions::canCreate('post')) {
            $actions[] = ['create-news', __('Write a news post', 'kriswebb')];
        }
        if (NoticeController::allowed()) {
            $actions[] = ['notice', __('Global notice', 'kriswebb')];
        }
        if (SiteController::allowed()) {
            $actions[] = ['site-header', __('Edit header', 'kriswebb')];
            $actions[] = ['site-footer', __('Edit footer', 'kriswebb')];
        }
        if (is_singular(['page', 'post']) && current_user_can('edit_post', (int) get_queried_object_id())) {
            $actions[] = ['versions', __('Earlier versions', 'kriswebb')];
        }
        return $actions;
    }

    /**
     * Whether the page or news item being viewed has settings the user may change.
     */
    private static function hasSettings(): bool
    {
        return is_singular(['page', 'post']) && current_user_can('edit_post', (int) get_queried_object_id());
    }

    /**
     * A strip at the top of the page for an editor viewing a page or news item that is not
     * published. It says so in words, and offers the settings where it can be published.
     */
    public static function renderDraftNotice(): void
    {
        $post = is_singular(['page', 'post']) ? get_queried_object() : null;
        if (! $post instanceof \WP_Post || 'publish' === $post->post_status || ! current_user_can('edit_post', $post->ID) || VersionsController::framed()) {
            return;
        }
        ?>
		<div class="kw-draftbar">
			<p class="kw-draftbar__text"><?php esc_html_e('Draft: not visible to visitors', 'kriswebb'); ?></p>
			<?php if (current_user_can('publish_post', $post->ID)) : ?>
				<button type="button" class="kw-draftbar__button" data-kw-action="settings"><?php esc_html_e('Publish…', 'kriswebb'); ?></button>
			<?php endif; ?>
		</div>
		<?php
    }

    public static function render(): void
    {
        if (! self::isVisible()) {
            return;
        }
        // Without the "Edit page" button next to it the menu button says what it is, in words.
        $solo = null === Editor::editablePost();
        ?>
		<?php // Not role="region": the WordPress components CSS repositions every element with that role.?>
		<aside class="kw-dock<?php echo $solo ? ' kw-dock--solo' : ''; ?>" aria-label="<?php esc_attr_e('Editing tools', 'kriswebb'); ?>">
			<?php // The front-end editor puts its buttons here on pages built from modules.?>
			<div class="kw-dock__editor" id="kriswebb-dock-editor"></div>
			<?php if (self::hasSettings()) : ?>
				<button type="button" class="kw-chip kw-dock__settings" data-kw-action="settings">
					<svg aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" x2="20" y1="7" y2="7"/><line x1="4" x2="20" y1="17" y2="17"/><circle cx="9" cy="7" r="2.25" fill="var(--color-bg)"/><circle cx="15" cy="17" r="2.25" fill="var(--color-bg)"/></svg>
					<span class="kw-dock__settings-label"><?php esc_html_e('Settings', 'kriswebb'); ?></span>
				</button>
			<?php endif; ?>
			<details class="kw-dock__menu">
				<summary class="kw-dock__more">
					<svg aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="20" height="20"><circle cx="5" cy="12" r="2" fill="currentColor"/><circle cx="12" cy="12" r="2" fill="currentColor"/><circle cx="19" cy="12" r="2" fill="currentColor"/></svg>
					<?php if ($solo) : ?>
						<span class="kw-dock__label"><?php esc_html_e('Tools', 'kriswebb'); ?></span>
					<?php else : ?>
						<span class="screen-reader-text"><?php esc_html_e('More tools', 'kriswebb'); ?></span>
					<?php endif; ?>
				</summary>
				<ul class="kw-dock__links">
					<?php foreach (self::actions() as $action) : ?>
						<li><button type="button" class="kw-dock__action" data-kw-action="<?php echo esc_attr($action[0]); ?>"><?php echo esc_html($action[1]); ?></button></li>
					<?php endforeach; ?>
					<?php foreach (self::links() as $link) : ?>
						<li><a href="<?php echo esc_url($link[1]); ?>"><?php echo esc_html($link[0]); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</details>
		</aside>
		<?php
    }
}
