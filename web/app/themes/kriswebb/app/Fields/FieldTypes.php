<?php
/**
 * Registry of field types, and the operations on field declarations and values.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Fields;

defined( 'ABSPATH' ) || exit;

final class FieldTypes {

	/**
	 * @var array<string,FieldType>|null
	 */
	private static ?array $types = null;

	/**
	 * All field types by name.
	 *
	 * @return array<string,FieldType>
	 */
	public static function all(): array {
		if ( null === self::$types ) {
			/**
			 * Filters the field types. A type added here is available to all modules.
			 *
			 * @param FieldType[] $types Field types.
			 */
			$types = apply_filters(
				'kriswebb_field_types',
				array( new TextField(), new RichTextField(), new LinkField(), new ImageField(), new RepeaterField() )
			);

			self::$types = array();
			foreach ( $types as $type ) {
				if ( $type instanceof FieldType ) {
					self::$types[ $type->name() ] = $type;
				}
			}
		}
		return self::$types;
	}

	/**
	 * Validates field declarations (from module.json) and fills in what is left out.
	 * Fields with an unknown type are dropped.
	 *
	 * @param mixed $fields Field name to declaration.
	 * @return array<string,array<string,mixed>>
	 */
	public static function normalize( mixed $fields ): array {
		$types  = self::all();
		$result = array();
		foreach ( is_array( $fields ) ? $fields : array() as $name => $field ) {
			$type = is_array( $field ) ? ( $types[ $field['type'] ?? '' ] ?? null ) : null;
			if ( ! $type || ! is_string( $name ) || ! preg_match( '/^[a-z][a-zA-Z0-9]*$/', $name ) ) {
				continue;
			}
			$field['label']   = isset( $field['label'] ) ? (string) $field['label'] : $name;
			$field['help']    = isset( $field['help'] ) ? (string) $field['help'] : '';
			// Sub-fields (repeater rows) follow the same rules.
			if ( isset( $field['fields'] ) ) {
				$field['fields'] = self::normalize( $field['fields'] );
			}
			$field['default'] = $type->sanitize( $field['default'] ?? $type->emptyValue(), $field );
			$result[ $name ]  = $field;
		}
		return $result;
	}

	/**
	 * Sanitizes one value against its field declaration.
	 *
	 * @param array<string,mixed> $field Normalized field declaration.
	 * @param mixed               $value Raw value.
	 */
	public static function sanitize( array $field, mixed $value ): mixed {
		return self::all()[ $field['type'] ]->sanitize( $value, $field );
	}

	/**
	 * Sanitizes a set of values against field declarations.
	 *
	 * Unknown keys are dropped. A missing value gets the default of the field; a value that is
	 * present but empty stays empty (the editor cleared it on purpose).
	 *
	 * @param array<string,array<string,mixed>> $fields Normalized field declarations.
	 * @param array<string,mixed>               $values Raw values.
	 * @return array<string,mixed>
	 */
	public static function sanitizeValues( array $fields, array $values ): array {
		$result = array();
		foreach ( $fields as $name => $field ) {
			$result[ $name ] = array_key_exists( $name, $values ) ? self::sanitize( $field, $values[ $name ] ) : $field['default'];
		}
		return $result;
	}

	/**
	 * Renders one sanitized value as safe HTML.
	 *
	 * @param array<string,mixed> $field Normalized field declaration.
	 * @param mixed               $value Sanitized value.
	 * @param array<string,mixed> $args  Options for the type, for example "class".
	 */
	public static function render( array $field, mixed $value, array $args = array() ): string {
		return self::all()[ $field['type'] ]->render( $value, $field, $args );
	}

	/**
	 * Sanitized values prepared for the front-end editor.
	 *
	 * @param array<string,array<string,mixed>> $fields Normalized field declarations.
	 * @param array<string,mixed>               $values Sanitized values.
	 * @return array<string,mixed>
	 */
	public static function editorValues( array $fields, array $values ): array {
		$result = array();
		foreach ( $fields as $name => $field ) {
			$result[ $name ] = self::all()[ $field['type'] ]->editorValue( $values[ $name ], $field );
		}
		return $result;
	}
}
