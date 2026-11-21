<?php
/**
 * My account.
 *
 * @package MNPR_Client_Portal
 * @var array $d Template data.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$mnprcp_err = $d['errors'];
?>
<div class="mp-page-head">
	<h1><?php esc_html_e( 'My account', 'mnpr-client-portal' ); ?></h1>
</div>

<?php if ( $d['saved'] ) : ?>
	<div class="mp-alert mp-alert-success mp-toast" role="status"><?php esc_html_e( 'Changes saved.', 'mnpr-client-portal' ); ?></div>
<?php endif; ?>
<?php if ( $mnprcp_err ) : ?>
	<div class="mp-alert mp-alert-error" role="alert"><?php echo esc_html( isset( $mnprcp_err['form'] ) ? $mnprcp_err['form'] : __( 'Nothing was saved. Please check the highlighted fields.', 'mnpr-client-portal' ) ); ?></div>
<?php endif; ?>

<form method="post" action="<?php echo esc_url( MNPRCP_Portal::url( 'account' ) ); ?>" class="mp-form mp-account" data-mp-form>
	<?php MNPRCP_Portal_View::nonce( 'mnprcp_account' ); ?>

	<div class="mp-card">
	<h2 class="mp-card-title"><?php esc_html_e( 'Your details', 'mnpr-client-portal' ); ?></h2>

	<?php
	$mnprcp_rows = array(
		'display_name' => array( __( 'Your name', 'mnpr-client-portal' ), 'text', 'name' ),
		'user_email'   => array( __( 'Email address', 'mnpr-client-portal' ), 'email', 'email' ),
	);
	foreach ( $mnprcp_rows as $mnprcp_key => $mnprcp_row ) :
		?>
		<div class="mp-field<?php echo isset( $mnprcp_err[ $mnprcp_key ] ) ? ' has-error' : ''; ?>">
			<label for="mp-<?php echo esc_attr( $mnprcp_key ); ?>"><?php echo esc_html( $mnprcp_row[0] ); ?></label>
			<input type="<?php echo esc_attr( $mnprcp_row[1] ); ?>" id="mp-<?php echo esc_attr( $mnprcp_key ); ?>" name="<?php echo esc_attr( $mnprcp_key ); ?>" value="<?php echo esc_attr( $d['values'][ $mnprcp_key ] ); ?>" autocomplete="<?php echo esc_attr( $mnprcp_row[2] ); ?>" required>
			<?php if ( isset( $mnprcp_err[ $mnprcp_key ] ) ) : ?>
				<p class="mp-error"><?php echo esc_html( $mnprcp_err[ $mnprcp_key ] ); ?></p>
			<?php endif; ?>
		</div>
	<?php endforeach; ?>
	</div>

	<div class="mp-card">
	<h2 class="mp-card-title"><?php esc_html_e( 'Password', 'mnpr-client-portal' ); ?></h2>
	<p class="mp-help"><?php esc_html_e( 'Leave these blank to keep your current password.', 'mnpr-client-portal' ); ?></p>
	<div class="mp-field<?php echo isset( $mnprcp_err['pass1'] ) ? ' has-error' : ''; ?>">
		<label for="mp-pass1"><?php esc_html_e( 'New password', 'mnpr-client-portal' ); ?></label>
		<div class="mp-password">
			<input type="password" id="mp-pass1" name="pass1" autocomplete="new-password">
			<button type="button" class="mp-password-toggle" data-target="mp-pass1"><?php esc_html_e( 'Show', 'mnpr-client-portal' ); ?></button>
		</div>
		<?php if ( isset( $mnprcp_err['pass1'] ) ) : ?>
			<p class="mp-error"><?php echo esc_html( $mnprcp_err['pass1'] ); ?></p>
		<?php endif; ?>
	</div>
	<div class="mp-field">
		<label for="mp-pass2"><?php esc_html_e( 'Type the new password again', 'mnpr-client-portal' ); ?></label>
		<input type="password" id="mp-pass2" name="pass2" autocomplete="new-password">
	</div>

	<div class="mp-field<?php echo isset( $mnprcp_err['current_pass'] ) ? ' has-error' : ''; ?>">
		<label for="mp-current-pass"><?php esc_html_e( 'Current password', 'mnpr-client-portal' ); ?></label>
		<input type="password" id="mp-current-pass" name="current_pass" autocomplete="current-password">
		<p class="mp-help"><?php esc_html_e( 'Only needed if you\'re changing your email address or password.', 'mnpr-client-portal' ); ?></p>
		<?php if ( isset( $mnprcp_err['current_pass'] ) ) : ?>
			<p class="mp-error"><?php echo esc_html( $mnprcp_err['current_pass'] ); ?></p>
		<?php endif; ?>
	</div>
	</div>

	<div class="mp-actions">
		<button type="submit" class="mp-btn mp-btn-primary"><?php esc_html_e( 'Save changes', 'mnpr-client-portal' ); ?></button>
	</div>
</form>
