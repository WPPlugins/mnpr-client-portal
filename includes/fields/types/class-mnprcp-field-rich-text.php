<?php
/**
 * Rich Text field type.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Formatted text (bold, links, lists).
 */
class MNPRCP_Field_Rich_Text extends MNPRCP_Field_Type {
	public function name() {
		return 'rich_text';
	}
	public function label() {
		return __( 'Rich text', 'mnpr-client-portal' );
	}
	public function sanitize( $value, array $field ) {
		return is_scalar( $value ) ? MNPRCP_Rich_Text::clean( (string) $value ) : '';
	}
	public function is_empty( $value ) {
		return '' === trim( wp_strip_all_tags( (string) $value ) );
	}
}
