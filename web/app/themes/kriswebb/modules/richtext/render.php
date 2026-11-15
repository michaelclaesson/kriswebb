<?php
/**
 * Rich text: the formatted body text of a page or news item.
 *
 * Headings start at level 2: the title of the page is the h1.
 *
 * @package Kriswebb
 *
 * @var callable $render Returns safe HTML for a field.
 */

defined( 'ABSPATH' ) || exit;

$body = $render( 'body' );
if ( '' === $body ) {
	return;
}

// $body is sanitized by the field type.
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
?>
<div class="module-richtext__inner"><?php echo $body; ?></div>
