<?php
/**
 * Portal settings: address, name, colour and logo.
 *
 * Edited on the Appearance screen in a later phase; sensible defaults until then.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Portal settings.
 */
class MNPRCP_Settings {

	const OPTION = 'mnprcp_settings';

	/**
	 * Defaults.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'slug'        => 'portal',
			'portal_name' => '',
			'accent'      => '#2563eb',
			'logo'        => 0,
			'login_text'  => '',
		);
	}

	/**
	 * All settings, cleaned.
	 *
	 * @return array
	 */
	public static function all() {
		$stored = get_option( self::OPTION, array() );
		$s      = array_merge( self::defaults(), is_array( $stored ) ? $stored : array() );

		$s['slug'] = sanitize_title( $s['slug'] );
		if ( '' === $s['slug'] ) {
			$s['slug'] = 'portal';
		}
		$s['accent'] = sanitize_hex_color( $s['accent'] ) ? $s['accent'] : '#2563eb';
		$s['logo']   = absint( $s['logo'] );

		/**
		 * Filters the portal settings.
		 *
		 * @param array $settings Settings.
		 */
		return apply_filters( 'mnprcp_settings', $s );
	}

	/**
	 * One setting.
	 *
	 * @param string $key Setting key.
	 * @return mixed
	 */
	public static function get( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	/**
	 * The name shown at the top of the portal.
	 *
	 * @return string
	 */
	public static function portal_name() {
		$name = self::get( 'portal_name' );
		return '' !== $name ? $name : get_bloginfo( 'name' );
	}
}
