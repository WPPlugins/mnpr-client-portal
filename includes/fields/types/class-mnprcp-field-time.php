<?php
/**
 * Time field type.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Time, stored as H:i.
 */
class MNPRCP_Field_Time extends MNPRCP_Field_Date {
	public function name() {
		return 'time';
	}
	public function label() {
		return __( 'Time', 'mnpr-client-portal' );
	}
	protected function storage_format() {
		return 'H:i';
	}
	protected function invalid_message() {
		return __( 'Enter a valid time.', 'mnpr-client-portal' );
	}
}
