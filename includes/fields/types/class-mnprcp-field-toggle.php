<?php
/**
 * Toggle field type.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * On/off switch. Stored as "1" or "0".
 */
class MNPRCP_Field_Toggle extends MNPRCP_Field_Type {
	public function name() {
		return 'toggle';
	}
	public function label() {
		return __( 'On/off switch', 'mnpr-client-portal' );
	}
	public function group() {
		return 'choice';
	}
	public function settings() {
		return array(
			'on_label'  => '',
			'off_label' => '',
		);
	}
	public function sanitize( $value, array $field ) {
		return ( ! empty( $value ) && 'false' !== $value && '0' !== $value ) ? '1' : '0';
	}
	public function is_empty( $value ) {
		// A switch always has a value; "required" means it must be switched on.
		return '1' !== $value;
	}
	public function empty_value() {
		return '0';
	}
}
