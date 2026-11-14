<?php
/**
 * Video field type.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * YouTube or Vimeo link.
 */
class MNPRCP_Field_Video extends MNPRCP_Field_Url {
	public function name() {
		return 'video';
	}
	public function label() {
		return __( 'Video link', 'mnpr-client-portal' );
	}
	public function group() {
		return 'media';
	}
	public function validate( $value, array $field ) {
		$host = strtolower( (string) wp_parse_url( $value, PHP_URL_HOST ) );
		$host = preg_replace( '/^(www|m)\./', '', $host );
		if ( ! in_array( $host, array( 'youtube.com', 'youtu.be', 'vimeo.com', 'player.vimeo.com' ), true ) ) {
			return array( __( 'Enter a YouTube or Vimeo link.', 'mnpr-client-portal' ) );
		}
		return array();
	}
}
