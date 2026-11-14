<?php
/**
 * A list of rows. Each row has the sub-fields declared in "fields"; "max" limits the row count.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Fields;

defined( 'ABSPATH' ) || exit;

final class RepeaterField extends FieldType {

	private const DEFAULT_MAX_ROWS = 50;

	public function name(): string {
		return 'repeater';
	}

	public function attributeType(): string {
		return 'array';
	}

	public function emptyValue(): mixed {
		return array();
	}

	public function sanitize( mixed $value, array $field ): mixed {
		$sub_fields = $field['fields'] ?? array();
		$max        = isset( $field['max'] ) ? absint( $field['max'] ) : self::DEFAULT_MAX_ROWS;
		$rows       = array();
		foreach ( is_array( $value ) ? array_values( $value ) : array() as $row ) {
			if ( count( $rows ) >= $max ) {
				break;
			}
			$rows[] = FieldTypes::sanitizeValues( $sub_fields, is_array( $row ) ? $row : array() );
		}
		return $rows;
	}

	/**
	 * A repeater has no markup of its own: the module template loops over the rows.
	 */
	public function render( mixed $value, array $field, array $args ): string {
		return '';
	}

	public function editorValue( mixed $value, array $field ): mixed {
		return array_map( static fn ( array $row ) => FieldTypes::editorValues( $field['fields'] ?? array(), $row ), $value );
	}
}
