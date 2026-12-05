<?php
/**
 * See the portal as a client: choose a client login.
 *
 * @package MNPR_Client_Portal
 * @since   1.5.0
 * @var array $d Template data.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="mp-page-head">
	<h1><?php echo esc_html( $d['title'] ); ?></h1>
	<p class="mp-muted"><?php esc_html_e( 'Check what one of your clients sees when they log in: their menu, the pages and lists they can use, and only their own entries where a list is set that way. It\'s look-only: saving is switched off while you look, so nothing changes. You stay logged in as yourself.', 'mnpr-client-portal' ); ?></p>
</div>

<?php if ( $d['stopped'] ) : ?>
	<div class="mp-alert mp-alert-success mp-toast" role="status"><?php esc_html_e( 'You\'re back to seeing the portal as yourself.', 'mnpr-client-portal' ); ?></div>
<?php endif; ?>
<?php if ( $d['error'] ) : ?>
	<div class="mp-alert mp-alert-error" role="alert"><?php esc_html_e( 'That login can\'t be viewed as. Choose one of the client logins below.', 'mnpr-client-portal' ); ?></div>
<?php endif; ?>

<?php if ( ! $d['clients'] ) : ?>
	<div class="mp-card mp-empty">
		<p><strong><?php esc_html_e( 'There are no client logins yet', 'mnpr-client-portal' ); ?></strong></p>
		<p class="mp-muted">
			<?php
			if ( class_exists( 'MNPRCP_Pro_Logins' ) ) {
				esc_html_e( 'Add one on the Logins screen in the portal, or in wp-admin under Users with the "Portal user" role. Then come back here.', 'mnpr-client-portal' );
			} else {
				esc_html_e( 'Add one in wp-admin under Users > Add New, with the "Portal user" role. Then come back here.', 'mnpr-client-portal' );
			}
			?>
		</p>
		<?php if ( current_user_can( 'create_users' ) ) : ?>
			<p><a class="mp-btn" href="<?php echo esc_url( admin_url( 'user-new.php' ) ); ?>"><?php esc_html_e( 'Add a portal user', 'mnpr-client-portal' ); ?></a></p>
		<?php endif; ?>
	</div>
<?php else : ?>
	<ul class="mp-list mp-card mp-viewas-list">
		<?php foreach ( $d['clients'] as $mnprcp_client ) : ?>
			<li class="mp-list-item">
				<span class="mp-list-main">
					<span class="mp-list-text">
						<span class="mp-list-title"><?php echo esc_html( $mnprcp_client->display_name ); ?></span>
						<span class="mp-list-meta"><?php echo esc_html( $mnprcp_client->user_email ); ?></span>
					</span>
				</span>
				<a class="mp-btn mp-btn-small" href="<?php echo esc_url( MNPRCP_View_As::start_url( $mnprcp_client->ID ) ); ?>">
					<?php
					/* translators: %s: the client's first name or display name. */
					echo esc_html( sprintf( __( 'See the portal as %s', 'mnpr-client-portal' ), '' !== $mnprcp_client->first_name ? $mnprcp_client->first_name : $mnprcp_client->display_name ) );
					?>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
<?php endif; ?>
