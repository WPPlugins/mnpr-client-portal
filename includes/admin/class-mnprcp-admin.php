<?php
/**
 * Admin menu, shared assets and notices.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin bootstrap.
 */
class MNPRCP_Admin {

	const CAP = 'manage_options';

	/**
	 * Page hook suffixes for the plugin's screens.
	 *
	 * @var string[]
	 */
	private static $hooks = array();

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( MNPRCP_FILE ), array( __CLASS__, 'action_links' ) );
		add_action( 'admin_bar_menu', array( __CLASS__, 'admin_bar_link' ), 80 );
		add_action( 'admin_init', array( __CLASS__, 'privacy_policy' ) );
		MNPRCP_Admin_Setup::init();
		MNPRCP_Admin_Settings::init();
		MNPRCP_Admin_Tools::init();
		MNPRCP_Admin_Pro::init();
		MNPRCP_Admin_Coming_Soon::init();
	}

	/**
	 * Suggested wording for the site's privacy policy (Settings → Privacy → Policy Guide).
	 */
	public static function privacy_policy() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$content  = '<p class="privacy-policy-tutorial">' . esc_html__( 'MNPR Client Portal lets people you choose log in to a portal on this site to update its content. It doesn\'t send any data to other services, set tracking cookies or collect anything from ordinary visitors.', 'mnpr-client-portal' ) . '</p>';
		$content .= '<strong class="privacy-policy-tutorial">' . esc_html__( 'Suggested text:', 'mnpr-client-portal' ) . ' </strong>';
		$content .= '<p>' . esc_html__( 'If you have an account for our client portal, we store your name, email address and password (encrypted) so you can log in, and we record which content you add or change. Content and files you add through the portal are stored on this website as part of its content and may be shown publicly where you choose. Logging in sets the standard WordPress cookies that keep you signed in. You can ask us to update or delete your account at any time.', 'mnpr-client-portal' ) . '</p>';

		wp_add_privacy_policy_content( 'MNPR Client Portal', wp_kses_post( $content ) );
	}

	/**
	 * Add the Client Portal menu.
	 */
	public static function menu() {
		$label         = self::menu_label();
		self::$hooks[] = add_menu_page(
			$label,
			$label,
			self::CAP,
			MNPRCP_Admin_Setup::PAGE,
			array( 'MNPRCP_Admin_Setup', 'render' ),
			'dashicons-groups',
			58
		);
		self::$hooks[] = add_submenu_page( MNPRCP_Admin_Setup::PAGE, __( 'Sections and fields', 'mnpr-client-portal' ), __( 'Sections & fields', 'mnpr-client-portal' ), self::CAP, MNPRCP_Admin_Setup::PAGE, array( 'MNPRCP_Admin_Setup', 'render' ) );
		self::$hooks[] = add_submenu_page( MNPRCP_Admin_Setup::PAGE, __( 'Displaying content', 'mnpr-client-portal' ), __( 'Displaying content', 'mnpr-client-portal' ), self::CAP, MNPRCP_Admin_Display::PAGE, array( 'MNPRCP_Admin_Display', 'render' ) );
		self::$hooks[] = add_submenu_page( MNPRCP_Admin_Setup::PAGE, __( 'Appearance', 'mnpr-client-portal' ), __( 'Appearance', 'mnpr-client-portal' ), self::CAP, MNPRCP_Admin_Settings::PAGE_APPEARANCE, array( 'MNPRCP_Admin_Settings', 'render_appearance' ) );
		self::$hooks[] = add_submenu_page( MNPRCP_Admin_Setup::PAGE, __( 'Access', 'mnpr-client-portal' ), __( 'Access', 'mnpr-client-portal' ), self::CAP, MNPRCP_Admin_Settings::PAGE_ACCESS, array( 'MNPRCP_Admin_Settings', 'render_access' ) );
		self::$hooks[] = add_submenu_page( MNPRCP_Admin_Setup::PAGE, __( 'Coming soon', 'mnpr-client-portal' ), __( 'Coming soon', 'mnpr-client-portal' ), self::CAP, MNPRCP_Admin_Coming_Soon::PAGE, array( 'MNPRCP_Admin_Coming_Soon', 'render' ) );
		self::$hooks[] = add_submenu_page( MNPRCP_Admin_Setup::PAGE, __( 'Tools', 'mnpr-client-portal' ), __( 'Tools', 'mnpr-client-portal' ), self::CAP, MNPRCP_Admin_Tools::PAGE, array( 'MNPRCP_Admin_Tools', 'render' ) );

		/**
		 * Add screens to the Client Portal menu. Pass each page hook returned by
		 * add_submenu_page() to MNPRCP_Admin::register_screen() to load the
		 * plugin's admin styles on it.
		 *
		 * @since 1.1.0
		 *
		 * @param string $parent Parent menu slug.
		 */
		do_action( 'mnprcp_admin_menu', MNPRCP_Admin_Setup::PAGE );
	}

	/**
	 * The name of the plugin's admin menu.
	 *
	 * @since 1.1.0
	 *
	 * @return string
	 */
	public static function menu_label() {
		/**
		 * Filters the name of the Client Portal admin menu and admin-bar link.
		 *
		 * @since 1.1.0
		 *
		 * @param string $label Menu name.
		 */
		$label = (string) apply_filters( 'mnprcp_admin_menu_label', __( 'Client Portal', 'mnpr-client-portal' ) );
		return '' !== trim( $label ) ? $label : __( 'Client Portal', 'mnpr-client-portal' );
	}

	/**
	 * Load the plugin's admin styles on an add-on screen.
	 *
	 * @since 1.1.0
	 *
	 * @param string|false $hook Page hook from add_submenu_page().
	 */
	public static function register_screen( $hook ) {
		if ( $hook ) {
			self::$hooks[] = $hook;
		}
	}

	/**
	 * Load styles and scripts on the plugin's screens only.
	 *
	 * @param string $hook Current screen hook.
	 */
	public static function assets( $hook ) {
		if ( ! in_array( $hook, self::$hooks, true ) ) {
			return;
		}
		wp_enqueue_style( 'mnprcp-admin', MNPRCP_URL . 'assets/admin.css', array(), self::version( 'admin.css' ) );

		if ( false !== strpos( $hook, MNPRCP_Admin_Display::PAGE ) ) {
			wp_enqueue_script( 'mnprcp-admin-copy', MNPRCP_URL . 'assets/admin-copy.js', array(), self::version( 'admin-copy.js' ), true );
		}

		if ( false !== strpos( $hook, MNPRCP_Admin_Settings::PAGE_APPEARANCE ) || false !== strpos( $hook, MNPRCP_Admin_Coming_Soon::PAGE ) ) {
			wp_enqueue_style( 'wp-color-picker' );
			wp_enqueue_media();
			wp_enqueue_script( 'mnprcp-admin-appearance', MNPRCP_URL . 'assets/admin-appearance.js', array( 'jquery', 'wp-color-picker' ), self::version( 'admin-appearance.js' ), true );
		}
	}

	/**
	 * Asset version (plugin version plus file time).
	 *
	 * @param string $file File in /assets/.
	 * @return string
	 */
	public static function version( $file ) {
		return MNPRCP_Plugin::asset_version( $file );
	}

	/**
	 * "Set up" and "Open portal" links on the Plugins screen.
	 *
	 * @param string[] $links Links.
	 * @return string[]
	 */
	public static function action_links( $links ) {
		array_unshift(
			$links,
			'<a href="' . esc_url( admin_url( 'admin.php?page=' . MNPRCP_Admin_Setup::PAGE ) ) . '">' . esc_html__( 'Set up', 'mnpr-client-portal' ) . '</a>',
			'<a href="' . esc_url( MNPRCP_Portal::url() ) . '" target="_blank" rel="noopener">' . esc_html__( 'Open portal', 'mnpr-client-portal' ) . '</a>'
		);
		return $links;
	}

	/**
	 * "Client portal" link in the admin bar for administrators.
	 *
	 * @param WP_Admin_Bar $bar Admin bar.
	 */
	public static function admin_bar_link( $bar ) {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$bar->add_node(
			array(
				'id'    => 'mnprcp-portal',
				'title' => esc_html( self::menu_label() ),
				'href'  => MNPRCP_Portal::url(),
			)
		);
	}

	/**
	 * Standard page header with an "Open portal" button.
	 *
	 * @param string $title Page title.
	 */
	public static function header( $title ) {
		?>
		<div class="mnprcp-head">
			<h1><?php echo esc_html( $title ); ?></h1>
			<a class="button" href="<?php echo esc_url( MNPRCP_Portal::url() ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open portal', 'mnpr-client-portal' ); ?> <span class="dashicons dashicons-external" aria-hidden="true"></span></a>
		</div>
		<hr class="wp-header-end">
		<?php
	}

	/**
	 * Store a notice to show after the next redirect.
	 *
	 * @param string   $type    success|error.
	 * @param string   $message Message.
	 * @param string[] $details Optional list of details.
	 */
	public static function flash( $type, $message, array $details = array() ) {
		set_transient(
			'mnprcp_flash_' . get_current_user_id(),
			array(
				'type'    => $type,
				'message' => $message,
				'list'    => $details,
			),
			120
		);
	}

	/**
	 * Show and clear a stored notice.
	 */
	public static function show_flash() {
		$key   = 'mnprcp_flash_' . get_current_user_id();
		$flash = get_transient( $key );
		if ( ! is_array( $flash ) ) {
			return;
		}
		delete_transient( $key );
		?>
		<div class="notice notice-<?php echo 'error' === $flash['type'] ? 'error' : 'success'; ?>">
			<p><strong><?php echo esc_html( $flash['message'] ); ?></strong></p>
			<?php if ( $flash['list'] ) : ?>
				<ul class="mnprcp-error-list">
					<?php foreach ( $flash['list'] as $item ) : ?>
						<li><?php echo esc_html( $item ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
		<?php
	}
}
