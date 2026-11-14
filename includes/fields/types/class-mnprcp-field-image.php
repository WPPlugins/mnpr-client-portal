<?php
/**
 * Image field type.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Image, stored as an attachment ID.
 */
class MNPRCP_Field_Image extends MNPRCP_Field_File {
	public function name() {
		return 'image';
	}
	public function label() {
		return __( 'Image', 'mnpr-client-portal' );
	}
	public function settings() {
		return array(
			'mime_types'     => '',
			'mobile_version' => false,
			'crop_position'  => false,
		);
	}
	public function validate( $value, array $field ) {
		$errors = parent::validate( $value, $field );
		if ( ! $errors && ! wp_attachment_is_image( (int) $value ) ) {
			$errors[] = __( 'Upload an image file.', 'mnpr-client-portal' );
		}
		return $errors;
	}
}
