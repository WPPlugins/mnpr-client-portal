<?php
/**
 * Shown to logged-in users without portal access.
 *
 * @package MNPR_Client_Portal
 * @var array $d Template data.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<h1 class="mp-auth-title"><?php esc_html_e( 'No access', 'mnpr-client-portal' ); ?></h1>
<p class="mp-muted"><?php esc_html_e( 'Your account doesn\'t have access to this portal. If you think it should, contact the person who set up your account.', 'mnpr-client-portal' ); ?></p>
<form method="post" action="<?php echo esc_url( MNPRCP_Portal::url( 'logout' ) ); ?>">
	<?php MNPRCP_Portal_View::nonce( 'mnprcp_logout' ); ?>
	<button type="submit" class="mp-btn mp-btn-block"><?php esc_html_e( 'Log out', 'mnpr-client-portal' ); ?></button>
</form>
