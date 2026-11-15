<?php
/**
 * Column: a list of the modules inside it (cards).
 *
 * @package Kriswebb
 *
 * @var callable $children Returns the rendered children.
 */

defined( 'ABSPATH' ) || exit;

// The children are modules that print their own escaped markup.
echo $children(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
