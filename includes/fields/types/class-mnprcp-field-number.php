<?php
/**
 * Number field type.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Number.
 */
class MNPRCP_Field_Number extends MNPRCP_Field_Type {
	public function name() {
		return 'number';
	}
	public function label() {
		return __( 'Number', 'mnpr-client-portal' );
	}
	public function settings() {
		return array(
			'min'  => '',
			'max'  => '',
			'step' => '1',
		);
	}
	public function rest_type() {
		return 'number';
	}
	public function normalize_settings( array $field, array &$errors, $where ) {
		foreach ( array( 'min', 'max', 'step' ) as $key ) {
			$raw = isset( $field[ $key ] ) ? $field[ $key ] : $this->settings()[ $key ];
			if ( '' === $raw || null === $raw ) {
				$field[ $key ] = '';
			} elseif ( is_numeric( $raw ) ) {
				$field[ $key ] = (string) ( 0 + $raw );
			} else {
				/* translators: 1: field description, 2: setting name. */
				$errors[]      = sprintf( __( '%1$s: "%2$s" must be a number.', 'mnpr-client-portal' ), $where, $key );
				$field[ $key ] = '';
			}
		}
		if ( '' === $field['step'] || (float) $field['step'] <= 0 ) {
			$field['step'] = '1';
		}
		return $field;
	}
	public function sanitize( $value, array $field ) {
		if ( ! is_scalar( $value ) ) {
			return '';
		}
		$value = trim( str_replace( ',', '', (string) $value ) );
		return is_numeric( $value ) ? (string) ( 0 + $value ) : ( '' === $value ? '' : $value );
	}
	public function validate( $value, array $field ) {
		if ( ! is_numeric( $value ) ) {
			return array( __( 'Enter a number.', 'mnpr-client-portal' ) );
		}
		if ( '' !== $field['min'] && (float) $value < (float) $field['min'] ) {
			/* translators: %s: minimum value. */
			return array( sprintf( __( 'Enter %s or more.', 'mnpr-client-portal' ), $field['min'] ) );
		}
		if ( '' !== $field['max'] && (float) $value > (float) $field['max'] ) {
			/* translators: %s: maximum value. */
			return array( sprintf( __( 'Enter %s or less.', 'mnpr-client-portal' ), $field['max'] ) );
		}
		return array();
	}
}
