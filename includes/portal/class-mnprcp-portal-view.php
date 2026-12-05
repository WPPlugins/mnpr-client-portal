<?php
/**
 * Outputs portal pages.
 *
 * Each page is a complete HTML document built from the plugin's templates, with
 * only the portal's own stylesheet and script. Templates live in /templates/
 * and receive their data as $d.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Portal page output.
 */
class MNPRCP_Portal_View {

	/**
	 * Screens that use the simple, centred layout (no navigation).
	 *
	 * @var string[]
	 */
	const AUTH_SCREENS = array( 'login', 'lost-password', 'reset-password', 'no-access' );

	/**
	 * Output a page and stop.
	 *
	 * @param string $screen Template name.
	 * @param array  $d      Data for the template.
	 * @param int    $status HTTP status.
	 */
	public static function render( $screen, array $d = array(), $status = 200 ) {
		status_header( $status );
		header( 'Content-Type: text/html; charset=' . get_option( 'blog_charset' ) );

		$d['screen'] = $screen;
		$d['title']  = isset( $d['title'] ) ? $d['title'] : MNPRCP_Settings::portal_name();

		/**
		 * Filters the data passed to a portal template.
		 *
		 * @param array  $d      Template data.
		 * @param string $screen Template name.
		 */
		$d = apply_filters( 'mnprcp_view_data', $d, $screen );

		$layout = in_array( $screen, self::AUTH_SCREENS, true ) ? 'layout-auth' : 'layout';
		self::part( $layout, $d );
		exit;
	}

	/**
	 * Include a template file.
	 *
	 * @param string $name Template name (without .php).
	 * @param array  $d    Template data.
	 */
	public static function part( $name, array $d = array() ) {
		$file = MNPRCP_DIR . 'templates/' . sanitize_file_name( $name ) . '.php';

		/**
		 * Filters the file used for a portal template, so developers can override it.
		 *
		 * @param string $file Template path.
		 * @param string $name Template name.
		 */
		$file = apply_filters( 'mnprcp_template_file', $file, $name );
		if ( is_readable( $file ) ) {
			include $file;
		}
	}

	/**
	 * Print the <head> assets: stylesheet and accent colour.
	 */
	public static function head_assets() {
		wp_register_style( 'mnprcp-ui', MNPRCP_URL . 'assets/ui.css', array(), self::asset_version( 'ui.css' ) );
		wp_register_style( 'mnprcp-portal', MNPRCP_URL . 'assets/portal.css', array( 'mnprcp-ui' ), self::asset_version( 'portal.css' ) );
		$accent = sanitize_hex_color( MNPRCP_Settings::get( 'accent' ) );
		if ( $accent && 4 === strlen( $accent ) ) {
			$accent = '#' . $accent[1] . $accent[1] . $accent[2] . $accent[2] . $accent[3] . $accent[3];
		}
		if ( $accent ) {
			wp_add_inline_style( 'mnprcp-portal', ':root{--mp-accent:' . $accent . ';--mp-accent-soft:' . $accent . '1a;}' );
		}
		// The portal has its own page shell (no theme), so it prints only its own styles.
		wp_print_styles( array( 'mnprcp-portal' ) );
	}

	/**
	 * Print the portal script.
	 */
	public static function footer_assets() {
		wp_register_script( 'mnprcp-portal', MNPRCP_URL . 'assets/portal.js', array(), self::asset_version( 'portal.js' ), array( 'strategy' => 'defer' ) );
		wp_add_inline_script( 'mnprcp-portal', 'window.mnprcpStrings=' . wp_json_encode( self::script_strings() ) . ';', 'before' );
		// The portal has its own page shell (no theme), so it prints only its own script.
		wp_print_scripts( array( 'mnprcp-portal' ) );
	}

	/**
	 * Text used by the portal script (also used by the Content tab in wp-admin).
	 *
	 * @since 1.4.0
	 *
	 * @return array
	 */
	public static function script_strings() {
		return array(
			'remove'     => __( 'Remove', 'mnpr-client-portal' ),
			'moveUp'     => __( 'Move up', 'mnpr-client-portal' ),
			'moveDown'   => __( 'Move down', 'mnpr-client-portal' ),
			'linkPrompt' => __( 'Web address for the link', 'mnpr-client-portal' ),
			'unsaved'    => __( 'You have unsaved changes.', 'mnpr-client-portal' ),
			'show'       => __( 'Show', 'mnpr-client-portal' ),
			'hide'       => __( 'Hide', 'mnpr-client-portal' ),
			'newImage'   => __( 'New image chosen. It will be uploaded when you save.', 'mnpr-client-portal' ),
			'newFile'    => __( 'New file chosen. It will be uploaded when you save.', 'mnpr-client-portal' ),
			/* translators: %d: number of images (always 2 or more). */
			'newImages'  => __( '%d new images chosen. They will be uploaded when you save.', 'mnpr-client-portal' ),
		);
	}

	/**
	 * Cache-busting version for an asset: plugin version plus file time.
	 *
	 * @param string $file File name in /assets/.
	 * @return string
	 */
	private static function asset_version( $file ) {
		return MNPRCP_Plugin::asset_version( $file );
	}

	/**
	 * The logo image URL, if one is set.
	 *
	 * @return string
	 */
	public static function logo_url() {
		$logo = MNPRCP_Settings::get( 'logo' );
		if ( $logo ) {
			$src = wp_get_attachment_image_url( $logo, 'medium' );
			if ( $src ) {
				return $src;
			}
		}
		return '';
	}

	/**
	 * An inline SVG icon.
	 *
	 * @param string $name Icon name.
	 * @return string Safe SVG markup.
	 */
	public static function icon( $name ) {
		$paths = array(
			'calendar'  => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>',
			'music'     => '<path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/>',
			'video'     => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M10 9l5 3-5 3z"/>',
			'news'      => '<path d="M5 4h11l3 3v13H5z"/><path d="M8 10h8M8 14h8M8 18h5"/>',
			'image'     => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M21 16l-5-5-8 8"/>',
			'star'      => '<path d="M12 3l2.8 5.7 6.2.9-4.5 4.4 1.1 6.2L12 17.3 6.4 20.2l1.1-6.2L3 9.6l6.2-.9z"/>',
			'quote'     => '<path d="M7 7h4v4c0 3-2 5-4 6M15 7h4v4c0 3-2 5-4 6"/>',
			'list'      => '<path d="M9 6h12M9 12h12M9 18h12M4 6h.01M4 12h.01M4 18h.01"/>',
			'tag'       => '<path d="M3 12V3h9l9 9-9 9z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
			'users'     => '<circle cx="9" cy="8" r="3"/><path d="M3 20c0-3 3-5 6-5s6 2 6 5"/><circle cx="17" cy="8" r="2.5"/><path d="M16 15c3 0 5 2 5 5"/>',
			'user'      => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-7 8-7s8 3 8 7"/>',
			'map'       => '<path d="M12 21s-7-6-7-11a7 7 0 0114 0c0 5-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
			'clock'     => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
			'eye'       => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
			'food'      => '<path d="M7 3v8a2 2 0 002 2v8M5 3v6M9 3v6M17 3c-2 0-3 2-3 5s1 4 3 4v9"/>',
			'cart'      => '<circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M3 4h2l2.5 11h11L21 7H6.5"/>',
			'tool'      => '<path d="M14 6a4 4 0 005 5l-9 9a2 2 0 01-3-3l9-9a4 4 0 01-2-2z"/>',
			'heart'     => '<path d="M12 20s-8-5-8-11a4 4 0 018-1 4 4 0 018 1c0 6-8 11-8 11z"/>',
			'home'      => '<path d="M3 11l9-7 9 7v9a1 1 0 01-1 1h-5v-6h-6v6H4a1 1 0 01-1-1z"/>',
			'mail'      => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
			'phone'     => '<path d="M5 3h4l2 5-3 2a12 12 0 006 6l2-3 5 2v4a2 2 0 01-2 2A17 17 0 013 5a2 2 0 012-2z"/>',
			'ticket'    => '<path d="M3 8a2 2 0 002-2h14a2 2 0 002 2v2a2 2 0 000 4v2a2 2 0 00-2 2H5a2 2 0 00-2-2v-2a2 2 0 000-4z"/><path d="M14 6v12" stroke-dasharray="2 2"/>',
			'trophy'    => '<path d="M8 4h8v5a4 4 0 01-8 0zM8 6H4v2a3 3 0 003 3M16 6h4v2a3 3 0 01-3 3M12 13v4M8 21h8M9 17h6"/>',
			'briefcase' => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5a2 2 0 012-2h2a2 2 0 012 2v2M3 13h18"/>',
			'brush'     => '<path d="M18 3l3 3-9 9-3-3zM9 12l-3 1-3 7 7-3 1-3"/>',
			'car'       => '<path d="M5 16l1-5 2-4h8l2 4 1 5v3h-3v-2H8v2H5z"/><circle cx="8" cy="14" r="1"/><circle cx="16" cy="14" r="1"/>',
			'leaf'      => '<path d="M5 19c0-9 6-14 15-15-1 9-6 15-15 15zM5 19l7-7"/>',
			'file'      => '<path d="M6 3h8l5 5v13H6z"/><path d="M14 3v5h5"/>',
			'grid'      => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
			'dashboard' => '<rect x="3" y="3" width="8" height="10" rx="1"/><rect x="13" y="3" width="8" height="6" rx="1"/><rect x="13" y="11" width="8" height="10" rx="1"/><rect x="3" y="15" width="8" height="6" rx="1"/>',
			'settings'  => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 00.3 1.8l.1.1a2 2 0 11-2.8 2.8l-.1-.1a1.7 1.7 0 00-1.8-.3 1.7 1.7 0 00-1 1.5V21a2 2 0 11-4 0v-.1a1.7 1.7 0 00-1.1-1.5 1.7 1.7 0 00-1.8.3l-.1.1a2 2 0 11-2.8-2.8l.1-.1a1.7 1.7 0 00.3-1.8 1.7 1.7 0 00-1.5-1H3a2 2 0 110-4h.1a1.7 1.7 0 001.5-1.1 1.7 1.7 0 00-.3-1.8l-.1-.1a2 2 0 112.8-2.8l.1.1a1.7 1.7 0 001.8.3H9a1.7 1.7 0 001-1.5V3a2 2 0 114 0v.1a1.7 1.7 0 001 1.5 1.7 1.7 0 001.8-.3l.1-.1a2 2 0 112.8 2.8l-.1.1a1.7 1.7 0 00-.3 1.8V9a1.7 1.7 0 001.5 1H21a2 2 0 110 4h-.1a1.7 1.7 0 00-1.5 1z"/>',
			'plus'      => '<path d="M12 5v14M5 12h14"/>',
			'external'  => '<path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 01-1 1H5a1 1 0 01-1-1V7a1 1 0 011-1h5"/>',
			'logout'    => '<path d="M15 4h4a1 1 0 011 1v14a1 1 0 01-1 1h-4M10 17l5-5-5-5M15 12H3"/>',
			'menu'      => '<path d="M4 6h16M4 12h16M4 18h16"/>',
			'more'      => '<circle cx="5" cy="12" r="1.2"/><circle cx="12" cy="12" r="1.2"/><circle cx="19" cy="12" r="1.2"/>',
			'search'    => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/>',
			'bell'      => '<path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
			'link'      => '<path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7"/><path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/>',
			'unlink'    => '<path d="M18.8 12.3l1.7-1.7a5 5 0 0 0-7.1-7.1l-1.7 1.7"/><path d="M5.2 11.7l-1.7 1.7a5 5 0 0 0 7.1 7.1l1.7-1.7"/><path d="M8 2v3M2 8h3M16 19v3M19 16h3"/>',
			'list-ol'   => '<path d="M10 6h11M10 12h11M10 18h11"/><path d="M4 6h1v4M4 10h2"/><path d="M6 18H4c0-1 2-2 2-3s-1-1.5-2-1"/>',
		);
		$path  = isset( $paths[ $name ] ) ? $paths[ $name ] : $paths['list'];
		return '<svg class="mp-icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
	}

	/**
	 * Classes for the portal's <body>.
	 *
	 * @since 1.1.0
	 *
	 * @param string $base Built-in classes.
	 * @param array  $d    Template data.
	 * @return string
	 */
	public static function body_class( $base, array $d = array() ) {
		/**
		 * Filters the classes on the portal's <body>.
		 *
		 * @since 1.1.0
		 *
		 * @param string $classes Space-separated classes.
		 * @param array  $d       Template data.
		 */
		return (string) apply_filters( 'mnprcp_body_class', $base, $d );
	}

	/**
	 * Print a link in the portal menu, styled like the built-in ones.
	 *
	 * @since 1.1.0
	 *
	 * @param string $url     Link address.
	 * @param string $icon    Icon name (see icon()).
	 * @param string $label   Link text.
	 * @param bool   $current Whether this is the current page.
	 */
	public static function nav_link( $url, $icon, $label, $current = false ) {
		printf(
			'<a href="%1$s" class="%2$s"%3$s>%4$s<span>%5$s</span></a>',
			esc_url( $url ),
			$current ? 'is-current' : '',
			$current ? ' aria-current="page"' : '',
			self::icon( $icon ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
			esc_html( $label )
		);
	}

	/**
	 * A nonce field for portal forms.
	 *
	 * @param string $action Nonce action.
	 */
	public static function nonce( $action ) {
		wp_nonce_field( $action, '_mnprcp_nonce', false );
	}
}
