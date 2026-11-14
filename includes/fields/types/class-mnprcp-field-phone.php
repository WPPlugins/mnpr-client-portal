<?php
/**
 * Phone field type.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Phone number.
 */
class MNPRCP_Field_Phone extends MNPRCP_Field_Type {
	public function name() {
		return 'phone';
	}
	public function label() {
		return __( 'Phone', 'mnpr-client-portal' );
	}
	public function sanitize( $value, array $field ) {
		if ( ! is_scalar( $value ) ) {
			return '';
		}
		$value = preg_replace( '/[^0-9+()\s.-]/', '', (string) $value );
		return trim( preg_replace( '/\s+/', ' ', $value ) );
	}
	public function validate( $value, array $field ) {
		$digits = preg_replace( '/\D/', '', $value );
		return strlen( $digits ) >= 6 ? array() : array( __( 'Enter a valid phone number.', 'mnpr-client-portal' ) );
	}
}
