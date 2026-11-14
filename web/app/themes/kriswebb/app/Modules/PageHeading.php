<?php
/**
 * Decides which module heading becomes the h1 of the page, so there is always exactly one.
 *
 * A template without an h1 of its own calls offer() before rendering the content. The first
 * module that prints a heading takes the h1; every other module heading is an h2.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Modules;

defined( 'ABSPATH' ) || exit;

final class PageHeading {

	private static bool $offered = false;

	private static bool $taken = false;

	/**
	 * Lets the next module heading be the h1.
	 */
	public static function offer(): void {
		self::$offered = true;
		self::$taken   = false;
	}

	/**
	 * Whether a module took the h1 since offer(). Also withdraws the offer.
	 */
	public static function wasTaken(): bool {
		$taken         = self::$taken;
		self::$offered = false;
		self::$taken   = false;
		return $taken;
	}

	/**
	 * Heading element for a module heading. Call it only when the heading is actually printed.
	 */
	public static function tag(): string {
		if ( ! self::$offered ) {
			return 'h2';
		}
		self::$offered = false;
		self::$taken   = true;
		return 'h1';
	}

	/**
	 * Runs $callback without letting it take the h1 (used for modules that are turned off).
	 *
	 * @template T
	 * @param callable():T $callback Renders something.
	 * @return T
	 */
	public static function without( callable $callback ): mixed {
		$state         = array( self::$offered, self::$taken );
		self::$offered = false;
		$result        = $callback();
		list( self::$offered, self::$taken ) = $state;
		return $result;
	}
}
