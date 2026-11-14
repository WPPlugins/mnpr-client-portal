<?php
/**
 * Confirm deleting an entry.
 *
 * @package MNPR_Client_Portal
 * @var array $d Template data.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$mnprcp_section = $d['section'];
?>
<div class="mp-page-head">
	<p class="mp-crumb"><a href="<?php echo esc_url( MNPRCP_Portal::url( $mnprcp_section['key'] ) ); ?>">&larr; <?php echo esc_html( $mnprcp_section['label'] ); ?></a></p>
	<h1><?php echo esc_html( $d['title'] ); ?></h1>
</div>
<?php if ( $d['error'] ) : ?>
	<div class="mp-alert mp-alert-error" role="alert"><?php echo esc_html( $d['error'] ); ?></div>
<?php endif; ?>
<div class="mp-card mp-confirm">
	<p>
		<?php
		/* translators: %s: item title. */
		echo esc_html( sprintf( __( 'Delete "%s"? It will be removed from the website.', 'mnpr-client-portal' ), $d['post']->post_title ) );
		?>
	</p>
	<form method="post" action="<?php echo esc_url( MNPRCP_Portal::url( $mnprcp_section['key'] . '/' . $d['post']->ID . '/delete' ) ); ?>" class="mp-actions">
		<?php MNPRCP_Portal_View::nonce( 'mnprcp_delete_' . $d['post']->ID ); ?>
		<button type="submit" class="mp-btn mp-btn-danger"><?php esc_html_e( 'Yes, delete it', 'mnpr-client-portal' ); ?></button>
		<a href="<?php echo esc_url( MNPRCP_Portal::url( $mnprcp_section['key'] . '/' . $d['post']->ID ) ); ?>" class="mp-btn"><?php esc_html_e( 'No, keep it', 'mnpr-client-portal' ); ?></a>
	</form>
</div>
