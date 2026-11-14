<?php
/**
 * WP-CLI commands.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Manage the MNPR Client Portal setup.
 */
class MNPRCP_CLI {

	/**
	 * List the sections in the current setup.
	 *
	 * ## EXAMPLES
	 *
	 *     wp mnprcp sections
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Named arguments.
	 */
	public function sections( $args, $assoc_args ) {
		$rows = array();
		foreach ( MNPRCP_Config::get()['sections'] as $s ) {
			$rows[] = array(
				'key'       => $s['key'],
				'label'     => $s['label'],
				'post_type' => $s['post_type'],
				'source'    => $s['source'],
				'enabled'   => $s['enabled'] ? 'yes' : 'no',
				'fields'    => implode( ', ', wp_list_pluck( $s['fields'], 'name' ) ),
			);
		}
		WP_CLI\Utils\format_items( 'table', $rows, array( 'key', 'label', 'post_type', 'source', 'enabled', 'fields' ) );
	}

	/**
	 * Print the current setup as JSON.
	 *
	 * ## EXAMPLES
	 *
	 *     wp mnprcp export > setup.json
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Named arguments.
	 */
	public function export( $args, $assoc_args ) {
		WP_CLI::line( MNPRCP_IO::export_json() );
	}

	/**
	 * Import a setup from a JSON file, replacing the current one.
	 *
	 * ## OPTIONS
	 *
	 * <file>
	 * : Path to the JSON file.
	 *
	 * [--dry-run]
	 * : Check the file without saving.
	 *
	 * ## EXAMPLES
	 *
	 *     wp mnprcp import setup.json --dry-run
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Named arguments.
	 */
	public function import( $args, $assoc_args ) {
		$file = $args[0];
		if ( ! is_readable( $file ) ) {
			WP_CLI::error( "Can't read {$file}." );
		}
		$json   = (string) file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$result = ! empty( $assoc_args['dry-run'] ) ? MNPRCP_IO::parse( $json ) : MNPRCP_IO::import( $json );
		if ( ! $result['ok'] ) {
			foreach ( $result['errors'] as $error ) {
				WP_CLI::warning( $error );
			}
			WP_CLI::error( 'Nothing was imported.' );
		}
		WP_CLI::success( ! empty( $assoc_args['dry-run'] ) ? 'Setup is valid.' : 'Setup imported.' );
	}
}
