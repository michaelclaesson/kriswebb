<?php
/**
 * Turns the HTML of the small rich text editor into block markup.
 *
 * A news item created in the front-end editor must be stored exactly as if it had been written
 * in the block editor, so it opens there without "convert to blocks". Only the HTML that
 * Sanitize::richText allows is handled: paragraphs, lists, bold, italic, links and line breaks.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Editor;

use Kriswebb\Fields\Sanitize;

defined( 'ABSPATH' ) || exit;

final class PostContent {

	/**
	 * Block markup (post_content) for a piece of rich text.
	 *
	 * @param string $html Rich text from the editor (not trusted).
	 */
	public static function fromHtml( string $html ): string {
		$html = trim( wpautop( Sanitize::richText( $html ) ) );
		if ( '' === $html ) {
			return '';
		}

		$dom = new \DOMDocument();
		libxml_use_internal_errors( true );
		$dom->loadHTML( '<?xml encoding="UTF-8"><body>' . $html . '</body>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );
		libxml_clear_errors();

		$blocks = array();
		$body   = $dom->getElementsByTagName( 'body' )->item( 0 );
		foreach ( $body ? iterator_to_array( $body->childNodes ) : array() as $node ) {
			if ( ! $node instanceof \DOMElement ) {
				continue;
			}
			$tag = strtolower( $node->tagName );
			if ( 'p' === $tag ) {
				$inner = self::innerHtml( $node );
				if ( '' !== trim( $inner ) ) {
					$blocks[] = self::block( 'core/paragraph', array(), "\n<p>" . $inner . "</p>\n" );
				}
			} elseif ( 'ul' === $tag || 'ol' === $tag ) {
				$items = array();
				foreach ( $node->childNodes as $li ) {
					if ( $li instanceof \DOMElement && 'li' === strtolower( $li->tagName ) ) {
						$items[] = self::block( 'core/list-item', array(), "\n<li>" . self::innerHtml( $li ) . "</li>\n" );
					}
				}
				if ( $items ) {
					$blocks[] = self::listBlock( 'ol' === $tag, $items );
				}
			}
		}
		// The block editor separates top-level blocks with a blank line.
		return implode( "\n\n", array_map( 'serialize_block', $blocks ) );
	}

	/**
	 * @param array<string,mixed> $attrs Block attributes.
	 * @return array<string,mixed>
	 */
	private static function block( string $name, array $attrs, string $html ): array {
		return array(
			'blockName'    => $name,
			'attrs'        => $attrs,
			'innerBlocks'  => array(),
			'innerHTML'    => $html,
			'innerContent' => array( $html ),
		);
	}

	/**
	 * @param array<int,array<string,mixed>> $items List item blocks.
	 * @return array<string,mixed>
	 */
	private static function listBlock( bool $ordered, array $items ): array {
		$tag = $ordered ? 'ol' : 'ul';
		return array(
			'blockName'    => 'core/list',
			'attrs'        => $ordered ? array( 'ordered' => true ) : array(),
			'innerBlocks'  => $items,
			'innerHTML'    => "\n<" . $tag . ' class="wp-block-list"></' . $tag . ">\n",
			'innerContent' => array_merge( array( "\n<" . $tag . ' class="wp-block-list">' ), array_fill( 0, count( $items ), null ), array( '</' . $tag . ">\n" ) ),
		);
	}

	private static function innerHtml( \DOMElement $element ): string {
		$html = '';
		foreach ( $element->childNodes as $child ) {
			$html .= $element->ownerDocument->saveHTML( $child );
		}
		return $html;
	}
}
