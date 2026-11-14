<?php
/**
 * Gallery field type.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Several images, stored as a list of attachment IDs in order.
 */
class MNPRCP_Field_Gallery extends MNPRCP_Field_Type {
	public function name() {
		return 'gallery';
	}
	public function label() {
		return __( 'Gallery', 'mnpr-client-portal' );
	}
	public function group() {
		return 'media';
	}
	public function settings() {
		return array(
			'min' => 0,
			'max' => 0,
		);
	}
	public function stores_array() {
		return true;
	}
	public function rest_type() {
		return null;
	}
	public function sanitize( $value, array $field ) {
		if ( is_string( $value ) ) {
			$value = explode( ',', $value );
		}
		$ids = array_map( 'absint', is_array( $value ) ? array_filter( $value, 'is_scalar' ) : array() );
		return array_values( array_unique( array_filter( $ids ) ) );
	}
	public function validate( $value, array $field ) {
		foreach ( $value as $id ) {
			if ( ! wp_attachment_is_image( $id ) || ! MNPRCP_Values::may_use_media( $id ) ) {
				return array( __( 'One of the gallery images could not be found. Please upload it again.', 'mnpr-client-portal' ) );
			}
		}
		if ( $field['min'] > 0 && count( $value ) < $field['min'] ) {
			/* translators: %d: minimum number of images. */
			return array( sprintf( __( 'Add at least %d images.', 'mnpr-client-portal' ), $field['min'] ) );
		}
		if ( $field['max'] > 0 && count( $value ) > $field['max'] ) {
			/* translators: %d: maximum number of images. */
			return array( sprintf( __( 'Add no more than %d images.', 'mnpr-client-portal' ), $field['max'] ) );
		}
		return array();
	}
}
