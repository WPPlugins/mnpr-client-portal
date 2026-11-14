<?php
/**
 * Email field type.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Email address.
 */
class MNPRCP_Field_Email extends MNPRCP_Field_Type {
	public function name() {
		return 'email';
	}
	public function label() {
		return __( 'Email', 'mnpr-client-portal' );
	}
	public function sanitize( $value, array $field ) {
		return is_scalar( $value ) ? trim( sanitize_text_field( (string) $value ) ) : '';
	}
	public function validate( $value, array $field ) {
		return is_email( $value ) ? array() : array( __( 'Enter a valid email address.', 'mnpr-client-portal' ) );
	}
}
