<?php
/**
 * Small helpers for the markup of posts.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Theme;

defined( 'ABSPATH' ) || exit;

final class Posts {

	/**
	 * Prints the categories of the current post as text (not as color alone).
	 */
	public static function categories(): void {
		$categories = get_the_category();
		if ( ! $categories ) {
			return;
		}
		?>
		<span class="post-categories"><span class="screen-reader-text"><?php esc_html_e( 'Category:', 'kriswebb' ); ?></span> <?php echo esc_html( implode( ', ', wp_list_pluck( $categories, 'name' ) ) ); ?></span>
		<?php
	}
}
