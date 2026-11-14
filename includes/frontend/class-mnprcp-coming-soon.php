<?php
/**
 * Coming soon mode: hide the website behind a holding page while it's built
 * or worked on.
 *
 * Visitors see a simple holding page (or one of the site's own pages). The
 * portal, wp-admin, logging in, the REST API and cron keep working, and
 * anyone logged in who can edit content or use the portal still sees the real
 * site. A private preview link lets others (a client, a band member) see the
 * real site without an account.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Coming soon mode.
 */
class MNPRCP_Coming_Soon {

	const OPTION = 'mnprcp_coming_soon';
	const COOKIE = 'mnprcp_preview';
	const PARAM  = 'mnprcp_preview';

	/**
	 * Whether this request is being shown the holding page.
	 *
	 * @var bool|null
	 */
	private static $blocked = null;

	/**
	 * Hook in.
	 */
	public static function init() {
		add_filter( 'request', array( __CLASS__, 'swap_request' ), 99 );
		add_action( 'template_redirect', array( __CLASS__, 'template_redirect' ), 1 );
		add_action( 'admin_bar_menu', array( __CLASS__, 'admin_bar' ), 100 );
		add_action( 'wp_head', array( __CLASS__, 'admin_bar_style' ) );
		add_action( 'admin_head', array( __CLASS__, 'admin_bar_style' ) );
	}

	/**
	 * Defaults.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'enabled'     => false,
			'mode'        => 'soon',
			'page'        => 0,
			'name'        => '',
			'logo'        => 0,
			'message'     => '',
			'background'  => '#111827',
			'image'       => 0,
			'portal_link' => false,
			'key'         => '',
		);
	}

	/**
	 * Settings.
	 *
	 * @return array
	 */
	public static function get() {
		$stored           = get_option( self::OPTION, array() );
		$s                = array_merge( self::defaults(), is_array( $stored ) ? $stored : array() );
		$s['enabled']     = (bool) $s['enabled'];
		$s['portal_link'] = (bool) $s['portal_link'];
		$s['mode']        = 'maintenance' === $s['mode'] ? 'maintenance' : 'soon';
		$s['page']        = absint( $s['page'] );
		$s['logo']        = absint( $s['logo'] );
		$s['image']       = absint( $s['image'] );
		return $s;
	}

	/**
	 * Whether coming soon mode is on.
	 *
	 * @return bool
	 */
	public static function is_on() {
		return self::get()['enabled'];
	}

	/**
	 * Clean settings for saving.
	 *
	 * @param array $raw     Submitted values (unslashed).
	 * @param array $current Current settings.
	 * @return array
	 */
	public static function sanitize( array $raw, array $current ) {
		$colour = isset( $raw['background'] ) ? sanitize_hex_color( (string) $raw['background'] ) : '';
		$page   = isset( $raw['page'] ) ? absint( $raw['page'] ) : 0;
		if ( $page && ( 'page' !== get_post_type( $page ) || 'publish' !== get_post_status( $page ) ) ) {
			$page = 0;
		}
		$logo  = isset( $raw['logo'] ) ? absint( $raw['logo'] ) : 0;
		$image = isset( $raw['image'] ) ? absint( $raw['image'] ) : 0;
		return array(
			'enabled'     => ! empty( $raw['enabled'] ),
			'mode'        => isset( $raw['mode'] ) && 'maintenance' === $raw['mode'] ? 'maintenance' : 'soon',
			'page'        => isset( $raw['show'] ) && 'page' === $raw['show'] ? $page : 0,
			'name'        => isset( $raw['name'] ) ? sanitize_text_field( (string) $raw['name'] ) : '',
			'logo'        => $logo && wp_attachment_is_image( $logo ) ? $logo : 0,
			'message'     => isset( $raw['message'] ) ? sanitize_textarea_field( (string) $raw['message'] ) : '',
			'background'  => $colour ? $colour : $current['background'],
			'image'       => $image && wp_attachment_is_image( $image ) ? $image : 0,
			'portal_link' => ! empty( $raw['portal_link'] ),
			'key'         => $current['key'],
		);
	}

	/**
	 * The preview key, made on first use.
	 *
	 * @param bool $renew Make a new one (old links stop working).
	 * @return string
	 */
	public static function key( $renew = false ) {
		$s = self::get();
		if ( $renew || '' === $s['key'] ) {
			$s['key'] = wp_generate_password( 20, false, false );
			update_option( self::OPTION, $s );
		}
		return $s['key'];
	}

	/**
	 * The private preview link.
	 *
	 * @return string
	 */
	public static function preview_url() {
		return add_query_arg( self::PARAM, self::key(), home_url( '/' ) );
	}

	/**
	 * Cookie value proving the preview link was used.
	 *
	 * @param string $key Key.
	 * @return string
	 */
	private static function cookie_value( $key ) {
		return hash_hmac( 'sha256', 'mnprcp-preview|' . $key, wp_salt( 'auth' ) );
	}

	/**
	 * Whether the current visitor sees the real site.
	 *
	 * @return bool
	 */
	public static function can_see_site() {
		if ( is_user_logged_in() && ( current_user_can( 'edit_posts' ) || MNPRCP_Roles::can_use_portal() ) ) {
			return true;
		}
		$key = self::get()['key'];
		if ( '' !== $key && isset( $_COOKIE[ self::COOKIE ] ) && hash_equals( self::cookie_value( $key ), sanitize_text_field( wp_unslash( $_COOKIE[ self::COOKIE ] ) ) ) ) {
			return true;
		}
		/**
		 * Filters whether the current visitor sees the real site while coming soon mode is on.
		 *
		 * @since 1.1.0
		 *
		 * @param bool $allowed Whether they can see it.
		 */
		return (bool) apply_filters( 'mnprcp_coming_soon_can_see_site', false );
	}

	/**
	 * Whether a front-end request (by its query vars) is left alone.
	 *
	 * @param array $vars Query vars.
	 * @return bool
	 */
	private static function exempt( array $vars ) {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return true;
		}
		foreach ( array( 'rest_route', 'mnprcp_portal', 'wc-api', 'robots', 'favicon' ) as $var ) {
			if ( ! empty( $vars[ $var ] ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Remember a visitor who opened the preview link.
	 */
	private static function maybe_accept_preview() {
		if ( ! isset( $_GET[ self::PARAM ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- A shared link, checked against the stored key.
			return;
		}
		$given = sanitize_text_field( wp_unslash( $_GET[ self::PARAM ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$key   = self::get()['key'];
		if ( '' === $key || ! hash_equals( $key, $given ) ) {
			return;
		}
		$value = self::cookie_value( $key );
		setcookie( self::COOKIE, $value, time() + WEEK_IN_SECONDS, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), true );
		$_COOKIE[ self::COOKIE ] = $value;
		wp_safe_redirect( remove_query_arg( self::PARAM ) );
		exit;
	}

	/**
	 * Whether this request gets the holding page.
	 *
	 * @param array $vars Query vars.
	 * @return bool
	 */
	private static function blocked( array $vars ) {
		if ( null === self::$blocked ) {
			self::$blocked = self::is_on() && ! self::exempt( $vars ) && ! self::can_see_site();
		}
		return self::$blocked;
	}

	/**
	 * With "show one of my pages", every front-end address shows that page.
	 *
	 * @param array $vars Query vars.
	 * @return array
	 */
	public static function swap_request( $vars ) {
		if ( ! self::is_on() || self::exempt( (array) $vars ) ) {
			return $vars;
		}
		self::maybe_accept_preview();
		if ( ! self::blocked( (array) $vars ) ) {
			return $vars;
		}
		$page = self::get()['page'];
		if ( $page && 'publish' === get_post_status( $page ) ) {
			// Keep the visitor at the address they asked for.
			remove_action( 'template_redirect', 'redirect_canonical' );
			return array( 'page_id' => $page );
		}
		return $vars;
	}

	/**
	 * Send the right headers, and show the plain holding page.
	 */
	public static function template_redirect() {
		// "See what visitors see" from the settings screen.
		if ( isset( $_GET['mnprcp_soon_view'] ) && current_user_can( 'manage_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only preview for administrators.
			nocache_headers();
			self::render( self::get() );
			exit;
		}
		if ( ! self::$blocked ) {
			return;
		}
		$s = self::get();
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow', true );
		if ( 'maintenance' === $s['mode'] ) {
			status_header( 503 );
			header( 'Retry-After: 3600' );
		}
		if ( $s['page'] && 'publish' === get_post_status( $s['page'] ) ) {
			add_action( 'wp_head', array( __CLASS__, 'noindex_tag' ), 1 );
			return;
		}
		self::render( $s );
		exit;
	}

	/**
	 * Keep search engines from listing the holding page.
	 */
	public static function noindex_tag() {
		echo '<meta name="robots" content="noindex, nofollow">' . "\n";
	}

	/**
	 * Black or white text, whichever reads better on a background colour.
	 *
	 * @param string $hex Colour.
	 * @return string
	 */
	public static function text_colour( $hex ) {
		$hex = ltrim( (string) $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( 6 !== strlen( $hex ) || ! ctype_xdigit( $hex ) ) {
			return '#ffffff';
		}
		$lum = 0;
		foreach ( array( 0.2126, 0.7152, 0.0722 ) as $i => $weight ) {
			$c    = hexdec( substr( $hex, $i * 2, 2 ) ) / 255;
			$c    = $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
			$lum += $weight * $c;
		}
		// White wins when its contrast is at least as good as black's.
		return ( 1.05 / ( $lum + 0.05 ) ) >= ( ( $lum + 0.05 ) / 0.05 ) ? '#ffffff' : '#111111';
	}

	/**
	 * Print the plain holding page.
	 *
	 * @param array $s Settings.
	 */
	public static function render( array $s ) {
		$name = '' !== $s['name'] ? $s['name'] : get_bloginfo( 'name' );
		$data = array(
			'name'       => $name,
			'logo'       => $s['logo'] ? wp_get_attachment_image_url( $s['logo'], 'full' ) : '',
			'message'    => '' !== $s['message'] ? $s['message'] : ( 'maintenance' === $s['mode'] ? __( 'We\'re making some improvements and will be back shortly.', 'mnpr-client-portal' ) : __( 'Our new website is on its way. Check back soon.', 'mnpr-client-portal' ) ),
			'heading'    => 'maintenance' === $s['mode'] ? __( 'Back soon', 'mnpr-client-portal' ) : __( 'Coming soon', 'mnpr-client-portal' ),
			'background' => $s['background'],
			'text'       => $s['image'] ? '#ffffff' : self::text_colour( $s['background'] ),
			'image'      => $s['image'] ? wp_get_attachment_image_url( $s['image'], 'full' ) : '',
			'portal'     => $s['portal_link'] ? MNPRCP_Portal::url() : '',
		);
		/**
		 * Filters what the plain holding page shows.
		 *
		 * @since 1.1.0
		 *
		 * @param array $data     name, logo, message, heading, background, text, image, portal.
		 * @param array $settings Coming soon settings.
		 */
		$data = (array) apply_filters( 'mnprcp_coming_soon_data', $data, $s );
		include MNPRCP_DIR . 'templates/coming-soon.php';
	}

	/**
	 * "Coming soon is on" in the admin bar, so nobody forgets.
	 *
	 * @param WP_Admin_Bar $bar Admin bar.
	 */
	public static function admin_bar( $bar ) {
		if ( ! self::is_on() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$bar->add_node(
			array(
				'id'    => 'mnprcp-coming-soon',
				'title' => 'maintenance' === self::get()['mode'] ? __( 'Maintenance mode is on', 'mnpr-client-portal' ) : __( 'Coming soon is on', 'mnpr-client-portal' ),
				'href'  => admin_url( 'admin.php?page=mnprcp-coming-soon' ),
				'meta'  => array( 'class' => 'mnprcp-ab-soon' ),
			)
		);
	}

	/**
	 * Colour for the admin bar notice.
	 */
	public static function admin_bar_style() {
		if ( ! is_admin_bar_showing() || ! self::is_on() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		echo '<style>#wpadminbar .mnprcp-ab-soon > .ab-item{background:#b45309;color:#fff}#wpadminbar .mnprcp-ab-soon:hover > .ab-item{background:#92400e!important;color:#fff!important}</style>' . "\n";
	}
}
