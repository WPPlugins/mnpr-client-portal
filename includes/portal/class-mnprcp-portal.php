<?php
/**
 * The portal: its address, who gets in, and which screen to show.
 *
 * Portal pages are not WordPress pages. The plugin adds its own rewrite rule,
 * catches the request early on template_redirect and outputs a complete page
 * with its own templates, so themes and page builders never touch it.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Portal router.
 */
class MNPRCP_Portal {

	/**
	 * Pages that don't need a logged-in user.
	 *
	 * @var string[]
	 */
	const PUBLIC_ROUTES = array( 'login', 'lost-password', 'reset-password' );

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'add_rewrite_rule' ) );
		add_filter( 'query_vars', array( __CLASS__, 'query_vars' ) );
		add_action( 'template_redirect', array( __CLASS__, 'dispatch' ), 0 );
		add_action( 'admin_init', array( __CLASS__, 'keep_out_of_admin' ), 1 );
		// Admin pages a portal user can't open fail before admin_init runs; catch those too.
		add_action( 'admin_page_access_denied', array( __CLASS__, 'keep_out_of_admin' ), 1 );
		add_filter( 'show_admin_bar', array( __CLASS__, 'admin_bar' ) );
		add_filter( 'login_redirect', array( __CLASS__, 'login_redirect' ), 10, 3 );
		MNPRCP_Portal_Auth::init();
	}

	/**
	 * The portal's base slug, e.g. "portal".
	 *
	 * @return string
	 */
	public static function slug() {
		return MNPRCP_Settings::get( 'slug' );
	}

	/**
	 * A portal URL.
	 *
	 * @param string $path Path within the portal, e.g. "events/new".
	 * @param array  $args Query arguments.
	 * @return string
	 */
	public static function url( $path = '', array $args = array() ) {
		$path = trim( (string) $path, '/' );
		$url  = home_url( '/' . self::slug() . '/' . ( '' !== $path ? $path . '/' : '' ) );
		return $args ? add_query_arg( $args, $url ) : $url;
	}

	/**
	 * Register /portal/ and everything under it.
	 */
	public static function add_rewrite_rule() {
		$slug = preg_quote( self::slug(), '#' );
		add_rewrite_rule( '^' . $slug . '/?$', 'index.php?mnprcp_portal=1&mnprcp_path=', 'top' );
		add_rewrite_rule( '^' . $slug . '/(.+?)/?$', 'index.php?mnprcp_portal=1&mnprcp_path=$matches[1]', 'top' );
	}

	/**
	 * Allow the portal's query variables.
	 *
	 * @param string[] $vars Query vars.
	 * @return string[]
	 */
	public static function query_vars( $vars ) {
		$vars[] = 'mnprcp_portal';
		$vars[] = 'mnprcp_path';
		return $vars;
	}

	/**
	 * Whether this request is for the portal.
	 *
	 * @return bool
	 */
	public static function is_portal_request() {
		return (bool) get_query_var( 'mnprcp_portal' );
	}

	/**
	 * Work out the screen and show it.
	 */
	public static function dispatch() {
		if ( ! self::is_portal_request() ) {
			return;
		}

		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow', true );
		header( 'X-Frame-Options: SAMEORIGIN', true );

		$path  = trim( (string) get_query_var( 'mnprcp_path' ), '/' );
		$parts = '' === $path ? array() : explode( '/', $path );
		$first = isset( $parts[0] ) ? sanitize_key( $parts[0] ) : '';

		// Not logged in: only the login and password pages.
		if ( ! is_user_logged_in() && ! in_array( $first, self::PUBLIC_ROUTES, true ) ) {
			wp_safe_redirect( self::url( 'login', '' !== $path ? array( 'redirect_to' => rawurlencode( self::url( $path ) ) ) : array() ) );
			exit;
		}

		switch ( $first ) {
			case 'login':
				MNPRCP_Portal_Auth::login();
				break;
			case 'logout':
				MNPRCP_Portal_Auth::logout();
				break;
			case 'lost-password':
				MNPRCP_Portal_Auth::lost_password();
				break;
			case 'reset-password':
				MNPRCP_Portal_Auth::reset_password();
				break;
		}

		// Logged in but not allowed in.
		if ( ! MNPRCP_Roles::can_use_portal() ) {
			MNPRCP_Portal_View::render( 'no-access', array(), 403 );
		}

		if ( '' === $first ) {
			MNPRCP_Portal_View::render( 'dashboard', array( 'title' => __( 'Dashboard', 'mnpr-client-portal' ) ) );
		}
		if ( 'account' === $first ) {
			MNPRCP_Portal_Auth::account();
		}
		if ( 'preview' === $first ) {
			MNPRCP_Preview::route( $parts );
		}
		if ( 'view-as' === $first ) {
			MNPRCP_View_As::route( $parts );
		}
		if ( 'site-details' === $first ) {
			if ( isset( $parts[1] ) && 'history' === $parts[1] && ! isset( $parts[2] ) ) {
				MNPRCP_Portal_History::site();
			}
			MNPRCP_Portal_Content::site_details();
		}
		$page = MNPRCP_Config::page( $first );
		if ( $page && MNPRCP_Roles::can_manage_page( $page ) ) {
			if ( ! isset( $parts[1] ) ) {
				MNPRCP_Portal_Content::page( $page );
			}
			if ( 'history' === $parts[1] && ! isset( $parts[2] ) ) {
				MNPRCP_Portal_History::page( $page );
			}
		}

		/**
		 * Lets add-ons show their own portal screens. To handle a path, call
		 * MNPRCP_Portal_View::render() (which stops); otherwise do nothing.
		 * The user is logged in and allowed into the portal at this point.
		 *
		 * @since 1.1.0
		 *
		 * @param string   $first First part of the portal path, e.g. "users".
		 * @param string[] $parts All parts of the path.
		 */
		do_action( 'mnprcp_portal_route', $first, $parts );

		$section = MNPRCP_Config::section( $first );
		if ( $section && MNPRCP_Roles::can_manage_section( $section ) ) {
			$second = isset( $parts[1] ) ? $parts[1] : '';
			$third  = isset( $parts[2] ) ? $parts[2] : '';
			if ( '' === $second ) {
				MNPRCP_Portal_Content::listing( $section );
			}
			if ( 'new' === $second && '' === $third ) {
				MNPRCP_Portal_Content::edit( $section, 0 );
			}
			if ( ctype_digit( $second ) && '' === $third ) {
				MNPRCP_Portal_Content::edit( $section, (int) $second );
			}
			if ( ctype_digit( $second ) && 'delete' === $third ) {
				MNPRCP_Portal_Content::delete( $section, (int) $second );
			}
			if ( ctype_digit( $second ) && 'history' === $third ) {
				MNPRCP_Portal_History::post( $section, (int) $second );
			}
		}

		MNPRCP_Portal_View::render( 'not-found', array( 'title' => __( 'Page not found', 'mnpr-client-portal' ) ), 404 );
	}

	/**
	 * Send portal-only users to the portal if they reach wp-admin.
	 */
	public static function keep_out_of_admin() {
		if ( wp_doing_ajax() || ( defined( 'DOING_CRON' ) && DOING_CRON ) ) {
			return;
		}
		global $pagenow;
		if ( in_array( $pagenow, array( 'admin-post.php', 'async-upload.php' ), true ) ) {
			return;
		}
		if ( MNPRCP_Roles::is_portal_only() ) {
			wp_safe_redirect( self::url() );
			exit;
		}
	}

	/**
	 * Hide the admin bar from portal-only users.
	 *
	 * @param bool $show Whether to show it.
	 * @return bool
	 */
	public static function admin_bar( $show ) {
		return MNPRCP_Roles::is_portal_only() ? false : $show;
	}

	/**
	 * Send portal-only users to the portal after logging in through wp-login.php.
	 *
	 * @param string           $redirect_to Requested redirect.
	 * @param string           $requested   Requested redirect (raw).
	 * @param WP_User|WP_Error $user        User.
	 * @return string
	 */
	public static function login_redirect( $redirect_to, $requested, $user ) {
		if ( $user instanceof WP_User && MNPRCP_Roles::is_portal_only( $user->ID ) ) {
			return self::url();
		}
		return $redirect_to;
	}

	/**
	 * Redirect within the portal and stop.
	 *
	 * @param string $path Portal path.
	 * @param array  $args Query args.
	 */
	public static function redirect( $path = '', array $args = array() ) {
		wp_safe_redirect( self::url( $path, $args ) );
		exit;
	}

	/**
	 * Whether this is a POST request.
	 *
	 * @return bool
	 */
	public static function is_post() {
		return isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) );
	}

	/**
	 * Check a portal form's nonce.
	 *
	 * @param string $action Nonce action.
	 * @return bool
	 */
	public static function verify_nonce( $action ) {
		return isset( $_POST['_mnprcp_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_mnprcp_nonce'] ) ), $action );
	}
}
