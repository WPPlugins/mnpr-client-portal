<?php
/**
 * A page's form: content that appears once, such as the About page text.
 *
 * @package MNPR_Client_Portal
 * @since   1.4.0
 * @var array $d Template data.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$mnprcp_errors = $d['errors'];
?>
<div class="mp-page-head mp-page-head-row">
	<div>
		<h1><?php echo esc_html( $d['title'] ); ?></h1>
		<?php if ( $d['saved'] ) : ?>
			<p class="mp-muted">
				<?php
				/* translators: %s: time since the page was saved, such as "2 days". */
				echo esc_html( sprintf( __( 'Last saved %s ago', 'mnpr-client-portal' ), human_time_diff( $d['saved'], time() ) ) );
				?>
			</p>
		<?php endif; ?>
	</div>
		<a href="<?php echo esc_url( MNPRCP_Portal::url( $d['page']['key'] . '/history' ) ); ?>" class="mp-btn mp-btn-small mp-history-link"><?php echo MNPRCP_Portal_View::icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?> <?php esc_html_e( 'History', 'mnpr-client-portal' ); ?></a>
</div>
<?php if ( $d['notice'] ) : ?>
	<div class="mp-alert mp-alert-success mp-toast" role="status"><?php echo esc_html( $d['notice'] ); ?></div>
<?php endif; ?>
<?php if ( $mnprcp_errors ) : ?>
	<div class="mp-alert mp-alert-error" role="alert">
		<?php echo esc_html( isset( $mnprcp_errors['_form'] ) ? implode( ' ', $mnprcp_errors['_form'] ) : __( 'Nothing was saved yet. Please check the highlighted fields.', 'mnpr-client-portal' ) ); ?>
	</div>
<?php endif; ?>
<?php
if ( $d['draft'] ) {
	MNPRCP_Drafts::banner( $d['draft'], 'page', $d['page']['key'], MNPRCP_Portal::url( $d['page']['key'] ), 'mnprcp_page_' . $d['page']['key'] );
}
?>
<form method="post" action="<?php echo esc_url( MNPRCP_Portal::url( $d['page']['key'] ) ); ?>" enctype="multipart/form-data" class="mp-form" data-mp-form novalidate>
	<?php MNPRCP_Portal_View::nonce( 'mnprcp_page_' . $d['page']['key'] ); ?>
	<div class="mp-card">
		<?php MNPRCP_Form::fields( $d['fields'], $d['values'], array_diff_key( $mnprcp_errors, array( '_form' => 1 ) ) ); ?>
	</div>
	<div class="mp-actions mp-actions-sticky">
		<?php if ( ! empty( $d['approval'] ) ) : ?>
			<button type="submit" name="mnprcp_draft" value="submit" class="mp-btn mp-btn-primary"><?php esc_html_e( 'Send for approval', 'mnpr-client-portal' ); ?></button>
			<button type="submit" name="mnprcp_draft" value="save" class="mp-btn"><?php esc_html_e( 'Save as draft', 'mnpr-client-portal' ); ?></button>
			<span class="mp-actions-note"><?php esc_html_e( 'Changes here need approval before they go live. Visitors keep seeing the live version until then.', 'mnpr-client-portal' ); ?></span>
		<?php else : ?>
			<button type="submit" class="mp-btn mp-btn-primary"><?php esc_html_e( 'Publish changes', 'mnpr-client-portal' ); ?></button>
			<button type="submit" name="mnprcp_draft" value="save" class="mp-btn"><?php esc_html_e( 'Save as draft', 'mnpr-client-portal' ); ?></button>
			<span class="mp-actions-note"><?php esc_html_e( 'A draft isn\'t shown to visitors until you publish it. You can preview it on the website first.', 'mnpr-client-portal' ); ?></span>
		<?php endif; ?>
	</div>
</form>
