<?php
/**
 * Behind-the-scenes helpers: page cache clearing and contact email routing.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Cache clearing and email routing.
 */
class MNPRCP_Site_Tools {

	/**
	 * Placeholder email domain: portal-{field}@mnprcp.invalid is replaced
	 * with that Site details email when an email is sent.
	 */
	const MAIL_DOMAIN = 'mnprcp.invalid';

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'mnprcp_portal_saved', array( __CLASS__, 'purge' ) );
		add_action( 'mnprcp_portal_deleted', array( __CLASS__, 'purge' ) );
		add_action( 'mnprcp_saved_site_values', array( __CLASS__, 'purge' ) );
		add_action( 'mnprcp_config_saved', array( __CLASS__, 'purge' ) );
		add_filter( 'wp_mail', array( __CLASS__, 'route_mail' ) );
	}

	/**
	 * Clear page caches after portal changes.
	 *
	 * Entries can appear on any page through lists and Site details, so the
	 * whole cache is cleared. Supports the common caching plugins and hosts.
	 */
	public static function purge() {
		/**
		 * Filters whether the plugin clears page caches after portal changes.
		 *
		 * @param bool $purge Whether to purge.
		 */
		if ( ! apply_filters( 'mnprcp_purge_cache', true ) ) {
			return;
		}

		// WP Rocket.
		if ( function_exists( 'rocket_clean_domain' ) ) {
			rocket_clean_domain();
		}
		// W3 Total Cache.
		if ( function_exists( 'w3tc_flush_all' ) ) {
			w3tc_flush_all();
		}
		// WP Super Cache.
		if ( function_exists( 'wp_cache_clear_cache' ) ) {
			wp_cache_clear_cache();
		}
		// WP Fastest Cache.
		if ( function_exists( 'wpfc_clear_all_cache' ) ) {
			wpfc_clear_all_cache( true );
		}
		// SiteGround Speed Optimizer.
		if ( function_exists( 'sg_cachepress_purge_cache' ) ) {
			sg_cachepress_purge_cache();
		}
		// LiteSpeed Cache, Breeze, Cache Enabler, Nginx Helper, WP Optimize and others listen for these.
		do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Another plugin's cache-clearing hook.
		do_action( 'breeze_clear_all_cache' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Another plugin's cache-clearing hook.
		do_action( 'cache_enabler_clear_complete_cache' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Another plugin's cache-clearing hook.
		do_action( 'rt_nginx_helper_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Another plugin's cache-clearing hook.
		do_action( 'wpo_cache_flush' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Another plugin's cache-clearing hook.

		/**
		 * Fires after the portal has asked caches to clear. Hook in to clear
		 * other caches (e.g. a CDN).
		 */
		do_action( 'mnprcp_after_purge' );
	}

	/**
	 * Replace portal-{field}@mnprcp.invalid with the matching Site details email.
	 *
	 * Lets any form plugin send to the address the client manages in the
	 * portal: set the form's recipient to, for example,
	 * portal-contact_email@mnprcp.invalid.
	 *
	 * @param array $args wp_mail() arguments.
	 * @return array
	 */
	public static function route_mail( $args ) {
		$swap = function ( $text ) {
			return preg_replace_callback(
				'/portal-([a-z][a-z0-9_]*)@' . preg_quote( self::MAIL_DOMAIN, '/' ) . '/i',
				function ( $m ) {
					$email = mnprcp_get_site_detail( strtolower( $m[1] ) );
					return is_string( $email ) && is_email( $email ) ? $email : get_option( 'admin_email' );
				},
				$text
			);
		};

		foreach ( array( 'to', 'headers' ) as $key ) {
			if ( empty( $args[ $key ] ) ) {
				continue;
			}
			if ( is_array( $args[ $key ] ) ) {
				$args[ $key ] = array_map(
					function ( $v ) use ( $swap ) {
						return is_string( $v ) ? $swap( $v ) : $v;
					},
					$args[ $key ]
				);
			} elseif ( is_string( $args[ $key ] ) ) {
				$args[ $key ] = $swap( $args[ $key ] );
			}
		}
		return $args;
	}
}
