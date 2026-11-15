<?php

/**
 * Color math: conversion, WCAG contrast and adjustments.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Theme;

defined('ABSPATH') || exit;

final class Colors
{
    public const DEFAULT_PRIMARY = '#334155';
    public const DEFAULT_SECONDARY = '#e2e8f0';
    public const DEFAULT_NOTICE = '#ffd60a';
    public const DEFAULT_WARNING = '#9b1c1c';
    public const DEFAULT_CLEAR = '#166534';
    public const MIN_CONTRAST = 4.5;

    /**
     * Converts #rrggbb (or #rgb) to an array of 0-255 integers.
     *
     * @return int[]
     */
    public static function hexToRgb(string $hex): array
    {
        $hex = ltrim($hex, '#');
        if (3 === strlen($hex)) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }

    /**
     * Converts 0-255 values to #rrggbb.
     *
     * @param array<int,int|float> $rgb Red, green, blue.
     */
    public static function rgbToHex(array $rgb): string
    {
        return sprintf('#%02x%02x%02x', round($rgb[0]), round($rgb[1]), round($rgb[2]));
    }

    /**
     * Relative luminance as defined by WCAG.
     */
    public static function luminance(string $hex): float
    {
        $channels = array_map(
            static function ($value) {
                $value /= 255;
                return $value <= 0.03928 ? $value / 12.92 : pow(($value + 0.055) / 1.055, 2.4);
            },
            self::hexToRgb($hex),
        );
        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }

    /**
     * WCAG contrast ratio between two colors.
     */
    public static function contrast(string $a, string $b): float
    {
        $la = self::luminance($a);
        $lb = self::luminance($b);
        return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
    }

    /**
     * Mixes two colors.
     *
     * @param float $weight Share of $to, 0 to 1.
     */
    public static function mix(string $from, string $to, float $weight): string
    {
        $a = self::hexToRgb($from);
        $b = self::hexToRgb($to);
        return self::rgbToHex(
            [
                $a[0] + ($b[0] - $a[0]) * $weight,
                $a[1] + ($b[1] - $a[1]) * $weight,
                $a[2] + ($b[2] - $a[2]) * $weight,
            ],
        );
    }

    /**
     * White or near-black text, whichever is more readable on $background.
     */
    public static function readableOn(string $background): string
    {
        return self::contrast('#ffffff', $background) >= self::contrast('#111111', $background) ? '#ffffff' : '#111111';
    }

    /**
     * Moves $color away from $other until the pair reaches the minimum contrast.
     */
    public static function ensureContrast(string $color, string $other, float $min = self::MIN_CONTRAST): string
    {
        // Towards black or white, whichever can reach the higher contrast against $other.
        $target = self::contrast('#000000', $other) >= self::contrast('#ffffff', $other) ? '#000000' : '#ffffff';
        for ($i = 0; $i < 60 && self::contrast($color, $other) < $min; $i++) {
            $color = self::mix($color, $target, 0.04);
        }
        return $color;
    }
}
