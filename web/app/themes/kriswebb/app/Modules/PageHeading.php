<?php

/**
 * Decides which module heading becomes the h1 of the page, so there is always exactly one.
 *
 * A template without an h1 of its own calls offer() before rendering the content. The first
 * module that prints a heading takes the h1; every other module heading is an h2.
 *
 * On the front page any module may take it. On other pages only a module that presents the page
 * (TITLE_MODULES, the hero) may: the heading of an accordion or a news list says nothing about
 * the page, so there the page title stays the h1.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Modules;

defined('ABSPATH') || exit;

final class PageHeading
{
    /** Modules whose heading may replace the page title on a page that is not the front page. */
    public const TITLE_MODULES = ['hero'];

    private static bool $offered = false;

    private static bool $taken = false;

    /**
     * Modules the offer is limited to; null means any module.
     *
     * @var string[]|null
     */
    private static ?array $only = null;

    /** Name of the module whose template is running. */
    private static string $current = '';

    /**
     * Lets the next module heading be the h1.
     *
     * @param string[]|null $only Limit the offer to these modules (folder names); null for any module.
     */
    public static function offer(?array $only = null): void
    {
        self::$offered = true;
        self::$taken = false;
        self::$only = $only;
    }

    /**
     * The offer for a page: any module on the front page, otherwise only TITLE_MODULES.
     */
    public static function offerFor(\WP_Post $post): void
    {
        self::offer((int) get_option('page_on_front') === $post->ID ? null : self::TITLE_MODULES);
    }

    /**
     * Runs a module template, so tag() knows which module asks. Called by Module.
     *
     * @template T
     * @param callable():T $callback Runs the template.
     * @return T
     */
    public static function during(string $module, callable $callback): mixed
    {
        $outer = self::$current;
        self::$current = $module;
        try {
            return $callback();
        } finally {
            self::$current = $outer;
        }
    }

    /**
     * Whether a module took the h1 since offer(). Also withdraws the offer.
     */
    public static function wasTaken(): bool
    {
        $taken = self::$taken;
        self::$offered = false;
        self::$taken = false;
        return $taken;
    }

    /**
     * Heading element for a module heading. Call it only when the heading is actually printed.
     */
    public static function tag(): string
    {
        if (! self::$offered || (null !== self::$only && ! in_array(self::$current, self::$only, true))) {
            return 'h2';
        }
        self::$offered = false;
        self::$taken = true;
        return 'h1';
    }

    /**
     * Runs $callback without letting it take the h1 (used for modules that are turned off).
     *
     * @template T
     * @param callable():T $callback Renders something.
     * @return T
     */
    public static function without(callable $callback): mixed
    {
        $state = [self::$offered, self::$taken];
        self::$offered = false;
        $result = $callback();
        list(self::$offered, self::$taken) = $state;
        return $result;
    }
}
