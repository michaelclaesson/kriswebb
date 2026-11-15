<?php
/**
 * Breadcrumbs shown at the top of every subpage.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Theme;

defined( 'ABSPATH' ) || exit;

final class Breadcrumbs {

	/**
	 * The trail for the current request: label and address (empty for the current page).
	 *
	 * @return array<int,array{0:string,1:string}>
	 */
	public static function trail(): array {
		if ( is_front_page() || is_404() ) {
			return array();
		}

		$trail     = array( array( __( 'Home', 'kriswebb' ), home_url( '/' ) ) );
		$news_page = (int) get_option( 'page_for_posts' );
		$news      = $news_page ? array( get_the_title( $news_page ), (string) get_permalink( $news_page ) ) : null;

		if ( is_home() ) {
			$trail[] = array( single_post_title( '', false ) ?: __( 'News', 'kriswebb' ), '' );
		} elseif ( is_singular( 'post' ) ) {
			if ( $news ) {
				$trail[] = $news;
			}
			// The default category says nothing, so it is left out.
			$default = (int) get_option( 'default_category' );
			foreach ( get_the_category() as $category ) {
				if ( $category->term_id !== $default ) {
					/* translators: %s: category name. */
					$trail[] = array( sprintf( __( 'Category: %s', 'kriswebb' ), $category->name ), get_category_link( $category ) );
					break;
				}
			}
			$trail[] = array( get_the_title(), '' );
		} elseif ( is_category() ) {
			if ( $news ) {
				$trail[] = $news;
			}
			/* translators: %s: category name. */
			$trail[] = array( sprintf( __( 'Category: %s', 'kriswebb' ), single_cat_title( '', false ) ), '' );
		} elseif ( is_page() ) {
			foreach ( array_reverse( get_post_ancestors( get_queried_object_id() ) ) as $ancestor ) {
				$trail[] = array( get_the_title( $ancestor ), (string) get_permalink( $ancestor ) );
			}
			$trail[] = array( get_the_title(), '' );
		} else {
			$trail[] = array( wp_strip_all_tags( get_the_archive_title() ), '' );
		}

		return $trail;
	}

	public static function render(): void {
		$trail = self::trail();
		if ( count( $trail ) < 2 ) {
			return;
		}
		?>
		<nav class="breadcrumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'kriswebb' ); ?>">
			<ol class="breadcrumbs__list container">
				<?php foreach ( $trail as $item ) : ?>
					<li>
						<?php if ( $item[1] ) : ?>
							<a href="<?php echo esc_url( $item[1] ); ?>"><?php echo esc_html( $item[0] ); ?></a>
						<?php else : ?>
							<span aria-current="page"><?php echo esc_html( $item[0] ); ?></span>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ol>
		</nav>
		<?php
	}
}
