<?php
/**
 * Stores and loads the portal setup: lists (sections), pages, their fields and
 * Business details (stored as site_details).
 *
 * The setup is one validated array saved in a single option. Everything else
 * (post types, forms, storage) is driven from it.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Portal setup storage.
 */
class MNPRCP_Config {

	const OPTION         = 'mnprcp_config';
	const SCHEMA_VERSION = 1;

	/**
	 * Cached, validated setup for this request.
	 *
	 * @var array|null
	 */
	private static $cache = null;

	/**
	 * An empty setup.
	 *
	 * @return array
	 */
	public static function blank() {
		return array(
			'schema'       => self::SCHEMA_VERSION,
			'sections'     => array(),
			'pages'        => array(),
			'site_details' => array(
				'label'        => __( 'Business details', 'mnpr-client-portal' ),
				'preview_page' => 0,
				'fields'       => array(),
			),
		);
	}

	/**
	 * The current setup, validated and normalised.
	 *
	 * @return array
	 */
	public static function get() {
		if ( null === self::$cache ) {
			$stored = get_option( self::OPTION, array() );
			$stored = is_array( $stored ) ? $stored : array();
			$result = MNPRCP_Validator::validate( $stored );

			/**
			 * Filters the portal setup after it has been loaded and validated.
			 *
			 * @param array $config Validated setup.
			 */
			self::$cache = apply_filters( 'mnprcp_config', $result['config'] );
		}
		return self::$cache;
	}

	/**
	 * The saved setup, validated but without add-ons' changes from the
	 * mnprcp_config filter. Used when editing the setup, so sections an add-on
	 * adds on the fly are never saved into it.
	 *
	 * @since 1.2.0
	 *
	 * @return array
	 */
	public static function stored() {
		$stored = get_option( self::OPTION, array() );
		$result = MNPRCP_Validator::validate( is_array( $stored ) ? $stored : array() );
		return $result['config'];
	}

	/**
	 * Find a section by its key in a given setup.
	 *
	 * @since 1.2.0
	 *
	 * @param array  $config Setup.
	 * @param string $key    Section key.
	 * @return array|null
	 */
	public static function section_from( array $config, $key ) {
		foreach ( $config['sections'] as $section ) {
			if ( $section['key'] === $key ) {
				return $section;
			}
		}
		return null;
	}

	/**
	 * Find the section that manages a post type in a given setup.
	 *
	 * @since 1.2.0
	 *
	 * @param array  $config    Setup.
	 * @param string $post_type Post type name.
	 * @return array|null
	 */
	public static function section_for_post_type_from( array $config, $post_type ) {
		foreach ( $config['sections'] as $section ) {
			if ( $section['post_type'] === $post_type ) {
				return $section;
			}
		}
		return null;
	}

	/**
	 * Validate and save a setup.
	 *
	 * @param array $config Raw setup.
	 * @return array{saved:bool,errors:string[],config:array}
	 */
	public static function save( $config ) {
		$result = MNPRCP_Validator::validate( is_array( $config ) ? $config : array() );
		if ( ! empty( $result['errors'] ) ) {
			return array(
				'saved'  => false,
				'errors' => $result['errors'],
				'config' => $result['config'],
			);
		}

		update_option( self::OPTION, $result['config'], false );
		self::$cache = null;

		// Post types may have changed, so rewrite rules need rebuilding.
		update_option( 'mnprcp_flush_rewrites', 1, false );

		/**
		 * Fires after the portal setup has been saved.
		 *
		 * @param array $config Saved setup.
		 */
		do_action( 'mnprcp_config_saved', $result['config'] );

		return array(
			'saved'  => true,
			'errors' => array(),
			'config' => $result['config'],
		);
	}

	/**
	 * Clear the request cache (used after imports and in tests).
	 */
	public static function reset_cache() {
		self::$cache = null;
	}

	/**
	 * Find a section by its key.
	 *
	 * @param string $key Section key.
	 * @return array|null
	 */
	public static function section( $key ) {
		foreach ( self::get()['sections'] as $section ) {
			if ( $section['key'] === $key ) {
				return $section;
			}
		}
		return null;
	}

	/**
	 * Find a page by its key.
	 *
	 * @since 1.4.0
	 *
	 * @param string $key Page key.
	 * @return array|null
	 */
	public static function page( $key ) {
		foreach ( self::get()['pages'] as $page ) {
			if ( $page['key'] === $key ) {
				return $page;
			}
		}
		return null;
	}

	/**
	 * Find the section that manages a post type.
	 *
	 * @param string $post_type Post type name.
	 * @return array|null
	 */
	public static function section_for_post_type( $post_type ) {
		foreach ( self::get()['sections'] as $section ) {
			if ( $section['post_type'] === $post_type ) {
				return $section;
			}
		}
		return null;
	}
}
