<?php
/**
 * Textarea field type.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Multi-line plain text.
 */
class MNPRCP_Field_Textarea extends MNPRCP_Field_Text {
	public function name() {
		return 'textarea';
	}
	public function label() {
		return __( 'Long text', 'mnpr-client-portal' );
	}
	public function settings() {
		return array(
			'maxlength'   => 0,
			'placeholder' => '',
			'rows'        => 4,
		);
	}
	public function sanitize( $value, array $field ) {
		return is_scalar( $value ) ? sanitize_textarea_field( (string) $value ) : '';
	}
}
