<?php

/**
 * What editors may do in the front-end editor, as set by an administrator. Three independent layers:
 *
 *  1. Creating pages and news from the front end: two options on Settings > Editing on the page.
 *     Off by default. They also close "Add New" in the admin, so "no" means no everywhere.
 *  2. Per page: adding, removing and moving modules can each be locked (post meta, set in the
 *     settings of the page). Unlocked by default.
 *  3. Per module: a module can be locked, which freezes it and everything inside it (the
 *     "editorLock" attribute of the block).
 *
 * "Editor" here means everyone who is not an administrator (cannot manage_options). Administrators
 * are never held back. Every rule is enforced on the server; the interface only mirrors it.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Editor;

use WP_Error;

defined('ABSPATH') || exit;

final class Permissions
{
    public const OPTION_PAGES = 'kriswebb_editors_create_pages';
    public const OPTION_NEWS = 'kriswebb_editors_create_news';
    public const GROUP = 'kriswebb_editing';
    public const PAGE = 'kriswebb-editing';

    /** What can be locked on a page, and the post meta that holds it. */
    public const PAGE_LOCKS = [
        'edit' => '_kriswebb_lock_edit',
        'add' => '_kriswebb_lock_add',
        'remove' => '_kriswebb_lock_remove',
        'move' => '_kriswebb_lock_move',
    ];

    public static function boot(): void
    {
        add_action('admin_init', [self::class, 'registerSettings']);
        add_action('admin_menu', [self::class, 'addPage']);
        add_action('admin_menu', [self::class, 'hideAddNew'], 99);
        add_action('load-post-new.php', [self::class, 'guardNewScreen']);
        add_action('wp_dashboard_setup', [self::class, 'hideQuickDraft']);
        add_filter('rest_pre_insert_post', [self::class, 'guardRestInsert'], 10, 2);
        add_filter('rest_pre_insert_page', [self::class, 'guardRestInsert'], 10, 2);
    }

    /** Administrators can do everything. */
    public static function isAdmin(): bool
    {
        return current_user_can('manage_options');
    }

    /**
     * Whether the current user may create a page ("page") or a news item ("post").
     */
    public static function canCreate(string $post_type): bool
    {
        $option = 'page' === $post_type ? self::OPTION_PAGES : self::OPTION_NEWS;
        $capability = 'page' === $post_type ? 'edit_pages' : 'edit_posts';
        return current_user_can($capability) && (self::isAdmin() || (bool) get_option($option, false));
    }

    /**
     * What an administrator has locked on a page, whoever is asking.
     *
     * @return array{edit:bool,add:bool,remove:bool,move:bool}
     */
    public static function pageLocks(int $post_id): array
    {
        $locks = [];
        foreach (self::PAGE_LOCKS as $what => $meta) {
            $locks[$what] = (bool) get_post_meta($post_id, $meta, true);
        }
        return $locks;
    }

    /**
     * What the current user may do with the modules of a page: true unless it is locked for them.
     *
     * @return array{edit:bool,add:bool,remove:bool,move:bool}
     */
    public static function allowed(int $post_id): array
    {
        $locks = self::pageLocks($post_id);
        $admin = self::isAdmin();
        return array_map(static fn(bool $locked) => $admin || ! $locked, $locks);
    }

    /**
     * Saves what is locked on a page. Only the kinds that are named are changed.
     *
     * @param array<string,mixed> $locks For example [ 'add' => true, 'move' => false ].
     */
    public static function savePageLocks(int $post_id, array $locks): void
    {
        foreach (self::PAGE_LOCKS as $what => $meta) {
            if (! array_key_exists($what, $locks)) {
                continue;
            }
            if ($locks[$what]) {
                update_post_meta($post_id, $meta, '1');
            } else {
                delete_post_meta($post_id, $meta);
            }
        }
    }

    /**
     * How a block is locked for editors by its own attribute: "" (not), "structure" (it stays where
     * it is and cannot be removed, copied or hidden, but its content can be changed) or "full"
     * (nothing can be changed). A plain true, from before there were two levels, is "full".
     *
     * @param array<string,mixed> $attrs Block attributes.
     */
    public static function moduleLock(array $attrs): string
    {
        $lock = $attrs['editorLock'] ?? '';
        if ('structure' === $lock) {
            return 'structure';
        }
        return true === $lock || 'full' === $lock ? 'full' : '';
    }

    /** Whether a block is locked completely: its content, and everything inside it, cannot be changed. */
    public static function moduleLocked(array $attrs): bool
    {
        return 'full' === self::moduleLock($attrs);
    }

    /** Whether a block has to stay where it is and stay on the page (either level of lock). */
    public static function moduleFixed(array $attrs): bool
    {
        return '' !== self::moduleLock($attrs);
    }

    /**
     * What a change would do, for the page locks: the kinds of change that can be locked are
     * "edit" (the content of a module), "add", "remove" and "move". A copy is an addition.
     */
    public static function kindOf(string $type): ?string
    {
        return ['update' => 'edit', 'add' => 'add', 'duplicate' => 'add', 'remove' => 'remove', 'move' => 'move', 'transfer' => 'move'][$type] ?? null;
    }

    public static function forbidden(string $message): WP_Error
    {
        return new WP_Error('kriswebb_forbidden', $message, ['status' => 403]);
    }

    // ---- The settings page: Settings > Editing on the page ------------------------------------

    public static function registerSettings(): void
    {
        foreach ([self::OPTION_PAGES, self::OPTION_NEWS] as $option) {
            register_setting(
                self::GROUP,
                $option,
                [
                    'type' => 'boolean',
                    'default' => false,
                    'sanitize_callback' => static fn($value) => ! empty($value) ? '1' : '',
                ],
            );
        }
    }

    public static function addPage(): void
    {
        add_options_page(
            __('Editing on the page', 'kriswebb'),
            __('Editing on the page', 'kriswebb'),
            'manage_options',
            self::PAGE,
            [self::class, 'renderPage'],
        );
    }

    public static function renderPage(): void
    {
        $fields = [
            self::OPTION_PAGES => [
                __('Create pages', 'kriswebb'),
                __('Editors can create new pages from the front end.', 'kriswebb'),
            ],
            self::OPTION_NEWS => [
                __('Create news', 'kriswebb'),
                __('Editors can write news posts from the front end.', 'kriswebb'),
            ],
        ];
        ?>
		<div class="wrap">
			<h1><?php esc_html_e('Editing on the page', 'kriswebb'); ?></h1>
			<p><?php esc_html_e('What editors may do. Administrators can always do everything. Turning a choice off also closes "Add New" in the admin for editors.', 'kriswebb'); ?></p>
			<form method="post" action="options.php">
				<?php settings_fields(self::GROUP); ?>
				<table class="form-table" role="presentation">
					<?php foreach ($fields as $option => $field) : ?>
						<tr>
							<th scope="row"><?php echo esc_html($field[0]); ?></th>
							<td>
								<label for="<?php echo esc_attr($option); ?>">
									<input type="checkbox" id="<?php echo esc_attr($option); ?>" name="<?php echo esc_attr($option); ?>" value="1" <?php checked((bool) get_option($option, false)); ?>>
									<?php echo esc_html($field[1]); ?>
								</label>
							</td>
						</tr>
					<?php endforeach; ?>
				</table>
				<p class="description"><?php esc_html_e('Changing the content of modules, adding, removing and moving them can each be locked for editors per page, from the settings of the page. A single module can be locked from its own toolbar while editing.', 'kriswebb'); ?></p>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
    }

    // ---- Closing the admin ways in ------------------------------------------------------------

    /** Takes "Add New" out of the menu for what editors may not create. */
    public static function hideAddNew(): void
    {
        if (! self::canCreate('post')) {
            remove_submenu_page('edit.php', 'post-new.php');
        }
        if (! self::canCreate('page')) {
            remove_submenu_page('edit.php?post_type=page', 'post-new.php?post_type=page');
        }
    }

    /** The screen itself: reached by address, it is refused as well. */
    public static function guardNewScreen(): void
    {
        $type = isset($_GET['post_type']) ? sanitize_key(wp_unslash($_GET['post_type'])) : 'post'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (in_array($type, ['post', 'page'], true) && ! self::canCreate($type)) {
            wp_die(esc_html__('You are not allowed to create this here.', 'kriswebb'), '', ['response' => 403]);
        }
    }

    /** "Quick Draft" on the dashboard creates posts. */
    public static function hideQuickDraft(): void
    {
        if (! self::canCreate('post')) {
            remove_meta_box('dashboard_quick_press', 'dashboard', 'side');
        }
    }

    /**
     * Creating through the REST API of WordPress. Changing something that exists is not affected.
     *
     * @param \stdClass|WP_Error $prepared Post data.
     * @param \WP_REST_Request   $request  The request.
     * @return \stdClass|WP_Error
     */
    public static function guardRestInsert($prepared, $request)
    {
        if ($prepared instanceof \stdClass && empty($prepared->ID) && ! self::canCreate((string) ($prepared->post_type ?? 'post'))) {
            return self::forbidden(__('You are not allowed to create this here.', 'kriswebb'));
        }
        return $prepared;
    }
}
