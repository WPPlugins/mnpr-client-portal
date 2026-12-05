<?php
/**
 * Preview mode: someone with unpublished changes sees the whole website as it
 * will look once they publish. Only they see it; visitors see what's live.
 *
 * Preview is turned on from the portal (Preview button), which sets a cookie
 * tied to the person's login session. While it's on, every value the plugin
 * shows on the website (shortcodes, blocks, template functions and page
 * builder data) comes from the drafts, wherever it appears on the site. A bar
 * at the bottom of the screen says preview is on, with Publish, Back to the
 * portal and Exit preview.
 *
 * @package MNPR_Client_Portal
 * @since   1.5.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Turns preview on and off and shows drafts on the website.
 */
class MNPRCP_Preview {

	/**
	 * Whether this request shows drafts.
	 *
	 * @var bool
	 */
	private static $on = false;

	/**
	 * The item preview was started from: array( type, key ), or null.
	 *
	 * @var array|null
	 */
	private static $item = null;

	/**
	 * Hook in.
	 */
	public static function init() {
		// After the portal's own screens (priority 0), before the theme renders.
		add_action( 'template_redirect', array( __CLASS__, 'maybe_start' ), 1 );
	}

	/**
	 * Cookie name.
	 *
	 * @return string
	 */
	private static function cookie_name() {
		return 'mnprcp_preview_' . COOKIEHASH;
	}

	/**
	 * Whether drafts are being shown on this request.
	 *
	 * @return bool
	 */
	public static function is_on() {
		return self::$on;
	}

	/**
	 * Portal address that turns preview on for an item.
	 *
	 * @param string $type "page", "site" or "post".
	 * @param string $key  Page key, "site" or post ID.
	 * @return string
	 */
	public static function start_url( $type, $key ) {
		return wp_nonce_url( MNPRCP_Portal::url( 'preview', array( 'item' => $type . ':' . $key ) ), 'mnprcp_preview' );
	}

	/**
	 * Where preview opens for an item. Content can appear anywhere on the
	 * site; this is only the page preview opens on first.
	 *
	 * @param string $type "page", "site" or "post".
	 * @param string $key  Page key, "site" or post ID.
	 * @return string
	 */
	public static function target_url( $type, $key ) {
		$url     = '';
		$page_id = 0;
		if ( 'page' === $type ) {
			$page    = MNPRCP_Config::page( $key );
			$page_id = $page && ! empty( $page['preview_page'] ) ? (int) $page['preview_page'] : 0;
		} elseif ( 'site' === $type ) {
			$site    = MNPRCP_Config::get()['site_details'];
			$page_id = ! empty( $site['preview_page'] ) ? (int) $site['preview_page'] : 0;
		} elseif ( 'post' === $type ) {
			$post = get_post( (int) $key );
			if ( $post && is_post_type_viewable( $post->post_type ) ) {
				$url = get_permalink( $post );
			}
		}
		if ( $page_id && 'publish' === get_post_status( $page_id ) ) {
			$url = get_permalink( $page_id );
		}

		/**
		 * Filters the page preview opens on for an item.
		 *
		 * @since 1.5.0
		 *
		 * @param string $url  Address (empty for the home page).
		 * @param string $type "page", "site" or "post".
		 * @param string $key  Page key, "site" or post ID.
		 */
		$url = (string) apply_filters( 'mnprcp_preview_url', (string) $url, $type, (string) $key );
		return $url ? $url : home_url( '/' );
	}

	/**
	 * Read an item reference such as "page:about".
	 *
	 * @param string $raw Raw reference.
	 * @return array|null array( type, key ).
	 */
	private static function parse_item( $raw ) {
		$parts = explode( ':', (string) $raw, 2 );
		if ( 2 !== count( $parts ) || ! in_array( $parts[0], array( 'page', 'site', 'post' ), true ) ) {
			return null;
		}
		$key = 'post' === $parts[0] ? (string) absint( $parts[1] ) : sanitize_key( $parts[1] );
		return '' === $key || '0' === $key ? null : array( $parts[0], $key );
	}

	/**
	 * The portal screen for an item, to go back to.
	 *
	 * @param string $type "page", "site" or "post".
	 * @param string $key  Page key, "site" or post ID.
	 * @return string
	 */
	public static function portal_url( $type, $key ) {
		if ( 'page' === $type ) {
			return MNPRCP_Portal::url( $key );
		}
		if ( 'site' === $type ) {
			return MNPRCP_Portal::url( 'site-details' );
		}
		$post    = get_post( (int) $key );
		$section = $post ? MNPRCP_Config::section_for_post_type( $post->post_type ) : null;
		return $section ? MNPRCP_Portal::url( $section['key'] . '/' . $post->ID ) : MNPRCP_Portal::url();
	}

	/**
	 * Portal routes: /portal/preview/ (start), /portal/preview/exit/ and
	 * /portal/preview/publish/. Called by the portal for logged-in users who
	 * may use it.
	 *
	 * @param string[] $parts Portal path parts.
	 */
	public static function route( array $parts ) {
		$second = isset( $parts[1] ) ? $parts[1] : '';

		if ( 'exit' === $second ) {
			check_admin_referer( 'mnprcp_preview_exit' );
			self::clear_cookie();
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated by wp_validate_redirect().
			$back = isset( $_GET['back'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_GET['back'] ) ), '' ) : '';
			wp_safe_redirect( $back ? $back : MNPRCP_Portal::url() );
			exit;
		}

		if ( 'publish' === $second ) {
			if ( ! MNPRCP_Portal::is_post() ) {
				MNPRCP_Portal::redirect();
			}
			check_admin_referer( 'mnprcp_preview_publish' );
			$item = isset( $_POST['item'] ) ? self::parse_item( sanitize_text_field( wp_unslash( $_POST['item'] ) ) ) : null;
			if ( ! $item || ! MNPRCP_Drafts::user_can( $item[0], $item[1] ) ) {
				MNPRCP_Portal_View::render( 'not-found', array( 'title' => __( 'Page not found', 'mnpr-client-portal' ) ), 404 );
			}
			$errors = MNPRCP_Drafts::publish( $item[0], $item[1] );
			self::clear_cookie();
			$args = $errors ? array( 'draft' => 'publish-failed' ) : array( 'saved' => 'published' );
			wp_safe_redirect( add_query_arg( $args, self::portal_url( $item[0], $item[1] ) ) );
			exit;
		}

		if ( '' !== $second ) {
			return;
		}

		check_admin_referer( 'mnprcp_preview' );
		$item = isset( $_GET['item'] ) ? self::parse_item( sanitize_text_field( wp_unslash( $_GET['item'] ) ) ) : null;
		if ( ! $item || ! MNPRCP_Drafts::user_can( $item[0], $item[1] ) ) {
			MNPRCP_Portal_View::render( 'not-found', array( 'title' => __( 'Page not found', 'mnpr-client-portal' ) ), 404 );
		}
		self::set_cookie( $item[0], $item[1] );
		wp_safe_redirect( self::target_url( $item[0], $item[1] ) );
		exit;
	}

	/**
	 * Signature for a cookie value, tied to the login session so it stops
	 * working when the person logs out.
	 *
	 * @param int    $user_id User ID.
	 * @param string $item    Item reference.
	 * @return string
	 */
	private static function sign( $user_id, $item ) {
		return wp_hash( 'mnprcp_preview|' . (int) $user_id . '|' . $item . '|' . wp_get_session_token(), 'auth' );
	}

	/**
	 * Turn preview on for the current user.
	 *
	 * @param string $type "page", "site" or "post".
	 * @param string $key  Page key, "site" or post ID.
	 */
	private static function set_cookie( $type, $key ) {
		$user_id = get_current_user_id();
		$item    = $type . ':' . $key;
		$value   = $user_id . '|' . $item . '|' . self::sign( $user_id, $item );
		setcookie(
			self::cookie_name(),
			$value,
			array(
				'expires'  => 0,
				'path'     => COOKIEPATH ? COOKIEPATH : '/',
				'domain'   => COOKIE_DOMAIN,
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);
	}

	/**
	 * Turn preview off.
	 */
	private static function clear_cookie() {
		setcookie(
			self::cookie_name(),
			'',
			array(
				'expires'  => time() - YEAR_IN_SECONDS,
				'path'     => COOKIEPATH ? COOKIEPATH : '/',
				'domain'   => COOKIE_DOMAIN,
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);
	}

	/**
	 * The item from a valid preview cookie for the current user.
	 *
	 * @return array|null array( type, key ).
	 */
	private static function cookie_item() {
		$name = self::cookie_name();
		if ( empty( $_COOKIE[ $name ] ) || ! is_user_logged_in() ) {
			return null;
		}
		$parts = explode( '|', sanitize_text_field( wp_unslash( $_COOKIE[ $name ] ) ) );
		if ( 3 !== count( $parts ) || get_current_user_id() !== (int) $parts[0] ) {
			return null;
		}
		if ( ! hash_equals( self::sign( (int) $parts[0], $parts[1] ), $parts[2] ) ) {
			return null;
		}
		return self::parse_item( $parts[1] );
	}

	/**
	 * On a website page (not the portal or wp-admin): show drafts if this
	 * person has preview on.
	 */
	public static function maybe_start() {
		if ( is_admin() || wp_doing_ajax() || MNPRCP_Portal::is_portal_request() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}
		$item = self::cookie_item();
		if ( ! $item || ! MNPRCP_Roles::can_use_portal() ) {
			return;
		}
		self::$on   = true;
		self::$item = $item;

		// Never cache a page that shows drafts.
		nocache_headers();
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Standard constant read by caching plugins.
		}
		header( 'X-Robots-Tag: noindex, nofollow', true );

		add_filter( 'the_posts', array( __CLASS__, 'swap_posts' ), 99 );
		add_filter( 'the_title', array( __CLASS__, 'swap_title' ), 1, 2 );
		add_filter( 'single_post_title', array( __CLASS__, 'swap_single_title' ), 1, 2 );
		add_filter( 'get_post_metadata', array( __CLASS__, 'swap_thumbnail' ), 10, 3 );
		add_action( 'wp_footer', array( __CLASS__, 'bar' ), 9999 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
	}

	/**
	 * Show list items' draft titles and descriptions in queries.
	 *
	 * @param WP_Post[] $posts Posts.
	 * @return WP_Post[]
	 */
	public static function swap_posts( $posts ) {
		foreach ( (array) $posts as $i => $post ) {
			if ( ! $post instanceof WP_Post ) {
				continue;
			}
			$draft = MNPRCP_Drafts::preview_post( $post->ID );
			if ( ! $draft ) {
				continue;
			}
			$copy = clone $post;
			if ( isset( $draft['title'] ) && '' !== (string) $draft['title'] ) {
				$copy->post_title = (string) $draft['title'];
			}
			if ( array_key_exists( 'content', $draft ) ) {
				$copy->post_content = (string) $draft['content'];
			}
			$posts[ $i ] = $copy;
		}
		return $posts;
	}

	/**
	 * Draft titles where themes ask for a title by ID.
	 *
	 * @param string $title   Title.
	 * @param int    $post_id Post ID.
	 * @return string
	 */
	public static function swap_title( $title, $post_id = 0 ) {
		$draft = $post_id ? MNPRCP_Drafts::preview_post( (int) $post_id ) : null;
		return $draft && isset( $draft['title'] ) && '' !== (string) $draft['title'] ? (string) $draft['title'] : $title;
	}

	/**
	 * Draft titles in the browser tab and other single-item titles.
	 *
	 * @param string  $title Title.
	 * @param WP_Post $post  Post.
	 * @return string
	 */
	public static function swap_single_title( $title, $post = null ) {
		return $post instanceof WP_Post ? self::swap_title( $title, $post->ID ) : $title;
	}

	/**
	 * Draft main images.
	 *
	 * @param mixed  $value    Value so far (null to read normally).
	 * @param int    $post_id  Post ID.
	 * @param string $meta_key Meta key.
	 * @return mixed
	 */
	public static function swap_thumbnail( $value, $post_id, $meta_key ) {
		if ( '_thumbnail_id' !== $meta_key ) {
			return $value;
		}
		$draft = MNPRCP_Drafts::preview_post( (int) $post_id );
		if ( ! $draft || ! array_key_exists( 'thumbnail', $draft ) ) {
			return $value;
		}
		return array( (string) (int) $draft['thumbnail'] );
	}

	/**
	 * Body class for themes that want to style previews.
	 *
	 * @param string[] $classes Classes.
	 * @return string[]
	 */
	public static function body_class( $classes ) {
		$classes[] = 'mnprcp-previewing';
		return $classes;
	}

	/**
	 * The bar at the bottom of the screen while previewing.
	 */
	public static function bar() {
		if ( ! self::$on ) {
			return;
		}
		list( $type, $key ) = self::$item;
		$count              = count( MNPRCP_Drafts::all_for_preview() );
		$has_draft          = (bool) MNPRCP_Drafts::get( $type, $key );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- only used to come back to this page.
		$here     = isset( $_SERVER['REQUEST_URI'] ) ? home_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) ) : home_url( '/' );
		$exit_url = wp_nonce_url(
			MNPRCP_Portal::url(
				'preview/exit',
				array( 'back' => rawurlencode( remove_query_arg( 'mnprcp_preview', $here ) ) )
			),
			'mnprcp_preview_exit'
		);
		?>
		<style id="mnprcp-preview-bar-css">
			.mnprcp-preview-bar{position:fixed;left:16px;right:16px;bottom:16px;z-index:2147483000;display:flex;flex-wrap:wrap;align-items:center;gap:10px 16px;padding:12px 16px;border-radius:12px;background:#1f2937;color:#fff;font:500 14px/1.4 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;box-shadow:0 10px 30px rgba(0,0,0,.25)}
			.mnprcp-preview-bar p{margin:0;flex:1 1 280px;color:#fff;font:inherit}
			.mnprcp-preview-bar p strong{display:block;font-weight:700}
			.mnprcp-preview-bar p span{color:#d1d5db;font-weight:400}
			.mnprcp-preview-bar form{margin:0}
			.mnprcp-preview-bar a,.mnprcp-preview-bar button{display:inline-flex;align-items:center;min-height:36px;padding:6px 14px;border-radius:8px;border:1px solid rgba(255,255,255,.35);background:transparent;color:#fff;font:600 14px/1.2 inherit;text-decoration:none;cursor:pointer}
			.mnprcp-preview-bar a:hover,.mnprcp-preview-bar button:hover{background:rgba(255,255,255,.12);color:#fff}
			.mnprcp-preview-bar .mnprcp-preview-publish{background:#fff;color:#1f2937;border-color:#fff}
			.mnprcp-preview-bar .mnprcp-preview-publish:hover{background:#e5e7eb;color:#1f2937}
			body.mnprcp-previewing{padding-bottom:96px}
			@media print{.mnprcp-preview-bar{display:none}}
		</style>
		<div class="mnprcp-preview-bar" role="region" aria-label="<?php esc_attr_e( 'Preview', 'mnpr-client-portal' ); ?>">
			<p>
				<strong><?php esc_html_e( 'You\'re previewing unpublished changes', 'mnpr-client-portal' ); ?></strong>
				<span>
					<?php
					if ( $count > 1 ) {
						echo esc_html(
							sprintf(
								/* translators: %d: number of drafts. */
								_n( 'Only you can see this. The whole site shows your %d draft wherever that content appears. Visitors still see the live website.', 'Only you can see this. The whole site shows your %d drafts wherever that content appears. Visitors still see the live website.', $count, 'mnpr-client-portal' ),
								$count
							)
						);
					} else {
						esc_html_e( 'Only you can see this. Browse the whole site: your changes show wherever that content appears. Visitors still see the live website.', 'mnpr-client-portal' );
					}
					?>
				</span>
			</p>
			<?php if ( $has_draft ) : ?>
				<form method="post" action="<?php echo esc_url( MNPRCP_Portal::url( 'preview/publish' ) ); ?>">
					<?php wp_nonce_field( 'mnprcp_preview_publish' ); ?>
					<input type="hidden" name="item" value="<?php echo esc_attr( $type . ':' . $key ); ?>">
					<button type="submit" class="mnprcp-preview-publish"><?php esc_html_e( 'Publish', 'mnpr-client-portal' ); ?></button>
				</form>
			<?php endif; ?>
			<a href="<?php echo esc_url( self::portal_url( $type, $key ) ); ?>"><?php esc_html_e( 'Back to the portal', 'mnpr-client-portal' ); ?></a>
			<a href="<?php echo esc_url( $exit_url ); ?>"><?php esc_html_e( 'Exit preview', 'mnpr-client-portal' ); ?></a>
		</div>
		<?php
	}
}
