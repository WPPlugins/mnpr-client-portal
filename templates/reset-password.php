<?php
/**
 * Choose a new password.
 *
 * @package MNPR_Client_Portal
 * @var array $d Template data.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<?php if ( $d['expired'] ) : ?>
	<h1 class="mp-auth-title"><?php esc_html_e( 'That link has expired', 'mnpr-client-portal' ); ?></h1>
	<p class="mp-muted"><?php esc_html_e( 'Password links only work once and for a limited time. Ask for a new one below.', 'mnpr-client-portal' ); ?></p>
	<a class="mp-btn mp-btn-primary mp-btn-block" href="<?php echo esc_url( MNPRCP_Portal::url( 'lost-password' ) ); ?>"><?php esc_html_e( 'Get a new link', 'mnpr-client-portal' ); ?></a>
<?php else : ?>
	<h1 class="mp-auth-title"><?php esc_html_e( 'Choose a new password', 'mnpr-client-portal' ); ?></h1>
	<?php if ( ! empty( $d['error'] ) ) : ?>
		<div class="mp-alert mp-alert-error" role="alert"><?php echo esc_html( $d['error'] ); ?></div>
	<?php endif; ?>
	<form method="post" action="
	<?php
	echo esc_url(
		MNPRCP_Portal::url(
			'reset-password',
			array(
				'key'   => $d['key'],
				'login' => rawurlencode( $d['login'] ),
			)
		)
	);
	?>
								" class="mp-form">
		<?php MNPRCP_Portal_View::nonce( 'mnprcp_reset_' . $d['user_id'] ); ?>
		<div class="mp-field">
			<label for="mp-pass1"><?php esc_html_e( 'New password', 'mnpr-client-portal' ); ?></label>
			<div class="mp-password">
				<input type="password" id="mp-pass1" name="pass1" autocomplete="new-password" minlength="8" required autofocus>
				<button type="button" class="mp-password-toggle" data-target="mp-pass1"><?php esc_html_e( 'Show', 'mnpr-client-portal' ); ?></button>
			</div>
			<p class="mp-help"><?php esc_html_e( 'At least 8 characters.', 'mnpr-client-portal' ); ?></p>
		</div>
		<div class="mp-field">
			<label for="mp-pass2"><?php esc_html_e( 'Type it again', 'mnpr-client-portal' ); ?></label>
			<input type="password" id="mp-pass2" name="pass2" autocomplete="new-password" minlength="8" required>
		</div>
		<button type="submit" class="mp-btn mp-btn-primary mp-btn-block"><?php esc_html_e( 'Save new password', 'mnpr-client-portal' ); ?></button>
	</form>
<?php endif; ?>
