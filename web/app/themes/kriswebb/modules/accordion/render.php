<?php
/**
 * Accordion: panels that open and close. Native <details>, so it works with the keyboard,
 * with screen readers and without JavaScript.
 *
 * @package Kriswebb
 *
 * @var array<string,mixed> $fields Sanitized field values.
 * @var callable            $render Returns safe HTML for a field.
 * @var Kriswebb\Modules\Module $module The module.
 */

defined( 'ABSPATH' ) || exit;

$heading = $render( 'heading' );
$items   = array_filter(
	is_array( $fields['items'] ) ? $fields['items'] : array(),
	static fn ( $item ) => '' !== trim( (string) ( $item['title'] ?? '' ) )
);
if ( ! $items ) {
	return;
}

// In "one at a time" mode all panels share a name, which the browser turns into exclusive open.
$group = 'single' === $fields['behavior'] ? wp_unique_id( 'accordion-' ) : '';

// $heading is escaped by the field type, the panel body is sanitized by it.
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
?>
<div class="module-accordion__inner">
	<?php
	if ( '' !== $heading ) {
		printf( '<%1$s class="module-accordion__heading">%2$s</%1$s>', Kriswebb\Modules\PageHeading::tag(), $heading );
	}
	?>
	<div class="module-accordion__list">
		<?php foreach ( $items as $item ) : ?>
			<details class="module-accordion__item"<?php echo $group ? ' name="' . esc_attr( $group ) . '"' : ''; ?>>
				<summary class="module-accordion__summary">
					<span class="module-accordion__title"><?php echo esc_html( $item['title'] ); ?></span>
					<span class="module-accordion__icon" aria-hidden="true"></span>
				</summary>
				<div class="module-accordion__body"><?php echo wp_kses_post( $item['body'] ?? '' ); ?></div>
			</details>
		<?php endforeach; ?>
	</div>
</div>
