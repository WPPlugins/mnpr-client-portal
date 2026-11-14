<?php
/**
 * Repeater field type.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rows of sub-fields, e.g. a tracklist or price list.
 */
class MNPRCP_Field_Repeater extends MNPRCP_Field_Group {
	public function name() {
		return 'repeater';
	}
	public function label() {
		return __( 'Repeater', 'mnpr-client-portal' );
	}
	public function settings() {
		return array(
			'min'          => 0,
			'max'          => 0,
			'button_label' => '',
		);
	}
	public function sanitize( $value, array $field ) {
		$rows = array();
		foreach ( is_array( $value ) ? $value : array() as $row ) {
			$clean = parent::sanitize( $row, $field );
			if ( ! parent::is_empty( $clean ) ) {
				$rows[] = $clean;
			}
		}
		return $rows;
	}
	public function validate( $value, array $field ) {
		$errors = array();
		foreach ( $value as $i => $row ) {
			foreach ( parent::validate( $row, $field ) as $msg ) {
				/* translators: 1: row number, 2: error message. */
				$errors[] = sprintf( __( 'Row %1$d, %2$s', 'mnpr-client-portal' ), $i + 1, $msg );
			}
		}
		if ( $field['min'] > 0 && count( $value ) < $field['min'] ) {
			/* translators: %d: minimum number of rows. */
			$errors[] = sprintf( __( 'Add at least %d rows.', 'mnpr-client-portal' ), $field['min'] );
		}
		if ( $field['max'] > 0 && count( $value ) > $field['max'] ) {
			/* translators: %d: maximum number of rows. */
			$errors[] = sprintf( __( 'Add no more than %d rows.', 'mnpr-client-portal' ), $field['max'] );
		}
		return $errors;
	}
	public function is_empty( $value ) {
		return ! is_array( $value ) || 0 === count( $value );
	}
}
