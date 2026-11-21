<?php
/**
 * Client Portal → Go Pro: a short page about the Pro add-on.
 *
 * Shown only while Pro isn't active. The only other mention is one small
 * notice on the Content screen, which stays hidden once dismissed.
 *
 * @package MNPR_Client_Portal
 * @since   1.2.1
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Go Pro screen.
 */
class MNPRCP_Admin_Pro {

	const PAGE = 'mnprcp-go-pro';
	const URL  = 'https://mnprweb.co.uk/plugins/client-portal/#pricing';

	/**
	 * Hook in.
	 */
	public static function init() {
		// After every other screen (Pro and other add-ons included), so it's last.
		add_action( 'mnprcp_admin_menu', array( __CLASS__, 'menu' ), 999 );
		add_action( 'admin_post_mnprcp_dismiss_pro', array( __CLASS__, 'dismiss' ) );
	}

	/**
	 * Whether to mention Pro at all (not active, not hidden with the filter).
	 *
	 * @return bool
	 */
	private static function show() {
		/** This filter is documented in includes/admin/class-mnprcp-admin-pro.php */
		return ! self::pro_active() && apply_filters( 'mnprcp_show_go_pro', true );
	}

	/**
	 * One small, dismissible notice on the Content screen.
	 *
	 * @since 1.4.0
	 */
	public static function notice() {
		if ( ! self::show() || get_user_meta( get_current_user_id(), 'mnprcp_pro_notice_dismissed', true ) ) {
			return;
		}
		$dismiss = wp_nonce_url( admin_url( 'admin-post.php?action=mnprcp_dismiss_pro' ), 'mnprcp_dismiss_pro' );
		?>
		<div class="mn-card mnprcp-pro-notice">
			<span class="dashicons dashicons-star-filled" aria-hidden="true"></span>
			<p><strong><?php esc_html_e( 'Pro adds more for your clients.', 'mnpr-client-portal' ); ?></strong> <?php esc_html_e( 'Simple WooCommerce management, ready-made setups, portal admins and white label.', 'mnpr-client-portal' ); ?></p>
			<a class="mn-btn mn-btn-outline mn-btn-sm" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::PAGE ) ); ?>"><?php esc_html_e( 'See what\'s in Pro', 'mnpr-client-portal' ); ?></a>
			<a class="mn-icon-btn mnprcp-pro-dismiss" href="<?php echo esc_url( $dismiss ); ?>" aria-label="<?php esc_attr_e( 'Dismiss', 'mnpr-client-portal' ); ?>"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></a>
		</div>
		<?php
	}

	/**
	 * Hide the notice for this user.
	 *
	 * @since 1.4.0
	 */
	public static function dismiss() {
		if ( ! current_user_can( MNPRCP_Admin::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'mnpr-client-portal' ), 403 );
		}
		check_admin_referer( 'mnprcp_dismiss_pro' );
		update_user_meta( get_current_user_id(), 'mnprcp_pro_notice_dismissed', 1 );
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=' . MNPRCP_Admin_Setup::PAGE ) );
		exit;
	}

	/**
	 * Whether the Pro add-on is active.
	 *
	 * @return bool
	 */
	public static function pro_active() {
		return defined( 'MNPRCP_PRO_VERSION' );
	}

	/**
	 * Add the menu item while Pro isn't active.
	 *
	 * @param string $parent_slug Parent menu slug.
	 */
	public static function menu( $parent_slug ) {
		if ( self::pro_active() ) {
			return;
		}
		/**
		 * Filters whether the Go Pro screen is shown. Return false to hide it,
		 * for example on client sites.
		 *
		 * @since 1.2.1
		 *
		 * @param bool $show Whether to show it.
		 */
		if ( ! apply_filters( 'mnprcp_show_go_pro', true ) ) {
			return;
		}
		$hook = add_submenu_page(
			$parent_slug,
			__( 'MNPR Client Portal Pro', 'mnpr-client-portal' ),
			__( 'Go Pro', 'mnpr-client-portal' ),
			MNPRCP_Admin::CAP,
			self::PAGE,
			array( __CLASS__, 'render' )
		);
		MNPRCP_Admin::register_screen( $hook );
	}

	/**
	 * Render the screen.
	 */
	public static function render() {
		if ( ! current_user_can( MNPRCP_Admin::CAP ) ) {
			return;
		}
		$features = array(
			array( __( 'Simple WooCommerce management.', 'mnpr-client-portal' ), __( 'Your client runs the online store from the portal: products, stock, sales, discount codes and orders, without WooCommerce\'s admin screens. Normally a plugin on its own, included in Pro.', 'mnpr-client-portal' ), 'cart' ),
			array( __( 'Ready-made setups.', 'mnpr-client-portal' ), __( 'Industry presets for restaurants, yoga and Pilates studios, cleaning companies and more, plus your own saved setups to reuse on other sites.', 'mnpr-client-portal' ), 'screenoptions' ),
			array( __( 'Portal admins.', 'mnpr-client-portal' ), __( 'Let a trusted client add and remove their own team\'s logins.', 'mnpr-client-portal' ), 'groups' ),
			array( __( 'White label.', 'mnpr-client-portal' ), __( 'The portal carries your agency\'s name, help details and login design rather than ours.', 'mnpr-client-portal' ), 'tag' ),
			array( __( 'Page builder dynamic data.', 'mnpr-client-portal' ), __( 'Portal fields in Breakdance, Elementor, Bricks, Divi and Beaver Builder.', 'mnpr-client-portal' ), 'layout' ),
			array( __( 'AI agent support for Pro features.', 'mnpr-client-portal' ), __( 'Agents can manage logins, presets, white labelling and the online store too.', 'mnpr-client-portal' ), 'superhero-alt' ),
			array( __( 'Priority support.', 'mnpr-client-portal' ), __( 'Pro customers go to the top of the queue.', 'mnpr-client-portal' ), 'sos' ),
		);
		?>
		<div class="wrap mnprcp-wrap mnprcp-go-pro">
			<?php MNPRCP_Admin::header( __( 'MNPR Client Portal Pro', 'mnpr-client-portal' ) ); ?>
			<p class="mnprcp-lead"><?php esc_html_e( 'The core plugin is fully featured and always will be. Pro is for agencies and for sites that need a bit more.', 'mnpr-client-portal' ); ?></p>

			<div class="mnprcp-card">
				<h2><?php esc_html_e( 'What Pro adds', 'mnpr-client-portal' ); ?></h2>
				<ul class="mnprcp-pro-list">
					<?php foreach ( $features as $f ) : ?>
						<li>
							<span class="dashicons dashicons-<?php echo esc_attr( $f[2] ); ?>" aria-hidden="true"></span>
							<span><strong><?php echo esc_html( $f[0] ); ?></strong> <?php echo esc_html( $f[1] ); ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>

			<div class="mnprcp-card mnprcp-pro-buy">
				<p class="mnprcp-pro-price"><?php esc_html_e( 'From £45 a year for a single site, including VAT. Agency (up to 25 sites) £149, Unlimited £179.', 'mnpr-client-portal' ); ?></p>
				<p><a class="button button-primary button-hero" href="<?php echo esc_url( self::URL ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'See Pro prices and buy', 'mnpr-client-portal' ); ?> <span class="dashicons dashicons-external" aria-hidden="true"></span><span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'mnpr-client-portal' ); ?></span></a></p>
				<p class="description"><?php esc_html_e( 'Pro is a separate add-on plugin. Install it alongside the core plugin and everything you\'ve set up stays as it is.', 'mnpr-client-portal' ); ?></p>
			</div>
		</div>
		<?php
	}
}
