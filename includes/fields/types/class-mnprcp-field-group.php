<?php
/**
 * Group field type.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A set of sub-fields saved together.
 */
class MNPRCP_Field_Group extends MNPRCP_Field_Type {
	public function name() {
		return 'group';
	}
	public function label() {
		return __( 'Group', 'mnpr-client-portal' );
	}
	public function group() {
		return 'structure';
	}
	public function stores_array() {
		return true;
	}
	public function rest_type() {
		return null;
	}
	public function sanitize( $value, array $field ) {
		$value = is_array( $value ) ? $value : array();
		$out   = array();
		foreach ( $field['sub_fields'] as $sub ) {
			$type                = MNPRCP_Field_Types::get( $sub['type'] );
			$raw                 = isset( $value[ $sub['name'] ] ) ? $value[ $sub['name'] ] : null;
			$out[ $sub['name'] ] = $type->sanitize( $raw, $sub );
		}
		return $out;
	}
	public function validate( $value, array $field ) {
		$errors = array();
		foreach ( $field['sub_fields'] as $sub ) {
			foreach ( MNPRCP_Values::check( $sub, isset( $value[ $sub['name'] ] ) ? $value[ $sub['name'] ] : '' ) as $msg ) {
				$errors[] = $sub['label'] . ': ' . $msg;
			}
		}
		return $errors;
	}
	public function is_empty( $value ) {
		if ( ! is_array( $value ) ) {
			return true;
		}
		foreach ( $value as $v ) {
			if ( is_array( $v ) ? ! empty( $v ) : ( '' !== trim( (string) $v ) && '0' !== (string) $v ) ) {
				return false;
			}
		}
		return true;
	}
}
