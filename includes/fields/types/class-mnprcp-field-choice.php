<?php
/**
 * Choice field type.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared handling for fields with a list of choices.
 */
abstract class MNPRCP_Field_Choice extends MNPRCP_Field_Type {
	public function group() {
		return 'choice';
	}
	public function settings() {
		return array( 'choices' => array() );
	}

	/**
	 * Turn any accepted choices format into [ ['value'=>..,'label'=>..], ... ].
	 *
	 * Accepts a list of strings, a list of {value,label}, or a value => label map.
	 *
	 * @param mixed $raw Raw choices.
	 * @return array
	 */
	public static function normalize_choices( $raw ) {
		$out = array();
		if ( ! is_array( $raw ) ) {
			return $out;
		}
		$is_list = array_keys( $raw ) === range( 0, count( $raw ) - 1 );
		foreach ( $raw as $k => $v ) {
			if ( is_array( $v ) ) {
				$value = isset( $v['value'] ) ? $v['value'] : ( isset( $v['label'] ) ? $v['label'] : '' );
				$label = isset( $v['label'] ) ? $v['label'] : $value;
			} elseif ( $is_list ) {
				$value = $v;
				$label = $v;
			} else {
				$value = $k;
				$label = $v;
			}
			$value = sanitize_text_field( (string) $value );
			$label = sanitize_text_field( (string) $label );
			if ( '' === $value ) {
				continue;
			}
			$out[ $value ] = array(
				'value' => $value,
				'label' => '' === $label ? $value : $label,
			);
		}
		return array_values( $out );
	}

	public function normalize_settings( array $field, array &$errors, $where ) {
		$field            = parent::normalize_settings( $field, $errors, $where );
		$field['choices'] = self::normalize_choices( isset( $field['choices'] ) ? $field['choices'] : array() );
		if ( empty( $field['choices'] ) ) {
			/* translators: %s: field description. */
			$errors[] = sprintf( __( '%s needs at least one choice.', 'mnpr-client-portal' ), $where );
		}
		return $field;
	}

	/**
	 * Allowed values.
	 *
	 * @param array $field Field definition.
	 * @return string[]
	 */
	protected function allowed( array $field ) {
		return wp_list_pluck( $field['choices'], 'value' );
	}
}
