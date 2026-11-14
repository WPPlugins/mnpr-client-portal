<?php
/**
 * Login screen.
 *
 * @package MNPR_Client_Portal
 * @var array $d Template data.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$mnprcp_text = MNPRCP_Settings::get( 'login_text' );
?>
<h1 class="mp-auth-title"><?php esc_html_e( 'Log in', 'mnpr-client-portal' ); ?></h1>
<?php if ( '' !== $mnprcp_text ) : ?>
	<p class="mp-muted"><?php echo esc_html( $mnprcp_text ); ?></p>
<?php endif; ?>
<?php if ( ! empty( $d['notice'] ) ) : ?>
	<div class="mp-alert mp-alert-success" role="status"><?php echo esc_html( $d['notice'] ); ?></div>
<?php endif; ?>
<?php if ( ! empty( $d['error'] ) ) : ?>
	<div class="mp-alert mp-alert-error" role="alert"><?php echo esc_html( $d['error'] ); ?></div>
<?php endif; ?>
<form method="post" action="<?php echo esc_url( MNPRCP_Portal::url( 'login' ) ); ?>" class="mp-form">
	<?php MNPRCP_Portal_View::nonce( 'mnprcp_login' ); ?>
	<input type="hidden" name="redirect_to" value="<?php echo esc_attr( $d['redirect'] ); ?>">
	<div class="mp-field">
		<label for="mp-log"><?php esc_html_e( 'Email address or username', 'mnpr-client-portal' ); ?></label>
		<input type="text" id="mp-log" name="log" value="<?php echo esc_attr( $d['login'] ); ?>" autocomplete="username" required autofocus>
	</div>
	<div class="mp-field">
		<label for="mp-pwd"><?php esc_html_e( 'Password', 'mnpr-client-portal' ); ?></label>
		<div class="mp-password">
			<input type="password" id="mp-pwd" name="pwd" autocomplete="current-password" required>
			<button type="button" class="mp-password-toggle" data-target="mp-pwd"><?php esc_html_e( 'Show', 'mnpr-client-portal' ); ?></button>
		</div>
	</div>
	<label class="mp-check"><input type="checkbox" name="rememberme" value="1"> <?php esc_html_e( 'Keep me logged in', 'mnpr-client-portal' ); ?></label>
	<button type="submit" class="mp-btn mp-btn-primary mp-btn-block"><?php esc_html_e( 'Log in', 'mnpr-client-portal' ); ?></button>
</form>
<p class="mp-auth-link"><a href="<?php echo esc_url( MNPRCP_Portal::url( 'lost-password' ) ); ?>"><?php esc_html_e( 'Forgotten your password?', 'mnpr-client-portal' ); ?></a></p>
