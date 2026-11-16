<?php

/**
 * Page cache helper.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Theme;

defined('ABSPATH') || exit;

final class Cache
{
    public static function boot(): void
    {
        // Appearance and menus affect every page.
        add_action('customize_save_after', [self::class, 'purge']);
        add_action('wp_update_nav_menu', [self::class, 'purge']);
        // The news module lists posts on the front page: publishing, editing, trashing and renaming
        // a category must show at once.
        add_action('transition_post_status', [self::class, 'purgeForPost'], 10, 3);
        add_action('deleted_post', [self::class, 'purge']);
        add_action('post_updated', [self::class, 'purgeForRename'], 10, 3);
        add_action('edited_category', [self::class, 'purge']);
        add_action('delete_category', [self::class, 'purge']);
    }

    /**
     * Purges when a news post is, was or becomes published.
     *
     * @param string   $new_status New status.
     * @param string   $old_status Old status.
     * @param \WP_Post $post       The post.
     */
    public static function purgeForPost(string $new_status, string $old_status, \WP_Post $post): void
    {
        if ('post' === $post->post_type && ('publish' === $new_status || 'publish' === $old_status)) {
            self::purge();
        }
    }

    /**
     * Links to a page or news item follow its address, so a changed address or title must reach
     * the pages that link to it.
     *
     * @param int      $post_id Post ID.
     * @param \WP_Post $after   After the update.
     * @param \WP_Post $before  Before the update.
     */
    public static function purgeForRename(int $post_id, \WP_Post $after, \WP_Post $before): void
    {
        if (in_array($after->post_type, ['page', 'post'], true) && ($after->post_name !== $before->post_name || $after->post_parent !== $before->post_parent)) {
            self::purge();
        }
    }

    /**
     * Empties the page cache (Nginx Helper), if it is active.
     */
    public static function purge(): void
    {
        global $nginx_purger;
        if (isset($nginx_purger) && is_object($nginx_purger) && method_exists($nginx_purger, 'purge_all')) {
            $nginx_purger->purge_all();
        }
    }
}
