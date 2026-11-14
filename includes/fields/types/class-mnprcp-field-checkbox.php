<?php
/**
 * Checkbox field type.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tick boxes (several can be chosen).
 */
class MNPRCP_Field_Checkbox extends MNPRCP_Field_Choice {
	public function name() {
		return 'checkbox';
	}
	public function label() {
		return __( 'Tick boxes', 'mnpr-client-portal' );
	}
	public function stores_array() {
		return true;
	}
	public function rest_type() {
		return null;
	}
	public function sanitize( $value, array $field ) {
		$value = is_array( $value ) ? $value : ( is_scalar( $value ) && '' !== $value ? array( $value ) : array() );
		return array_values( array_unique( array_map( 'sanitize_text_field', array_filter( $value, 'is_scalar' ) ) ) );
	}
	public function validate( $value, array $field ) {
		$allowed = $this->allowed( $field );
		foreach ( $value as $v ) {
			if ( ! in_array( (string) $v, $allowed, true ) ) {
				return array( __( 'Choose from the options given.', 'mnpr-client-portal' ) );
			}
		}
		return array();
	}
}
