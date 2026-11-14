<?php
/**
 * Date field type.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Date, stored as Y-m-d so it sorts correctly.
 */
class MNPRCP_Field_Date extends MNPRCP_Field_Type {
	public function name() {
		return 'date';
	}
	public function label() {
		return __( 'Date', 'mnpr-client-portal' );
	}
	public function group() {
		return 'datetime';
	}
	protected function storage_format() {
		return 'Y-m-d';
	}
	protected function invalid_message() {
		return __( 'Enter a valid date.', 'mnpr-client-portal' );
	}
	public function sanitize( $value, array $field ) {
		if ( ! is_scalar( $value ) ) {
			return '';
		}
		$value = trim( (string) $value );
		if ( '' === $value ) {
			return '';
		}
		// Browser date inputs send "2026-11-08T19:30" for date-times.
		$value = str_replace( 'T', ' ', $value );
		// Allow seconds on times and date-times, which browsers sometimes send.
		foreach ( array( $this->storage_format(), $this->storage_format() . ':s' ) as $format ) {
			$date = DateTime::createFromFormat( '!' . $format, $value );
			// Only accept exact matches, so "2026-13-45" isn't rolled over into a real date.
			if ( $date && $date->format( $format ) === $value ) {
				return $date->format( $this->storage_format() );
			}
		}
		return $value;
	}
	public function validate( $value, array $field ) {
		$date = DateTime::createFromFormat( '!' . $this->storage_format(), $value );
		return ( $date && $date->format( $this->storage_format() ) === $value ) ? array() : array( $this->invalid_message() );
	}
}
