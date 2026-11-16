<?php

/**
 * The Google Fonts an editor can choose from.
 *
 * A short, curated list instead of the whole catalog: every family here has the Swedish letters,
 * is readable at body size or heavy enough for headings, and has an open license. Nothing outside
 * this list can be downloaded, so the list is also the allowlist for Fonts::install().
 *
 * Category: "sans" and "serif" suit body text and headings, "display" suits headings only.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Theme;

defined('ABSPATH') || exit;

final class FontCatalog
{
    public const FAMILIES = [
        // Sans-serif.
        'Albert Sans' => 'sans',
        'Archivo' => 'sans',
        'Atkinson Hyperlegible Next' => 'sans',
        'Barlow' => 'sans',
        'Be Vietnam Pro' => 'sans',
        'Cabin' => 'sans',
        'DM Sans' => 'sans',
        'Figtree' => 'sans',
        'Fira Sans' => 'sans',
        'Hind' => 'sans',
        'IBM Plex Sans' => 'sans',
        'Inter' => 'sans',
        'Karla' => 'sans',
        'Lato' => 'sans',
        'Lexend' => 'sans',
        'Libre Franklin' => 'sans',
        'Manrope' => 'sans',
        'Montserrat' => 'sans',
        'Mulish' => 'sans',
        'Noto Sans' => 'sans',
        'Nunito' => 'sans',
        'Nunito Sans' => 'sans',
        'Open Sans' => 'sans',
        'Outfit' => 'sans',
        'Overpass' => 'sans',
        'Plus Jakarta Sans' => 'sans',
        'Poppins' => 'sans',
        'Public Sans' => 'sans',
        'Raleway' => 'sans',
        'Red Hat Text' => 'sans',
        'Roboto' => 'sans',
        'Rubik' => 'sans',
        'Source Sans 3' => 'sans',
        'Ubuntu' => 'sans',
        'Work Sans' => 'sans',

        // Serif.
        'Bitter' => 'serif',
        'Crimson Pro' => 'serif',
        'EB Garamond' => 'serif',
        'Fraunces' => 'serif',
        'IBM Plex Serif' => 'serif',
        'Libre Baskerville' => 'serif',
        'Literata' => 'serif',
        'Lora' => 'serif',
        'Merriweather' => 'serif',
        'Newsreader' => 'serif',
        'Noto Serif' => 'serif',
        'Playfair Display' => 'serif',
        'PT Serif' => 'serif',
        'Roboto Serif' => 'serif',
        'Roboto Slab' => 'serif',
        'Source Serif 4' => 'serif',
        'Spectral' => 'serif',
        'Zilla Slab' => 'serif',

        // Display: headings only.
        'Anton' => 'display',
        'Archivo Black' => 'display',
        'Barlow Condensed' => 'display',
        'Bebas Neue' => 'display',
        'DM Serif Display' => 'display',
        'Fjalla One' => 'display',
        'Josefin Sans' => 'display',
        'League Spartan' => 'display',
        'Oswald' => 'display',
        'Roboto Condensed' => 'display',
        'Sora' => 'display',
        'Space Grotesk' => 'display',
        'Syne' => 'display',
    ];

    /**
     * The families that may be used for the given role, by category.
     *
     * @param bool $headings True for headings (all categories), false for body text (no display fonts).
     * @return array<string,string[]> Category to family names.
     */
    public static function grouped(bool $headings): array
    {
        $groups = ['sans' => [], 'serif' => [], 'display' => []];
        foreach (self::FAMILIES as $family => $category) {
            if ($headings || 'display' !== $category) {
                $groups[$category][] = $family;
            }
        }
        return array_filter($groups);
    }
}
