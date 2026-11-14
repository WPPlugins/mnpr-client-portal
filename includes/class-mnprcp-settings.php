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
	 * Change some settings, checking each one. Settings that fail a check keep
	 * their current value and are described in the errors.
	 *
	 * @since 1.2.0
	 *
	 * @param array $changes Any of portal_name, login_text, accent, logo, slug (unslashed).
	 * @return array{settings:array,errors:string[]}
	 */
	public static function update( array $changes ) {
		$current = self::all();
		$new     = array();
		$errors  = array();

		if ( array_key_exists( 'portal_name', $changes ) ) {
			$new['portal_name'] = sanitize_text_field( (string) $changes['portal_name'] );
		}
		if ( array_key_exists( 'login_text', $changes ) ) {
			$new['login_text'] = sanitize_text_field( (string) $changes['login_text'] );
		}
		if ( array_key_exists( 'accent', $changes ) ) {
			$accent = sanitize_hex_color( (string) $changes['accent'] );
			if ( $accent ) {
				$new['accent'] = $accent;
			} else {
				$errors[] = __( 'The accent colour wasn\'t a valid colour, so it wasn\'t changed.', 'mnpr-client-portal' );
			}
		}
		if ( array_key_exists( 'logo', $changes ) ) {
			$logo = absint( $changes['logo'] );
			if ( $logo && ! wp_attachment_is_image( $logo ) ) {
				$logo     = 0;
				$errors[] = __( 'The logo must be an image.', 'mnpr-client-portal' );
			}
			$new['logo'] = $logo;
		}
		if ( array_key_exists( 'slug', $changes ) ) {
			$slug = sanitize_title( (string) $changes['slug'] );
			if ( '' === $slug ) {
				$slug = 'portal';
			}
			$taken = get_page_by_path( $slug ) || post_type_exists( $slug ) || in_array( $slug, array( 'wp-admin', 'wp-content', 'wp-includes', 'wp-json', 'feed' ), true );
			if ( $slug !== $current['slug'] && $taken ) {
				/* translators: %s: address slug. */
				$errors[] = sprintf( __( '"%s" is already used on this site, so the portal address wasn\'t changed.', 'mnpr-client-portal' ), $slug );
				$slug     = $current['slug'];
			}
			$new['slug'] = $slug;
		}

		$stored = get_option( self::OPTION, array() );
		update_option( self::OPTION, array_merge( is_array( $stored ) ? $stored : array(), $current, $new ) );
		if ( isset( $new['slug'] ) && $new['slug'] !== $current['slug'] ) {
			update_option( 'mnprcp_flush_rewrites', 1, false );
		}

		return array(
			'settings' => array_intersect_key( self::all(), self::defaults() ),
			'errors'   => $errors,
		);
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
