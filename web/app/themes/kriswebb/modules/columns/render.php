<?php
/**
 * Columns: two or three columns with cards.
 *
 * Each column is a list of cards. On wide screens the columns share one grid with a row per
 * card position (CSS subgrid), so cards in the same row are equally tall while the document
 * order stays column by column.
 *
 * @package Kriswebb
 *
 * @var array<string,mixed> $fields Sanitized field values.
 * @var callable            $render Returns safe HTML for a field.
 * @var Kriswebb\Modules\Module $module The module.
 */

defined( 'ABSPATH' ) || exit;

$count   = '2' === $fields['count'] ? 2 : 3;
$columns = array();
foreach ( array_slice( $fields['columns'], 0, $count ) as $column ) {
	// A card needs a title or a text.
	$cards = array_values(
		array_filter(
			$column['cards'],
			static fn ( array $card ): bool => '' !== $card['title'] || '' !== $card['text']
		)
	);
	if ( $cards ) {
		$columns[] = $cards;
	}
}

if ( ! $columns ) {
	return;
}

$heading = $render( 'heading' );
$rows    = max( array_map( 'count', $columns ) );

// The module heading may become the h1 of the page, so cards sit one level below it.
$heading_tag = '' !== $heading ? Kriswebb\Modules\PageHeading::tag() : '';
$card_tag    = 'h1' === $heading_tag ? 'h2' : ( '' === $heading_tag ? 'h2' : 'h3' );

$link_field = $module->fields['columns']['fields']['cards']['fields']['link'];
$text_field = $module->fields['columns']['fields']['cards']['fields']['text'];

// Values are escaped by the field types.
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
?>
<div class="module-columns__inner">
	<?php
	if ( '' !== $heading ) {
		printf( '<%1$s class="module-columns__heading">%2$s</%1$s>', $heading_tag, $heading );
	}
	?>
	<div class="module-columns__grid module-columns__grid--<?php echo (int) $count; ?>" style="--rows:<?php echo (int) $rows; ?>">
		<?php foreach ( $columns as $cards ) : ?>
			<ul class="module-columns__column">
				<?php foreach ( $cards as $card ) : ?>
					<li class="module-columns__card">
						<?php if ( '' !== $card['title'] ) : ?>
							<?php printf( '<%1$s class="module-columns__title">%2$s</%1$s>', $card_tag, esc_html( $card['title'] ) ); ?>
						<?php endif; ?>
						<?php if ( '' !== $card['text'] ) : ?>
							<div class="module-columns__text"><?php echo Kriswebb\Fields\FieldTypes::render( $text_field, $card['text'] ); ?></div>
						<?php endif; ?>
						<?php $link = Kriswebb\Fields\FieldTypes::render( $link_field, $card['link'], array( 'class' => 'module-columns__link' ) ); ?>
						<?php if ( $link ) : ?>
							<p class="module-columns__more"><?php echo $link; ?></p>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endforeach; ?>
	</div>
</div>
