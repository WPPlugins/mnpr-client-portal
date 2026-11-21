<?php
/**
 * Exports and imports portal setups as JSON.
 *
 * Setups only: content (posts and values) is never included.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Setup export and import.
 */
class MNPRCP_IO {

	const FORMAT = 'mnpr-client-portal-setup';

	/**
	 * The current setup as an export array.
	 *
	 * @param array|null $config Setup to export (defaults to the saved one).
	 * @return array
	 */
	public static function export( $config = null ) {
		return array(
			'format'      => self::FORMAT,
			'plugin'      => MNPRCP_VERSION,
			'schema'      => MNPRCP_Config::SCHEMA_VERSION,
			'exported_at' => gmdate( 'c' ),
			'site'        => home_url(),
			'config'      => null === $config ? MNPRCP_Config::get() : $config,
		);
	}

	/**
	 * The current setup as pretty-printed JSON.
	 *
	 * @return string
	 */
	public static function export_json() {
		return wp_json_encode( self::export(), JSON_PRETTY_PRINT );
	}

	/**
	 * Read and check a JSON setup without saving it.
	 *
	 * Accepts a full export file or a bare setup.
	 *
	 * @param string $json JSON text.
	 * @return array{ok:bool,errors:string[],config:array}
	 */
	public static function parse( $json ) {
		// Decode and sanitise every key and value before checking the setup.
		$data = MNPRCP_Validator::decode_input( $json );
		if ( ! is_array( $data ) ) {
			return array(
				'ok'     => false,
				'errors' => array( __( 'That file isn\'t valid JSON. Check it was exported from MNPR Client Portal.', 'mnpr-client-portal' ) ),
				'config' => MNPRCP_Config::blank(),
			);
		}

		if ( isset( $data['format'] ) ) {
			if ( self::FORMAT !== $data['format'] || ! isset( $data['config'] ) || ! is_array( $data['config'] ) ) {
				return array(
					'ok'     => false,
					'errors' => array( __( 'That file isn\'t an MNPR Client Portal setup.', 'mnpr-client-portal' ) ),
					'config' => MNPRCP_Config::blank(),
				);
			}
			$data = $data['config'];
		} elseif ( ! isset( $data['sections'] ) && ! isset( $data['pages'] ) && ! isset( $data['site_details'] ) ) {
			return array(
				'ok'     => false,
				'errors' => array( __( 'That file isn\'t an MNPR Client Portal setup.', 'mnpr-client-portal' ) ),
				'config' => MNPRCP_Config::blank(),
			);
		}

		$result = MNPRCP_Validator::validate( $data );
		return array(
			'ok'     => empty( $result['errors'] ),
			'errors' => $result['errors'],
			'config' => $result['config'],
		);
	}

	/**
	 * Import a JSON setup, replacing the current one.
	 *
	 * Existing content and stored values are kept: fields removed by the new
	 * setup simply stop showing, and come back if the field is added again.
	 *
	 * @param string $json JSON text.
	 * @return array{ok:bool,errors:string[],config:array}
	 */
	public static function import( $json ) {
		$parsed = self::parse( $json );
		if ( ! $parsed['ok'] ) {
			return $parsed;
		}
		$saved = MNPRCP_Config::save( $parsed['config'] );
		return array(
			'ok'     => $saved['saved'],
			'errors' => $saved['errors'],
			'config' => $saved['config'],
		);
	}
}
