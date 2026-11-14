<?php
/**
 * Base class for field types.
 *
 * A field type knows its own settings, how to clean a submitted value, how to
 * check it, and whether it is empty. Rendering inputs comes in the portal phase.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Field type contract.
 */
abstract class MNPRCP_Field_Type {

	/**
	 * Machine name, e.g. "text".
	 *
	 * @return string
	 */
	abstract public function name();

	/**
	 * Human label, e.g. "Text".
	 *
	 * @return string
	 */
	abstract public function label();

	/**
	 * Group shown in the field builder (Basic, Choice, Date and time, Media, Structure).
	 *
	 * @return string
	 */
	public function group() {
		return 'basic';
	}

	/**
	 * Type-specific settings and their defaults.
	 *
	 * @return array
	 */
	public function settings() {
		return array();
	}

	/**
	 * Whether values are stored as arrays (serialised meta) rather than strings.
	 *
	 * @return bool
	 */
	public function stores_array() {
		return false;
	}

	/**
	 * Schema type for the REST API, or null to keep the field out of REST.
	 *
	 * @return string|null
	 */
	public function rest_type() {
		return 'string';
	}

	/**
	 * Clean type-specific settings in a field definition.
	 *
	 * @param array    $field  Field definition (common keys already cleaned).
	 * @param string[] $errors Collected errors, appended to.
	 * @param string   $where  Human description of the field, for messages.
	 * @return array Field with settings cleaned.
	 */
	public function normalize_settings( array $field, array &$errors, $where ) {
		foreach ( $this->settings() as $key => $default ) {
			if ( ! array_key_exists( $key, $field ) ) {
				$field[ $key ] = $default;
				continue;
			}
			if ( is_bool( $default ) ) {
				$field[ $key ] = (bool) $field[ $key ];
			} elseif ( is_int( $default ) ) {
				$field[ $key ] = (int) $field[ $key ];
			} elseif ( is_string( $default ) ) {
				$field[ $key ] = sanitize_text_field( (string) $field[ $key ] );
			}
		}
		return $field;
	}

	/**
	 * Clean a submitted value.
	 *
	 * @param mixed $value Raw value.
	 * @param array $field Field definition.
	 * @return mixed
	 */
	public function sanitize( $value, array $field ) {
		return is_scalar( $value ) ? sanitize_text_field( (string) $value ) : '';
	}

	/**
	 * Check a cleaned, non-empty value.
	 *
	 * @param mixed $value Clean value.
	 * @param array $field Field definition.
	 * @return string[] Error messages (empty when valid).
	 */
	public function validate( $value, array $field ) {
		return array();
	}

	/**
	 * Whether a clean value counts as empty.
	 *
	 * @param mixed $value Clean value.
	 * @return bool
	 */
	public function is_empty( $value ) {
		if ( is_array( $value ) ) {
			return 0 === count( array_filter( $value, array( $this, 'not_blank' ) ) );
		}
		return '' === trim( (string) $value );
	}

	/**
	 * Helper for is_empty().
	 *
	 * @param mixed $v Value.
	 * @return bool
	 */
	public function not_blank( $v ) {
		return is_array( $v ) ? ! empty( $v ) : '' !== trim( (string) $v );
	}

	/**
	 * Value to save when the field is left empty.
	 *
	 * @return mixed
	 */
	public function empty_value() {
		return $this->stores_array() ? array() : '';
	}
}
