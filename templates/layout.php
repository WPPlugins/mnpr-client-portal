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
			<?php foreach ( mnprcp_get_sections() as $mnprcp_section ) : ?>
				<?php
				if ( ! MNPRCP_Roles::can_manage_section( $mnprcp_section ) ) {
					continue;
				}
				$mnprcp_is = 'section-' . $mnprcp_section['key'] === $mnprcp_current;
				?>
				<a href="<?php echo esc_url( MNPRCP_Portal::url( $mnprcp_section['key'] ) ); ?>" class="<?php echo $mnprcp_is ? 'is-current' : ''; ?>"<?php echo $mnprcp_is ? ' aria-current="page"' : ''; ?>>
					<?php echo MNPRCP_Portal_View::icon( $mnprcp_section['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
					<span><?php echo esc_html( $mnprcp_section['label'] ); ?></span>
				</a>
			<?php endforeach; ?>
			<?php if ( MNPRCP_Config::get()['site_details']['fields'] ) : ?>
				<a href="<?php echo esc_url( MNPRCP_Portal::url( 'site-details' ) ); ?>" class="<?php echo 'site-details' === $mnprcp_current ? 'is-current' : ''; ?>"<?php echo 'site-details' === $mnprcp_current ? ' aria-current="page"' : ''; ?>>
					<?php echo MNPRCP_Portal_View::icon( 'settings' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
					<span><?php echo esc_html( MNPRCP_Config::get()['site_details']['label'] ); ?></span>
				</a>
			<?php endif; ?>
			<?php
			/**
			 * Add links to the portal menu, e.g. with MNPRCP_Portal_View::nav_link().
			 *
			 * @since 1.1.0
			 *
			 * @param string $current Current menu item.
			 */
			do_action( 'mnprcp_portal_nav', $mnprcp_current );
			?>
		</nav>
		<div class="mp-sidebar-foot">
			<?php do_action( 'mnprcp_portal_sidebar_foot', $d ); ?>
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
		<main class="mp-main" id="mp-main">
			<?php MNPRCP_Portal_View::part( $d['screen'], $d ); ?>
		</main>
	</div>
</div>
<?php do_action( 'mnprcp_portal_footer', $d ); ?>
<?php MNPRCP_Portal_View::footer_assets(); ?>
</body>
</html>
