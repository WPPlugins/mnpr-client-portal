<?php
/**
 * Radio field type.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Radio buttons.
 */
class MNPRCP_Field_Radio extends MNPRCP_Field_Choice {
	public function name() {
		return 'radio';
	}
	public function label() {
		return __( 'Radio buttons', 'mnpr-client-portal' );
	}
	public function sanitize( $value, array $field ) {
		return is_scalar( $value ) ? sanitize_text_field( (string) $value ) : '';
	}
	public function validate( $value, array $field ) {
		return in_array( (string) $value, $this->allowed( $field ), true )
			? array()
			: array( __( 'Choose one of the options.', 'mnpr-client-portal' ) );
	}
}
