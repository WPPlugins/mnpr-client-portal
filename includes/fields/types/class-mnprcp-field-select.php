<?php
/**
 * Select field type.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Dropdown (single or multiple).
 */
class MNPRCP_Field_Select extends MNPRCP_Field_Choice {
	public function name() {
		return 'select';
	}
	public function label() {
		return __( 'Dropdown', 'mnpr-client-portal' );
	}
	public function settings() {
		return array(
			'choices'  => array(),
			'multiple' => false,
		);
	}
	public function stores_array() {
		// Decided per field; see sanitize(). Registry treats "multiple" selects as arrays.
		return false;
	}
	public function rest_type() {
		return null;
	}
	public function sanitize( $value, array $field ) {
		if ( ! empty( $field['multiple'] ) ) {
			$value = is_array( $value ) ? $value : ( '' === $value || null === $value ? array() : array( $value ) );
			return array_values( array_unique( array_map( 'sanitize_text_field', array_filter( $value, 'is_scalar' ) ) ) );
		}
		return is_scalar( $value ) ? sanitize_text_field( (string) $value ) : '';
	}
	public function validate( $value, array $field ) {
		$allowed = $this->allowed( $field );
		foreach ( (array) $value as $v ) {
			if ( ! in_array( (string) $v, $allowed, true ) ) {
				return array( __( 'Choose one of the options.', 'mnpr-client-portal' ) );
			}
		}
		return array();
	}
	public function empty_value() {
		return '';
	}
}
