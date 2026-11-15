<?php
/**
 * Banner: a notice or a warning with an optional link.
 *
 * The type is never shown by color alone: the visually hidden label says it too, and the icon
 * (when shown) is a second cue.
 *
 * @package Kriswebb
 *
 * @var array<string,mixed> $fields Sanitized field values.
 * @var callable            $render Returns safe HTML for a field.
 * @var Kriswebb\Modules\Module $module The module.
 */

defined( 'ABSPATH' ) || exit;

$message = $render( 'message' );
if ( '' === $message ) {
	return;
}

$level = in_array( $fields['level'], array( 'warning', 'clear' ), true ) ? $fields['level'] : 'notice';
$link  = $render( 'link', array( 'class' => 'module-banner__link' ) );
// The chosen icon, or the default of the type. Always decorative: the label below carries the meaning.
$icon = 'yes' === $fields['showIcon'] ? $render( 'icon', array( 'class' => 'module-banner__icon' ) ) : '';
if ( 'yes' === $fields['showIcon'] && '' === $icon ) {
	$default_icons = array(
		'notice'  => 'info',
		'warning' => 'triangle-alert',
		'clear'   => 'circle-check',
	);
	$icon          = Kriswebb\Theme\Icons::svg( $default_icons[ $level ], 'module-banner__icon' );
}
$labels = array(
	'notice'  => __( 'Notice', 'kriswebb' ),
	'warning' => __( 'Warning', 'kriswebb' ),
	'clear'   => __( 'All clear', 'kriswebb' ),
);
$label  = $labels[ $level ];

// $message, $link and $icon are escaped or fixed markup by the field types.
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
?>
<div class="module-banner__inner module-banner__inner--<?php echo esc_attr( $level ); ?>">
	<?php if ( '' !== $icon ) : ?>
		<?php echo $icon; ?>
	<?php endif; ?>
	<p class="module-banner__text">
		<span class="screen-reader-text"><?php echo esc_html( $label ); ?>: </span>
		<span class="module-banner__message"><?php echo $message; ?></span>
		<?php if ( $link ) : ?>
			<?php echo $link; ?>
		<?php endif; ?>
	</p>
</div>
