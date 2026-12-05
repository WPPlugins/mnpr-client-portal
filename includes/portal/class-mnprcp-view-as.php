<?php
/**
 * See the portal as a client: a site administrator picks one of the client
 * logins and the portal shows exactly what that person sees (their menu,
 * their pages and lists, only their own entries where a list is set that
 * way, and any access limits add-ons apply).
 *
 * It's look-only. Saving, deleting, restoring, publishing and previewing are
 * switched off, so nothing can be changed by mistake or recorded as done by
 * the client. The administrator stays logged in as themselves the whole time;
 * the portal only shows pages as the client while a signed cookie, tied to
 * the administrator's login session, says so. Only portal pages are affected.
 *
 * @package MNPR_Client_Portal
 * @since   1.5.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shows the portal as a chosen client.
 */
class MNPRCP_View_As {

	/**
	 * The client being viewed as (null when not viewing).
	 *
	 * @var WP_User|null
	 */
	private static $client = null;

	/**
	 * The administrator doing the viewing.
	 *
	 * @var int
	 */
	private static $admin_id = 0;

	/**
	 * Address that stops viewing (made before switching, so its nonce is the administrator's).
	 *
	 * @var string
	 */
	private static $stop_url = '';

	/**
	 * Hook in.
	 */
	public static function init() {
		// Before the portal works out the screen (priority 0).
		add_action( 'template_redirect', array( __CLASS__, 'maybe_switch' ), -10 );
		add_filter( 'user_row_actions', array( __CLASS__, 'user_row_action' ), 10, 2 );
	}

	/**
	 * Cookie name.
	 *
	 * @return string
	 */
	private static function cookie_name() {
		return 'mnprcp_view_as_' . COOKIEHASH;
	}

	/**
	 * Whether the current visitor may use "See the portal as a client".
	 *
	 * @return bool
	 */
	public static function can_use() {
		/**
		 * Filters who may see the portal as a client. Site administrators by default.
		 *
		 * @since 1.5.0
		 *
		 * @param bool $allowed Whether allowed.
		 */
		return (bool) apply_filters( 'mnprcp_can_view_as', current_user_can( 'manage_options' ) );
	}

	/**
	 * Whether the portal is being shown as a client on this request.
	 *
	 * @return bool
	 */
	public static function is_viewing() {
		return null !== self::$client;
	}

	/**
	 * The client being viewed as.
	 *
	 * @return WP_User|null
	 */
	public static function client() {
		return self::$client;
	}

	/**
	 * Whether someone can be viewed as: a client login (can use the portal,
	 * isn't a site administrator) other than yourself.
	 *
	 * @param WP_User|false $user User.
	 * @return bool
	 */
	public static function is_viewable( $user ) {
		return $user instanceof WP_User
			&& $user->exists()
			&& get_current_user_id() !== (int) $user->ID
			&& user_can( $user, MNPRCP_Roles::CAP )
			&& ! user_can( $user, 'manage_options' );
	}

	/**
	 * Client logins that can be viewed as.
	 *
	 * @return WP_User[]
	 */
	public static function clients() {
		$users = get_users(
			array(
				'capability' => MNPRCP_Roles::CAP,
				'orderby'    => 'display_name',
				'number'     => 500,
			)
		);
		return array_values( array_filter( $users, array( __CLASS__, 'is_viewable' ) ) );
	}

	/**
	 * Address that starts viewing as a client.
	 *
	 * @param int $user_id Client's user ID.
	 * @return string
	 */
	public static function start_url( $user_id ) {
		return wp_nonce_url( MNPRCP_Portal::url( 'view-as', array( 'user' => (int) $user_id ) ), 'mnprcp_view_as' );
	}

	/**
	 * Signature for a cookie value, tied to the administrator's login session.
	 *
	 * @param int $admin_id  Administrator's user ID.
	 * @param int $client_id Client's user ID.
	 * @return string
	 */
	private static function sign( $admin_id, $client_id ) {
		return wp_hash( 'mnprcp_view_as|' . (int) $admin_id . '|' . (int) $client_id . '|' . wp_get_session_token(), 'auth' );
	}

	/**
	 * Set or clear the cookie.
	 *
	 * @param int $client_id Client's user ID, or 0 to clear.
	 */
	private static function cookie( $client_id ) {
		$admin_id = get_current_user_id();
		setcookie(
			self::cookie_name(),
			$client_id ? $admin_id . '|' . (int) $client_id . '|' . self::sign( $admin_id, $client_id ) : '',
			array(
				'expires'  => $client_id ? 0 : time() - YEAR_IN_SECONDS,
				'path'     => COOKIEPATH ? COOKIEPATH : '/',
				'domain'   => COOKIE_DOMAIN,
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);
	}

	/**
	 * The client from a valid cookie for the current administrator.
	 *
	 * @return WP_User|null
	 */
	private static function cookie_client() {
		$name = self::cookie_name();
		if ( empty( $_COOKIE[ $name ] ) || ! is_user_logged_in() || ! self::can_use() ) {
			return null;
		}
		$parts = explode( '|', sanitize_text_field( wp_unslash( $_COOKIE[ $name ] ) ) );
		if ( 3 !== count( $parts ) || get_current_user_id() !== (int) $parts[0] ) {
			return null;
		}
		if ( ! hash_equals( self::sign( (int) $parts[0], (int) $parts[1] ), $parts[2] ) ) {
			return null;
		}
		$user = get_userdata( (int) $parts[1] );
		return self::is_viewable( $user ) ? $user : null;
	}

	/**
	 * On portal pages: show them as the client, if the administrator chose one.
	 */
	public static function maybe_switch() {
		if ( ! MNPRCP_Portal::is_portal_request() ) {
			return;
		}
		$name = self::cookie_name();
		if ( empty( $_COOKIE[ $name ] ) ) {
			return;
		}
		$client = self::cookie_client();
		$path   = trim( (string) get_query_var( 'mnprcp_path' ), '/' );
		$parts  = '' === $path ? array() : explode( '/', $path );
		$first  = isset( $parts[0] ) ? sanitize_key( $parts[0] ) : '';
		$second = isset( $parts[1] ) ? sanitize_key( $parts[1] ) : '';

		if ( ! $client ) {
			// Stale or someone else's: forget it.
			if ( is_user_logged_in() ) {
				self::cookie( 0 );
			}
			return;
		}

		// Stop viewing (also what Log out does while viewing, so the administrator stays logged in).
		if ( ( 'view-as' === $first && 'stop' === $second ) || 'logout' === $first ) {
			if ( 'logout' !== $first ) {
				check_admin_referer( 'mnprcp_view_as_stop' );
			}
			self::cookie( 0 );
			wp_safe_redirect( MNPRCP_Portal::url( 'view-as', array( 'stopped' => 1 ) ) );
			exit;
		}

		self::$stop_url = wp_nonce_url( MNPRCP_Portal::url( 'view-as/stop' ), 'mnprcp_view_as_stop' );

		// Look-only: nothing is saved, and preview (which works as yourself) is off.
		if ( MNPRCP_Portal::is_post() || 'preview' === $first || 'view-as' === $first ) {
			$back = 'view-as' === $first || 'preview' === $first ? MNPRCP_Portal::url() : MNPRCP_Portal::url( $path );
			wp_safe_redirect( add_query_arg( 'viewing', 'locked', $back ) );
			exit;
		}

		self::$admin_id = get_current_user_id();
		self::$client   = $client;
		wp_set_current_user( $client->ID );
	}

	/**
	 * Portal routes for administrators: /portal/view-as/ (choose a client, or
	 * start with ?user=). Stopping is handled before the portal runs.
	 *
	 * @param string[] $parts Portal path parts.
	 */
	public static function route( array $parts ) {
		if ( ! self::can_use() || isset( $parts[1] ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked below before anything changes.
		if ( isset( $_GET['user'] ) ) {
			check_admin_referer( 'mnprcp_view_as' );
			$user = get_userdata( absint( $_GET['user'] ) );
			if ( ! self::is_viewable( $user ) ) {
				MNPRCP_Portal::redirect( 'view-as', array( 'error' => 'user' ) );
			}
			self::cookie( (int) $user->ID );
			MNPRCP_Portal::redirect();
		}

		MNPRCP_Portal_View::render(
			'view-as',
			array(
				'title'   => __( 'See the portal as a client', 'mnpr-client-portal' ),
				'nav'     => 'view-as',
				'clients' => self::clients(),
				// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only picks a message to show.
				'stopped' => isset( $_GET['stopped'] ),
				'error'   => isset( $_GET['error'] ),
				// phpcs:enable
			)
		);
	}

	/**
	 * The bar at the top of the portal while viewing as a client.
	 */
	public static function bar() {
		if ( ! self::is_viewing() ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks a message to show.
		$locked = isset( $_GET['viewing'] ) && 'locked' === sanitize_key( wp_unslash( $_GET['viewing'] ) );
		?>
		<div class="mp-viewas-bar<?php echo $locked ? ' is-locked' : ''; ?>" role="status">
			<p>
				<?php echo MNPRCP_Portal_View::icon( 'eye' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
				<span>
					<strong>
						<?php
						/* translators: %s: the client's name. */
						echo esc_html( sprintf( __( 'You\'re seeing the portal as %s.', 'mnpr-client-portal' ), self::$client->display_name ) );
						?>
					</strong>
					<?php
					if ( $locked ) {
						esc_html_e( 'That wasn\'t done: saving, deleting, restoring and previewing are switched off while you look. Stop to make changes as yourself.', 'mnpr-client-portal' );
					} else {
						esc_html_e( 'Saving is switched off, so nothing you do here changes anything.', 'mnpr-client-portal' );
					}
					?>
				</span>
			</p>
			<a class="mp-btn mp-btn-small" href="<?php echo esc_url( self::$stop_url ); ?>"><?php esc_html_e( 'Stop', 'mnpr-client-portal' ); ?></a>
		</div>
		<?php
	}

	/**
	 * "See the portal as a client" link in the portal menu, for administrators.
	 *
	 * @param string $current Current screen key.
	 */
	public static function nav_link( $current ) {
		if ( self::is_viewing() || ! self::can_use() ) {
			return;
		}
		?>
		<a href="<?php echo esc_url( MNPRCP_Portal::url( 'view-as' ) ); ?>" class="<?php echo 'view-as' === $current ? 'is-current' : ''; ?>">
			<?php echo MNPRCP_Portal_View::icon( 'eye' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
			<span><?php esc_html_e( 'See as a client', 'mnpr-client-portal' ); ?></span>
		</a>
		<?php
	}

	/**
	 * "See the portal as them" on the Users screen.
	 *
	 * @param string[] $actions Row actions.
	 * @param WP_User  $user    User.
	 * @return string[]
	 */
	public static function user_row_action( $actions, $user ) {
		if ( self::can_use() && self::is_viewable( $user ) ) {
			$actions['mnprcp_view_as'] = '<a href="' . esc_url( self::start_url( $user->ID ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'See the portal as them', 'mnpr-client-portal' ) . '</a>';
		}
		return $actions;
	}
}
