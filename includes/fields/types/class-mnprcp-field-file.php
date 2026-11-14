<?php
/**
 * File field type.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * File from the media library, stored as an attachment ID.
 */
class MNPRCP_Field_File extends MNPRCP_Field_Type {
	public function name() {
		return 'file';
	}
	public function label() {
		return __( 'File', 'mnpr-client-portal' );
	}
	public function group() {
		return 'media';
	}
	public function settings() {
		return array( 'mime_types' => '' );
	}
	public function rest_type() {
		return 'integer';
	}
	public function sanitize( $value, array $field ) {
		$id = absint( is_scalar( $value ) ? $value : 0 );
		return $id ? (string) $id : '';
	}
	public function validate( $value, array $field ) {
		$post = get_post( (int) $value );
		if ( ! $post || 'attachment' !== $post->post_type || ! MNPRCP_Values::may_use_media( (int) $value ) ) {
			return array( __( 'That file could not be found. Please upload it again.', 'mnpr-client-portal' ) );
		}
		if ( '' !== $field['mime_types'] ) {
			$allowed = array_filter( array_map( 'trim', explode( ',', strtolower( $field['mime_types'] ) ) ) );
			$ext     = strtolower( pathinfo( (string) get_attached_file( $post->ID ), PATHINFO_EXTENSION ) );
			if ( $allowed && ! in_array( $ext, $allowed, true ) ) {
				/* translators: %s: list of allowed file extensions. */
				return array( sprintf( __( 'Upload one of these file types: %s.', 'mnpr-client-portal' ), implode( ', ', $allowed ) ) );
			}
		}
		return array();
	}
}
