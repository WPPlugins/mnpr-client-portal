<?php
/**
 * Forgotten password screen.
 *
 * @package MNPR_Client_Portal
 * @var array $d Template data.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<h1 class="mp-auth-title"><?php esc_html_e( 'Reset your password', 'mnpr-client-portal' ); ?></h1>
<?php if ( $d['sent'] ) : ?>
	<div class="mp-alert mp-alert-success" role="status"><?php esc_html_e( 'If that matches an account, we\'ve emailed a link to choose a new password. Check your inbox (and spam folder).', 'mnpr-client-portal' ); ?></div>
<?php else : ?>
	<p class="mp-muted"><?php esc_html_e( 'Enter your email address or username and we\'ll email you a link to choose a new password.', 'mnpr-client-portal' ); ?></p>
	<?php if ( ! empty( $d['error'] ) ) : ?>
		<div class="mp-alert mp-alert-error" role="alert"><?php echo esc_html( $d['error'] ); ?></div>
	<?php endif; ?>
	<form method="post" action="<?php echo esc_url( MNPRCP_Portal::url( 'lost-password' ) ); ?>" class="mp-form">
		<?php MNPRCP_Portal_View::nonce( 'mnprcp_lost_password' ); ?>
		<div class="mp-field">
			<label for="mp-user-login"><?php esc_html_e( 'Email address or username', 'mnpr-client-portal' ); ?></label>
			<input type="text" id="mp-user-login" name="user_login" autocomplete="username" required autofocus>
		</div>
		<button type="submit" class="mp-btn mp-btn-primary mp-btn-block"><?php esc_html_e( 'Email me a link', 'mnpr-client-portal' ); ?></button>
	</form>
<?php endif; ?>
<p class="mp-auth-link"><a href="<?php echo esc_url( MNPRCP_Portal::url( 'login' ) ); ?>"><?php esc_html_e( 'Back to log in', 'mnpr-client-portal' ); ?></a></p>
