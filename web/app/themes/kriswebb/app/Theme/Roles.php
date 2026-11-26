<?php

/**
 * The site has two roles: administrator and editor. The others that WordPress ships with
 * (author, contributor, subscriber) have no use here, so they are removed, once, and kept out of
 * the role lists. A role that someone still has is left alone, so nobody is locked out.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Theme;

defined('ABSPATH') || exit;

final class Roles
{
    private const KEEP = ['administrator', 'editor'];
    private const DONE = 'kriswebb_roles_trimmed';

    public static function boot(): void
    {
        add_action('init', [self::class, 'trim']);
        add_filter('editable_roles', [self::class, 'onlyKept']);
    }

    /**
     * Removes the other roles, once per site.
     */
    public static function trim(): void
    {
        if (get_option(self::DONE) || ! is_admin()) {
            return;
        }
        $used = count_users()['avail_roles'];
        foreach (array_keys(wp_roles()->roles) as $role) {
            if (! in_array($role, self::KEEP, true) && empty($used[$role])) {
                remove_role($role);
            }
        }
        // New users would otherwise get a role that no longer exists (unless sign-up is open: then a new account must not become an editor).
        if (! get_option('users_can_register') && ! in_array(get_option('default_role'), self::KEEP, true)) {
            update_option('default_role', 'editor');
        }
        update_option(self::DONE, '1');
    }

    /**
     * What can be chosen when adding or editing a user.
     *
     * @param array<string,mixed> $roles Roles.
     * @return array<string,mixed>
     */
    public static function onlyKept(array $roles): array
    {
        return array_intersect_key($roles, array_flip(self::KEEP));
    }
}
