<?php
/**
 * Url field type.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Web address.
 */
class MNPRCP_Field_Url extends MNPRCP_Field_Type {
	public function name() {
		return 'url';
	}
	public function label() {
		return __( 'Web address', 'mnpr-client-portal' );
	}
	public function sanitize( $value, array $field ) {
		if ( ! is_scalar( $value ) ) {
			return '';
		}
		$value = trim( (string) $value );
		if ( '' === $value ) {
			return '';
		}
		// Something with spaces in it isn't a web address: keep it as typed, so the
		// person sees their own text with the error rather than a mangled version.
		if ( preg_match( '/\s/', $value ) ) {
			return sanitize_text_field( $value );
		}
		// Accept "example.com" by adding https://.
		if ( ! preg_match( '#^[a-z][a-z0-9+.-]*://#i', $value ) ) {
			$value = 'https://' . $value;
		}
		return esc_url_raw( $value, array( 'http', 'https' ) );
	}
	public function validate( $value, array $field ) {
		$host = wp_parse_url( $value, PHP_URL_HOST );
		if ( ! $host || false === strpos( $host, '.' ) ) {
			return array( __( 'Enter a valid web address.', 'mnpr-client-portal' ) );
		}
		return array();
	}
}
