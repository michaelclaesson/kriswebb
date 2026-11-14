<?php
/**
 * Hero: heading, introduction, button and an optional image.
 *
 * @package Kriswebb
 *
 * @var array<string,mixed> $fields Sanitized field values.
 * @var callable            $render Returns safe HTML for a field.
 * @var Kriswebb\Modules\Module $module The module.
 */

defined( 'ABSPATH' ) || exit;

$heading = $render( 'heading' );
$lead    = $render( 'lead' );
$button  = $render( 'button', array( 'class' => 'button' ) );
$image   = $render(
	'image',
	array(
		'class' => 'module-hero__image',
		'sizes' => '(min-width: 56em) 36rem, 100vw',
	)
);

if ( '' === $heading . $lead . $button . $image ) {
	return;
}

// $heading, $lead, $button and $image are escaped by the field types.
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
?>
<div class="module-hero__inner<?php echo $image ? ' module-hero__inner--media' : ''; ?>">
	<div class="module-hero__text">
		<?php if ( $heading ) : ?>
			<?php printf( '<%1$s class="module-hero__heading">%2$s</%1$s>', Kriswebb\Modules\PageHeading::tag(), $heading ); ?>
		<?php endif; ?>
		<?php if ( $lead ) : ?>
			<div class="module-hero__lead"><?php echo $lead; ?></div>
		<?php endif; ?>
		<?php if ( $button ) : ?>
			<p class="module-hero__actions"><?php echo $button; ?></p>
		<?php endif; ?>
	</div>
	<?php if ( $image ) : ?>
		<div class="module-hero__media"><?php echo $image; ?></div>
	<?php endif; ?>
</div>
