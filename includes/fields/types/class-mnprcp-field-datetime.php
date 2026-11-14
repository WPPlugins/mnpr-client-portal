<?php
/**
 * Datetime field type.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Date and time, stored as Y-m-d H:i.
 */
class MNPRCP_Field_Datetime extends MNPRCP_Field_Date {
	public function name() {
		return 'datetime';
	}
	public function label() {
		return __( 'Date and time', 'mnpr-client-portal' );
	}
	protected function storage_format() {
		return 'Y-m-d H:i';
	}
	protected function invalid_message() {
		return __( 'Enter a valid date and time.', 'mnpr-client-portal' );
	}
}
