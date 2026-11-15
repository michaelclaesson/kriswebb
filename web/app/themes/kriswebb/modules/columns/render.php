<?php
/**
 * Columns: two or three columns, each a list of cards (the modules inside it).
 *
 * On wide screens the columns share one grid with a row per card position (CSS subgrid), so
 * cards in the same row are equally tall while the document order stays column by column.
 *
 * @package Kriswebb
 *
 * @var array<string,mixed> $fields Sanitized field values.
 * @var callable            $render Returns safe HTML for a field.
 * @var Kriswebb\Modules\Module $module The module.
 * @var WP_Block|null       $block  The block with its columns.
 */

defined( 'ABSPATH' ) || exit;

if ( ! $block ) {
	return;
}

// Number of cards that are shown in each column.
$shown = array();
foreach ( $block->inner_blocks as $column ) {
	$cards = 0;
	foreach ( $column->inner_blocks as $card ) {
		$card_module = Kriswebb\Modules\Modules::forBlock( $card->name );
		$cards      += $card_module && $card_module->isEnabled( (array) ( $card->parsed_block['attrs'] ?? array() ) ) ? 1 : 0;
	}
	$shown[] = $cards;
}
if ( ! array_sum( $shown ) ) {
	return;
}

$heading     = $render( 'heading' );
$count       = '2' === $fields['count'] ? 2 : 3;
$free        = 'free' === $fields['layout'];
$heading_tag = '' !== $heading ? Kriswebb\Modules\PageHeading::tag() : '';

// Cards sit one level below the module heading (h2 without one; the module heading may be the h1).
Kriswebb\Modules\Context::set( 'card_tag', '' === $heading_tag || 'h1' === $heading_tag ? 'h2' : 'h3' );
$columns = array();
foreach ( $block->inner_blocks as $position => $column ) {
	// An empty column keeps its place in the grid.
	$columns[] = $shown[ $position ] ? $column->render() : '<div class="module-columns__gap" aria-hidden="true"></div>';
}
Kriswebb\Modules\Context::clear( 'card_tag' );

// Escaped by the field types and by the modules inside.
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
?>
<div class="module-columns__inner">
	<?php
	if ( '' !== $heading ) {
		printf( '<%1$s class="module-columns__heading">%2$s</%1$s>', $heading_tag, $heading );
	}
	?>
	<div class="module-columns__grid module-columns__grid--<?php echo (int) $count; ?><?php echo $free ? ' module-columns__grid--free' : ''; ?>" style="--rows:<?php echo (int) max( $shown ); ?>">
		<?php echo implode( '', $columns ); ?>
	</div>
</div>
