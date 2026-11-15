<?php
/**
 * Card: title, text and an optional link. Sits in a list item that the column around it prints.
 *
 * @package Kriswebb
 *
 * @var array<string,mixed> $fields Sanitized field values.
 * @var callable            $render Returns safe HTML for a field.
 */

defined( 'ABSPATH' ) || exit;

$title = $render( 'title' );
$text  = $render( 'text' );
$link  = $render( 'link', array( 'class' => 'module-card__link' ) );

// A card needs a title or a text.
if ( '' === $title && '' === $text ) {
	return;
}

// The container sets the heading level, so the card sits one level below the module heading.
$tag = Kriswebb\Modules\Context::get( 'card_tag', 'h2' );
$tag = in_array( $tag, array( 'h2', 'h3', 'h4' ), true ) ? $tag : 'h2';

// $title, $text and $link are escaped by the field types.
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
?>
<?php if ( '' !== $title ) : ?>
	<?php printf( '<%1$s class="module-card__title">%2$s</%1$s>', $tag, $title ); ?>
<?php endif; ?>
<?php if ( '' !== $text ) : ?>
	<div class="module-card__text"><?php echo $text; ?></div>
<?php endif; ?>
<?php if ( '' !== $link ) : ?>
	<p class="module-card__more"><?php echo $link; ?></p>
<?php endif; ?>
