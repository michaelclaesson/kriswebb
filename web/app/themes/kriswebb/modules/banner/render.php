<?php
/**
 * Banner: a notice or a warning with an optional link.
 *
 * The type is never shown by color alone: an icon and a visually hidden label say it too.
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

$level = 'warning' === $fields['level'] ? 'warning' : 'notice';
$link  = $render( 'link', array( 'class' => 'module-banner__link' ) );
$label = 'warning' === $level ? __( 'Warning', 'kriswebb' ) : __( 'Notice', 'kriswebb' );

// $message and $link are escaped by the field types.
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
?>
<div class="module-banner__inner module-banner__inner--<?php echo esc_attr( $level ); ?>">
	<svg class="module-banner__icon" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false">
		<?php if ( 'warning' === $level ) : ?>
			<path d="M12 3 2 21h20L12 3Z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
			<path d="M12 10v5M12 18v.01" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
		<?php else : ?>
			<circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2"/>
			<path d="M12 11v6M12 7.5v.01" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
		<?php endif; ?>
	</svg>
	<p class="module-banner__text">
		<span class="screen-reader-text"><?php echo esc_html( $label ); ?>: </span>
		<span class="module-banner__message"><?php echo $message; ?></span>
		<?php if ( $link ) : ?>
			<?php echo $link; ?>
		<?php endif; ?>
	</p>
</div>
