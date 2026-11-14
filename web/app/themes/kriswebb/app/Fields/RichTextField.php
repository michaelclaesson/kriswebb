<?php
/**
 * Text with paragraphs, emphasis, lists and links.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Fields;

defined( 'ABSPATH' ) || exit;

final class RichTextField extends FieldType {

	public function name(): string {
		return 'richtext';
	}

	public function attributeType(): string {
		return 'string';
	}

	public function emptyValue(): mixed {
		return '';
	}

	public function sanitize( mixed $value, array $field ): mixed {
		return Sanitize::richText( $value );
	}

	public function render( mixed $value, array $field, array $args ): string {
		return '' === $value ? '' : trim( wpautop( Sanitize::richText( $value ) ) );
	}
}
