<?php
/**
 * Client Portal → Go Pro: a short page about the Pro add-on.
 *
 * Shown only while Pro isn't active. No notices or banners anywhere else.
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
