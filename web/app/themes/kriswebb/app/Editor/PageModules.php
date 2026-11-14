<?php
/**
 * The modules of one page as a list that the front-end editor can read and change.
 *
 * Reads with parse_blocks(), changes attributes or order, and writes with serialize_block().
 * Values are sanitized by Modules::sanitizeOnSave() like every other save.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Editor;

use Kriswebb\Modules\Module;
use Kriswebb\Modules\Modules;
use Kriswebb\Modules\PageHeading;
use WP_Error;
use WP_Post;

defined( 'ABSPATH' ) || exit;

final class PageModules {

	/**
	 * Top-level blocks of the page, without the whitespace between them.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function blocks( WP_Post $post ): array {
		return array_values(
			array_filter(
				parse_blocks( $post->post_content ),
				static fn ( array $block ) => null !== $block['blockName'] || '' !== trim( (string) $block['innerHTML'] )
			)
		);
	}

	/**
	 * Identifies the content a client has read. A save is refused when it no longer matches.
	 */
	public static function version( WP_Post $post ): string {
		return md5( $post->post_content );
	}

	/**
	 * Everything the editor needs: the items in order with their rendered markup, and the catalog.
	 *
	 * @return array<string,mixed>
	 */
	public static function describe( WP_Post $post ): array {
		// Block rendering may read the global post (for example a block that shows the page title).
		$GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		setup_postdata( $post );

		if ( (int) get_option( 'page_on_front' ) === $post->ID ) {
			PageHeading::offer();
		}

		$items = array();
		foreach ( self::blocks( $post ) as $index => $block ) {
			$module = Modules::forBlock( $block['blockName'] );
			$attrs  = (array) ( $block['attrs'] ?? array() );
			if ( ! $module ) {
				$items[] = array(
					'index' => $index,
					'kind'  => 'block',
					'html'  => render_block( $block ),
				);
				continue;
			}
			$enabled = $module->isEnabled( $attrs );
			$items[] = array(
				'index'   => $index,
				'kind'    => 'module',
				'name'    => $module->name,
				'title'   => $module->title,
				'icon'    => $module->icon,
				'enabled' => $enabled,
				'locked'  => $module->locked,
				'values'  => $module->editorValues( $attrs ),
				// Modules that are turned off are rendered too, so the editor shows what turning them on gives.
				'html'    => $enabled ? $module->render( $attrs ) : PageHeading::without( static fn () => $module->render( $attrs ) ),
			);
		}
		PageHeading::wasTaken();
		wp_reset_postdata();

		return array(
			'version' => self::version( $post ),
			'items'   => $items,
			'catalog' => Modules::catalog(),
		);
	}

	/**
	 * Applies one change to the list of blocks.
	 *
	 * @param array<int,array<string,mixed>> $blocks Blocks from blocks().
	 * @param array<string,mixed>            $op     The change: "type" plus its arguments.
	 * @return array<int,array<string,mixed>>|WP_Error
	 */
	public static function apply( array $blocks, array $op ): array|WP_Error {
		$type = (string) ( $op['type'] ?? '' );

		if ( 'add' === $type ) {
			$module   = Modules::all()[ (string) ( $op['module'] ?? '' ) ] ?? null;
			$position = (int) ( $op['position'] ?? count( $blocks ) );
			if ( ! $module || $position < 0 || $position > count( $blocks ) ) {
				return self::invalid();
			}
			if ( ! $module->multiple && self::has( $blocks, $module ) ) {
				return new WP_Error( 'kriswebb_single', __( 'This module can only be added once.', 'kriswebb' ), array( 'status' => 400 ) );
			}
			// No attributes: the module starts with its default content.
			array_splice( $blocks, $position, 0, array( self::block( $module, array() ) ) );
			return $blocks;
		}

		$index = (int) ( $op['index'] ?? -1 );
		if ( ! isset( $blocks[ $index ] ) ) {
			return self::invalid();
		}

		if ( 'move' === $type ) {
			$to = (int) ( $op['to'] ?? -1 );
			if ( ! isset( $blocks[ $to ] ) ) {
				return self::invalid();
			}
			$moved = array_splice( $blocks, $index, 1 );
			array_splice( $blocks, $to, 0, $moved );
			return $blocks;
		}

		// The remaining changes only apply to modules; other blocks are edited in the block editor.
		$module = Modules::forBlock( $blocks[ $index ]['blockName'] );
		if ( ! $module ) {
			return self::invalid();
		}
		$attrs = (array) ( $blocks[ $index ]['attrs'] ?? array() );

		switch ( $type ) {
			case 'update':
				foreach ( array_intersect_key( (array) ( $op['values'] ?? array() ), $module->fields ) as $name => $value ) {
					$attrs[ $name ] = $value;
				}
				$blocks[ $index ]['attrs'] = $module->sanitizeAttributes( $attrs );
				return $blocks;

			case 'toggle':
				if ( $module->locked ) {
					return self::locked();
				}
				$attrs['enabled']          = ! empty( $op['enabled'] );
				$blocks[ $index ]['attrs'] = $attrs;
				return $blocks;

			case 'duplicate':
				if ( ! $module->multiple ) {
					return new WP_Error( 'kriswebb_single', __( 'This module can only be added once.', 'kriswebb' ), array( 'status' => 400 ) );
				}
				array_splice( $blocks, $index + 1, 0, array( self::block( $module, $attrs ) ) );
				return $blocks;

			case 'remove':
				if ( $module->locked ) {
					return self::locked();
				}
				array_splice( $blocks, $index, 1 );
				return $blocks;
		}

		return self::invalid();
	}

	/**
	 * Saves the blocks as the content of the page and empties the page cache, since a module
	 * may be visible on more than one page.
	 *
	 * @param array<int,array<string,mixed>> $blocks Blocks.
	 */
	public static function save( WP_Post $post, array $blocks ): true|WP_Error {
		$result = wp_update_post(
			wp_slash(
				array(
					'ID'           => $post->ID,
					'post_content' => implode( "\n\n", array_map( 'serialize_block', $blocks ) ),
				)
			),
			true
		);
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		\Kriswebb\Theme\Cache::purge();
		return true;
	}

	/**
	 * @param array<string,mixed> $attrs Block attributes.
	 * @return array<string,mixed>
	 */
	private static function block( Module $module, array $attrs ): array {
		return array(
			'blockName'    => $module->blockName(),
			'attrs'        => $attrs,
			'innerBlocks'  => array(),
			'innerHTML'    => '',
			'innerContent' => array(),
		);
	}

	/**
	 * @param array<int,array<string,mixed>> $blocks Blocks.
	 */
	private static function has( array $blocks, Module $module ): bool {
		return in_array( $module->blockName(), array_column( $blocks, 'blockName' ), true );
	}

	private static function invalid(): WP_Error {
		return new WP_Error( 'kriswebb_invalid_change', __( 'The change could not be made.', 'kriswebb' ), array( 'status' => 400 ) );
	}

	private static function locked(): WP_Error {
		return new WP_Error( 'kriswebb_locked', __( 'This module is always shown and cannot be hidden or removed.', 'kriswebb' ), array( 'status' => 400 ) );
	}
}
