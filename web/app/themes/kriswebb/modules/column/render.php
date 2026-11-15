<?php

/**
 * Column: a list. Each module inside it (a card, an image) is one list item.
 *
 * @package Kriswebb
 *
 * @var WP_Block|null $block The column with its modules.
 */

defined('ABSPATH') || exit;

foreach ($block ? $block->inner_blocks : [] as $inner) {
    $html = $inner->render();
    if ('' !== $html) {
        // The modules inside print their own escaped markup.
        echo '<li class="module-column__item">' . $html . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }
}
