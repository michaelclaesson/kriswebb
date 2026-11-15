<?php
/**
 * News: the latest posts with category, summary (the excerpt) and a link to each.
 *
 * @package Kriswebb
 *
 * @var array<string,mixed> $fields Sanitized field values.
 * @var callable            $render Returns safe HTML for a field.
 * @var Kriswebb\Modules\Module $module The module.
 */

defined( 'ABSPATH' ) || exit;

$args = array(
	'post_type'           => 'post',
	'post_status'         => 'publish',
	'posts_per_page'      => max( 1, min( 12, (int) $fields['count'] ) ),
	'ignore_sticky_posts' => true,
	'no_found_rows'       => true,
);
if ( '' !== $fields['category'] ) {
	$args['cat'] = (int) $fields['category'];
}
$query = new WP_Query( $args );

if ( ! $query->have_posts() ) {
	wp_reset_postdata();
	return;
}

$heading     = $render( 'heading' );
$heading_tag = '' !== $heading ? Kriswebb\Modules\PageHeading::tag() : '';
$item_tag    = 'h1' === $heading_tag || '' === $heading_tag ? 'h2' : 'h3';

// The archive link falls back to the news page when only the link text is filled in.
$archive = $fields['archiveLink'];
if ( '' === $archive['url'] && '' !== $archive['label'] ) {
	$posts_page     = (int) get_option( 'page_for_posts' );
	$archive['url'] = $posts_page ? (string) get_permalink( $posts_page ) : '';
}
$archive_html = Kriswebb\Fields\FieldTypes::render( $module->fields['archiveLink'], $archive, array( 'class' => 'button' ) );

// Values are escaped by the field types and by the escaping functions below.
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
?>
<div class="module-news__inner">
	<?php
	if ( '' !== $heading ) {
		printf( '<%1$s class="module-news__heading">%2$s</%1$s>', $heading_tag, $heading );
	}
	?>
	<ul class="module-news__list">
		<?php
		while ( $query->have_posts() ) {
			$query->the_post();
			$categories = 'yes' === $fields['showCategories'] ? get_the_category() : array();
			?>
			<li class="module-news__item">
				<p class="module-news__meta">
					<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
					<?php if ( $categories ) : ?>
						<span class="module-news__categories">
							<span class="screen-reader-text"><?php esc_html_e( 'Category:', 'kriswebb' ); ?></span>
							<?php echo esc_html( implode( ', ', wp_list_pluck( $categories, 'name' ) ) ); ?>
						</span>
					<?php endif; ?>
				</p>
				<?php printf( '<%1$s class="module-news__title"><a href="%2$s">%3$s</a></%1$s>', $item_tag, esc_url( get_permalink() ), esc_html( get_the_title() ) ); ?>
				<?php if ( has_excerpt() ) : ?>
					<p class="module-news__summary"><?php echo esc_html( get_the_excerpt() ); ?></p>
				<?php endif; ?>
			</li>
			<?php
		}
		wp_reset_postdata();
		?>
	</ul>
	<?php if ( $archive_html ) : ?>
		<p class="module-news__actions"><?php echo $archive_html; ?></p>
	<?php endif; ?>
</div>
