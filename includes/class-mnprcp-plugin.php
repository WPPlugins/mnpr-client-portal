<?php
/**
 * Plugin bootstrap.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Main plugin class.
 */
final class MNPRCP_Plugin {

	/**
	 * Singleton.
	 *
	 * @var MNPRCP_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Get the instance.
	 *
	 * @return MNPRCP_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Hook everything in.
	 */
	public function boot() {
		MNPRCP_Sections::init();
		MNPRCP_History::init();
		MNPRCP_Preview::init();
		MNPRCP_View_As::init();
		MNPRCP_Portal::init();
		MNPRCP_Frontend::init();
		MNPRCP_Schema::init();
		MNPRCP_Blocks::init();
		MNPRCP_Site_Tools::init();
		MNPRCP_Coming_Soon::init();
		MNPRCP_Abilities::init();
		add_action( 'init', array( __CLASS__, 'maybe_upgrade' ), 1 );

		if ( is_admin() ) {
			require_once MNPRCP_DIR . 'includes/admin/class-mnprcp-admin.php';
			require_once MNPRCP_DIR . 'includes/admin/class-mnprcp-admin-setup.php';
			require_once MNPRCP_DIR . 'includes/admin/class-mnprcp-admin-content.php';
			require_once MNPRCP_DIR . 'includes/admin/class-mnprcp-admin-settings.php';
			require_once MNPRCP_DIR . 'includes/admin/class-mnprcp-admin-tools.php';
			require_once MNPRCP_DIR . 'includes/admin/class-mnprcp-admin-pro.php';
			require_once MNPRCP_DIR . 'includes/admin/class-mnprcp-admin-display.php';
			require_once MNPRCP_DIR . 'includes/admin/class-mnprcp-admin-coming-soon.php';
			MNPRCP_Admin::init();
		}

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			require_once MNPRCP_DIR . 'includes/class-mnprcp-cli.php';
			WP_CLI::add_command( 'mnprcp', 'MNPRCP_CLI' );
		}
	}

	/**
	 * Cache-busting version for a file in /assets/: the plugin version plus a
	 * short fingerprint of the file, so browsers fetch changed files straight away.
	 *
	 * @param string $file File name in /assets/.
	 * @return string
	 */
	public static function asset_version( $file ) {
		static $cache = array();
		if ( ! isset( $cache[ $file ] ) ) {
			$path           = MNPRCP_DIR . 'assets/' . $file;
			$hash           = is_readable( $path ) ? md5_file( $path ) : '';
			$cache[ $file ] = MNPRCP_VERSION . ( $hash ? '.' . substr( $hash, 0, 8 ) : '' );
		}
		return $cache[ $file ];
	}

	/**
	 * On activation: rebuild rewrite rules on the next load.
	 */
	public static function activate() {
		MNPRCP_Roles::install();
		MNPRCP_History::install();
		update_option( 'mnprcp_version', MNPRCP_VERSION, false );
		update_option( 'mnprcp_flush_rewrites', 1, false );
	}

	/**
	 * After an update: add anything new (roles, rewrite rules).
	 */
	public static function maybe_upgrade() {
		if ( get_option( 'mnprcp_version' ) !== MNPRCP_VERSION ) {
			MNPRCP_Roles::install();
			update_option( 'mnprcp_version', MNPRCP_VERSION, false );
			update_option( 'mnprcp_flush_rewrites', 1, false );
		}
	}

	/**
	 * On deactivation: remove this plugin's rewrite rules.
	 */
	public static function deactivate() {
		flush_rewrite_rules( false );
	}
}
