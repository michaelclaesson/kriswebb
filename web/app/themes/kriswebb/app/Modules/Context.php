<?php

/**
 * Values a container module hands down to the modules rendered inside it, for example the
 * heading level of cards. Set before rendering the children and cleared afterwards.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Modules;

defined('ABSPATH') || exit;

final class Context
{
    /**
     * @var array<string,mixed>
     */
    private static array $values = [];

    public static function set(string $key, mixed $value): void
    {
        self::$values[$key] = $value;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return self::$values[$key] ?? $default;
    }

    public static function clear(string $key): void
    {
        unset(self::$values[$key]);
    }
}
