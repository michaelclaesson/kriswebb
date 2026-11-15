<?php

/**
 * Sanitizers shared by the field types.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Fields;

defined('ABSPATH') || exit;

final class Sanitize
{
    public const PROTOCOLS = ['http', 'https', 'mailto', 'tel'];

    /**
     * Plain text on one line.
     *
     * For users without the unfiltered_html capability WordPress runs wp_kses over block
     * attributes before they are saved, which turns "&" into "&amp;". Decoding first keeps the
     * stored value the same whoever saves it.
     *
     * @param mixed $value Raw value.
     */
    public static function text(mixed $value): string
    {
        return is_scalar($value) ? sanitize_text_field(wp_specialchars_decode((string) $value, ENT_QUOTES)) : '';
    }

    /**
     * A web address, e-mail link or phone link. Anything else (javascript:, data:) is removed.
     *
     * @param mixed $value Raw value.
     */
    public static function url(mixed $value): string
    {
        if (! is_scalar($value)) {
            return '';
        }
        return esc_url_raw(trim(wp_specialchars_decode((string) $value, ENT_QUOTES)), self::PROTOCOLS);
    }

    /**
     * Text with the small set of HTML that rich text fields may contain.
     *
     * The basic set is for short texts (an introduction). The full set, for the body text of a
     * page, adds headings from level 2 (level 1 is the title of the page) and quotes.
     *
     * @param mixed $value Raw value.
     * @param bool  $full  Allow headings and quotes.
     */
    public static function richText(mixed $value, bool $full = false): string
    {
        if (! is_string($value)) {
            return '';
        }
        $allowed = [
            'p' => [],
            'br' => [],
            'strong' => [],
            'em' => [],
            'ul' => [],
            'ol' => [],
            'li' => [],
            'a' => ['href' => true],
        ];
        if ($full) {
            $allowed += [
                'h2' => [],
                'h3' => [],
                'h4' => [],
                'blockquote' => [],
            ];
        }
        return trim(wp_kses($value, $allowed, self::PROTOCOLS));
    }
}
