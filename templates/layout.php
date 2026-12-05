<?php
/**
 * Main portal layout: navigation, header and the current screen.
 *
 * @package MNPR_Client_Portal
 * @var array $d Template data.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$mnprcp_logo    = MNPRCP_Portal_View::logo_url();
$mnprcp_current = isset( $d['nav'] ) ? $d['nav'] : $d['screen'];
$mnprcp_user    = wp_get_current_user();
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?php echo esc_html( $d['title'] . ' | ' . MNPRCP_Settings::portal_name() ); ?></title>
<?php MNPRCP_Portal_View::head_assets(); ?>
<?php do_action( 'mnprcp_portal_head', $d ); ?>
</head>
<body class="<?php echo esc_attr( MNPRCP_Portal_View::body_class( 'mp mp-app mp-screen-' . $d['screen'], $d ) ); ?>">
<a class="mp-skip" href="#mp-main"><?php esc_html_e( 'Skip to content', 'mnpr-client-portal' ); ?></a>
<div class="mp-shell">
	<aside class="mp-sidebar" id="mp-sidebar">
		<div class="mp-brand">
			<a href="<?php echo esc_url( MNPRCP_Portal::url() ); ?>">
				<?php if ( $mnprcp_logo ) : ?>
					<img src="<?php echo esc_url( $mnprcp_logo ); ?>" alt="<?php echo esc_attr( MNPRCP_Settings::portal_name() ); ?>">
				<?php else : ?>
					<?php echo esc_html( MNPRCP_Settings::portal_name() ); ?>
				<?php endif; ?>
			</a>
		</div>
		<nav class="mp-nav" aria-label="<?php esc_attr_e( 'Portal', 'mnpr-client-portal' ); ?>">
			<a href="<?php echo esc_url( MNPRCP_Portal::url() ); ?>" class="<?php echo 'dashboard' === $mnprcp_current ? 'is-current' : ''; ?>"<?php echo 'dashboard' === $mnprcp_current ? ' aria-current="page"' : ''; ?>>
				<?php echo MNPRCP_Portal_View::icon( 'dashboard' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
				<span><?php esc_html_e( 'Dashboard', 'mnpr-client-portal' ); ?></span>
			</a>
			<?php
			// Menu groups, in the same order as the dashboard: Pages, Lists, any
			// groups add-ons add (such as Pro's online store), then Settings.
			/** This filter is documented in templates/dashboard.php */
			$mnprcp_groups            = (array) apply_filters(
				'mnprcp_dashboard_groups',
				array(
					'pages'   => __( 'Pages', 'mnpr-client-portal' ),
					'content' => __( 'Lists', 'mnpr-client-portal' ),
				)
			);
			$mnprcp_groups['pages']   = __( 'Pages', 'mnpr-client-portal' );
			$mnprcp_groups['content'] = __( 'Lists', 'mnpr-client-portal' );
			unset( $mnprcp_groups['settings'] );
			$mnprcp_groups['settings'] = __( 'Settings', 'mnpr-client-portal' );

			$mnprcp_links = array_fill_keys( array_keys( $mnprcp_groups ), array() );
			foreach ( MNPRCP_Config::get()['pages'] as $mnprcp_page ) {
				if ( MNPRCP_Roles::can_manage_page( $mnprcp_page ) ) {
					$mnprcp_links['pages'][] = array( MNPRCP_Portal::url( $mnprcp_page['key'] ), $mnprcp_page['icon'], $mnprcp_page['label'], 'page-' . $mnprcp_page['key'] );
				}
			}
			foreach ( mnprcp_get_sections() as $mnprcp_section ) {
				if ( ! MNPRCP_Roles::can_manage_section( $mnprcp_section ) ) {
					continue;
				}
				/** This filter is documented in templates/dashboard.php */
				$mnprcp_g = (string) apply_filters( 'mnprcp_dashboard_group', 'content', $mnprcp_section );
				$mnprcp_g = isset( $mnprcp_links[ $mnprcp_g ] ) && 'pages' !== $mnprcp_g ? $mnprcp_g : 'content';

				$mnprcp_links[ $mnprcp_g ][] = array( MNPRCP_Portal::url( $mnprcp_section['key'] ), $mnprcp_section['icon'], $mnprcp_section['label'], 'section-' . $mnprcp_section['key'] );
			}
			if ( MNPRCP_Roles::can_manage_site_details() ) {
				$mnprcp_links['settings'][] = array( MNPRCP_Portal::url( 'site-details' ), 'home', MNPRCP_Config::get()['site_details']['label'], 'site-details' );
			}

			foreach ( $mnprcp_groups as $mnprcp_key => $mnprcp_label ) {
				ob_start();
				foreach ( $mnprcp_links[ $mnprcp_key ] as $mnprcp_link ) {
					MNPRCP_Portal_View::nav_link( $mnprcp_link[0], $mnprcp_link[1], $mnprcp_link[2], $mnprcp_link[3] === $mnprcp_current );
				}
				if ( 'content' === $mnprcp_key ) {
					/**
					 * Add links to the portal menu, after the lists.
					 * Prefer mnprcp_portal_nav_group to put links in a group.
					 *
					 * @since 1.1.0
					 *
					 * @param string $current Current menu item.
					 */
					do_action( 'mnprcp_portal_nav', $mnprcp_current );
				}
				/**
				 * Add links to one group of the portal menu, e.g. with MNPRCP_Portal_View::nav_link().
				 *
				 * @since 1.4.0
				 *
				 * @param string $group   Group key: "pages", "content", "settings" or one added with mnprcp_dashboard_groups.
				 * @param string $current Current menu item.
				 */
				do_action( 'mnprcp_portal_nav_group', $mnprcp_key, $mnprcp_current );
				$mnprcp_html = trim( (string) ob_get_clean() );
				if ( '' !== $mnprcp_html ) {
					echo '<p class="mp-nav-label">' . esc_html( $mnprcp_label ) . '</p>' . $mnprcp_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- links built and escaped by nav_link().
				}
			}
			?>
		</nav>
		<div class="mp-sidebar-foot">
			<?php do_action( 'mnprcp_portal_sidebar_foot', $d ); ?>
			<?php MNPRCP_View_As::nav_link( $mnprcp_current ); ?>
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener">
				<?php echo MNPRCP_Portal_View::icon( 'external' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
				<span><?php esc_html_e( 'View website', 'mnpr-client-portal' ); ?></span>
			</a>
			<a href="<?php echo esc_url( MNPRCP_Portal::url( 'account' ) ); ?>" class="<?php echo 'account' === $mnprcp_current ? 'is-current' : ''; ?>">
				<?php echo MNPRCP_Portal_View::icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
				<span><?php esc_html_e( 'My account', 'mnpr-client-portal' ); ?></span>
			</a>
			<form method="post" action="<?php echo esc_url( MNPRCP_Portal::url( 'logout' ) ); ?>">
				<?php MNPRCP_Portal_View::nonce( 'mnprcp_logout' ); ?>
				<button type="submit">
					<?php echo MNPRCP_Portal_View::icon( 'logout' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
					<span><?php esc_html_e( 'Log out', 'mnpr-client-portal' ); ?></span>
				</button>
			</form>
			<?php do_action( 'mnprcp_portal_sidebar_end', $d ); ?>
		</div>
	</aside>

	<div class="mp-main-wrap">
		<header class="mp-topbar">
			<button type="button" class="mp-menu-toggle" aria-controls="mp-sidebar" aria-expanded="false">
				<?php echo MNPRCP_Portal_View::icon( 'menu' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
				<span class="mp-sr"><?php esc_html_e( 'Menu', 'mnpr-client-portal' ); ?></span>
			</button>
			<span class="mp-topbar-name"><?php echo esc_html( MNPRCP_Settings::portal_name() ); ?></span>
			<span class="mp-topbar-user"><?php echo esc_html( $mnprcp_user->display_name ); ?></span>
		</header>
		<?php MNPRCP_View_As::bar(); ?>
		<main class="mp-main" id="mp-main">
			<?php MNPRCP_Portal_View::part( $d['screen'], $d ); ?>
		</main>
	</div>
</div>
<?php do_action( 'mnprcp_portal_footer', $d ); ?>
<?php MNPRCP_Portal_View::footer_assets(); ?>
</body>
</html>
