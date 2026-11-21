<?php
/**
 * Business details form (stored as "site details"), in small cards: one for
 * the simple fields, and one for each group, repeater or gallery.
 *
 * @package MNPR_Client_Portal
 * @var array $d Template data.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$mnprcp_errors = $d['errors'];
?>
<div class="mp-page-head">
	<h1><?php echo esc_html( $d['title'] ); ?></h1>
</div>
<?php if ( $d['notice'] ) : ?>
	<div class="mp-alert mp-alert-success mp-toast" role="status"><?php echo esc_html( $d['notice'] ); ?></div>
<?php endif; ?>
<?php if ( $mnprcp_errors ) : ?>
	<div class="mp-alert mp-alert-error" role="alert">
		<?php echo esc_html( isset( $mnprcp_errors['_form'] ) ? implode( ' ', $mnprcp_errors['_form'] ) : __( 'Nothing was saved yet. Please check the highlighted fields.', 'mnpr-client-portal' ) ); ?>
	</div>
<?php endif; ?>
<form method="post" action="<?php echo esc_url( MNPRCP_Portal::url( 'site-details' ) ); ?>" enctype="multipart/form-data" class="mp-form" data-mp-form novalidate>
	<?php MNPRCP_Portal_View::nonce( 'mnprcp_site_details' ); ?>
	<?php
	$mnprcp_cards = array();
	$mnprcp_plain = array();
	foreach ( $d['fields'] as $mnprcp_field ) {
		if ( in_array( $mnprcp_field['type'], array( 'group', 'repeater', 'gallery' ), true ) ) {
			if ( $mnprcp_plain ) {
				$mnprcp_cards[] = $mnprcp_plain;
				$mnprcp_plain   = array();
			}
			$mnprcp_cards[] = array( $mnprcp_field );
		} else {
			$mnprcp_plain[] = $mnprcp_field;
		}
	}
	if ( $mnprcp_plain ) {
		$mnprcp_cards[] = $mnprcp_plain;
	}
	?>
	<div class="mp-cards">
		<?php foreach ( $mnprcp_cards as $mnprcp_card ) : ?>
			<?php $mnprcp_single = 1 === count( $mnprcp_card ) && in_array( $mnprcp_card[0]['type'], array( 'group', 'repeater', 'gallery' ), true ); ?>
			<div class="mp-card<?php echo $mnprcp_single ? ' mp-card-set mp-card-' . esc_attr( $mnprcp_card[0]['type'] ) : ''; ?>">
				<?php MNPRCP_Form::fields( $mnprcp_card, $d['values'], array_diff_key( $mnprcp_errors, array( '_form' => 1 ) ) ); ?>
			</div>
		<?php endforeach; ?>
	</div>
	<div class="mp-actions mp-actions-sticky">
		<button type="submit" class="mp-btn mp-btn-primary"><?php esc_html_e( 'Save changes', 'mnpr-client-portal' ); ?></button>
	</div>
</form>
