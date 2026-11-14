<?php
/**
 * Layout for login and password screens.
 *
 * @package MNPR_Client_Portal
 * @var array $d Template data.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$mnprcp_logo = MNPRCP_Portal_View::logo_url();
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
<body class="<?php echo esc_attr( MNPRCP_Portal_View::body_class( 'mp mp-auth mp-screen-' . $d['screen'], $d ) ); ?>">
<main class="mp-auth-wrap">
	<div class="mp-auth-brand">
		<?php if ( $mnprcp_logo ) : ?>
			<img src="<?php echo esc_url( $mnprcp_logo ); ?>" alt="<?php echo esc_attr( MNPRCP_Settings::portal_name() ); ?>" class="mp-auth-logo">
		<?php else : ?>
			<span class="mp-auth-name"><?php echo esc_html( MNPRCP_Settings::portal_name() ); ?></span>
		<?php endif; ?>
	</div>
	<div class="mp-card mp-auth-card">
		<?php MNPRCP_Portal_View::part( $d['screen'], $d ); ?>
	</div>
	<?php do_action( 'mnprcp_auth_after_card', $d ); ?>
	<p class="mp-auth-back"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">&larr; <?php esc_html_e( 'Back to the website', 'mnpr-client-portal' ); ?></a></p>
</main>
<?php do_action( 'mnprcp_portal_footer', $d ); ?>
<?php MNPRCP_Portal_View::footer_assets(); ?>
</body>
</html>
