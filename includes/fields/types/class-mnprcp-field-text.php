<?php
/**
 * Text field type.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Single-line text.
 */
class MNPRCP_Field_Text extends MNPRCP_Field_Type {
	public function name() {
		return 'text';
	}
	public function label() {
		return __( 'Text', 'mnpr-client-portal' );
	}
	public function settings() {
		return array(
			'maxlength'   => 0,
			'placeholder' => '',
		);
	}
	public function validate( $value, array $field ) {
		if ( $field['maxlength'] > 0 && mb_strlen( $value ) > $field['maxlength'] ) {
			/* translators: %d: maximum number of characters. */
			return array( sprintf( __( 'Use %d characters or fewer.', 'mnpr-client-portal' ), $field['maxlength'] ) );
		}
		return array();
	}
}
