<?php
/**
 * History: earlier versions of a page, list item or Business details.
 *
 * @package MNPR_Client_Portal
 * @since   1.5.0
 * @var array $d Template data.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$mnprcp_format = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
?>
<div class="mp-page-head">
	<p class="mp-crumb"><a href="<?php echo esc_url( $d['back'] ); ?>">&larr; <?php esc_html_e( 'Back', 'mnpr-client-portal' ); ?></a></p>
	<h1><?php echo esc_html( $d['title'] ); ?></h1>
	<p class="mp-muted">
		<?php
		/* translators: %d: number of versions kept, e.g. 10. */
		echo esc_html( sprintf( __( 'Every save is kept here, up to the last %d versions. Restoring an earlier version saves it as a new one, so you can always go back again.', 'mnpr-client-portal' ), $d['keep'] ) );
		?>
	</p>
</div>

<?php if ( $d['errors'] ) : ?>
	<div class="mp-alert mp-alert-error" role="alert"><?php echo esc_html( implode( ' ', $d['errors'] ) ); ?></div>
<?php endif; ?>

<?php if ( ! $d['versions'] ) : ?>
	<div class="mp-card mp-empty">
		<p><?php esc_html_e( 'No earlier versions yet. They\'ll appear here each time changes are saved.', 'mnpr-client-portal' ); ?></p>
	</div>
<?php else : ?>
	<ol class="mp-card mp-history">
		<?php foreach ( $d['versions'] as $mnprcp_v ) : ?>
			<li class="mp-history-item">
				<div class="mp-history-row">
					<div class="mp-history-text">
						<span class="mp-history-when">
							<?php
							/* translators: %s: time since the version was saved, e.g. "2 days". */
							echo esc_html( sprintf( __( '%s ago', 'mnpr-client-portal' ), human_time_diff( $mnprcp_v['created'], time() ) ) );
							?>
						</span>
						<span class="mp-history-meta"><?php echo esc_html( wp_date( $mnprcp_format, $mnprcp_v['created'] ) . ' · ' . MNPRCP_History::who( $mnprcp_v ) ); ?></span>
						<?php if ( $mnprcp_v['same'] ) : ?>
							<span class="mp-history-changed"><?php esc_html_e( 'Same as the current version', 'mnpr-client-portal' ); ?></span>
						<?php elseif ( ! $mnprcp_v['live'] ) : ?>
							<span class="mp-history-changed">
								<?php
								$mnprcp_labels = MNPRCP_Portal_History::changed_labels( $mnprcp_v['changed'], MNPRCP_Values::with_companions( $d['fields'] ) );
								if ( $mnprcp_labels ) {
									/* translators: %s: list of field names. */
									echo esc_html( sprintf( __( 'Different from now: %s', 'mnpr-client-portal' ), implode( ', ', $mnprcp_labels ) ) );
								}
								?>
							</span>
						<?php endif; ?>
					</div>
					<div class="mp-history-tags">
						<?php if ( $mnprcp_v['live'] ) : ?>
							<span class="mn-tag mn-tag-live"><?php esc_html_e( 'Current version', 'mnpr-client-portal' ); ?></span>
						<?php endif; ?>
						<?php if ( 'restored' === $mnprcp_v['note'] ) : ?>
							<span class="mn-tag"><?php esc_html_e( 'Restored', 'mnpr-client-portal' ); ?></span>
						<?php endif; ?>
					</div>
				</div>

				<details class="mp-history-view">
					<summary><?php esc_html_e( 'View this version', 'mnpr-client-portal' ); ?></summary>
					<div class="mp-history-body">
						<?php
						$mnprcp_data = $mnprcp_v['data'];
						$mnprcp_rows = '';
						if ( $d['section'] ) {
							if ( $d['section']['supports']['title'] && isset( $mnprcp_data['title'] ) && '' !== $mnprcp_data['title'] ) {
								$mnprcp_rows .= '<div class="mnprcp-dl-row"><dt>' . esc_html__( 'Title', 'mnpr-client-portal' ) . '</dt><dd>' . esc_html( $mnprcp_data['title'] ) . '</dd></div>';
							}
							if ( $d['section']['supports']['editor'] && ! empty( $mnprcp_data['content'] ) ) {
								$mnprcp_rows .= '<div class="mnprcp-dl-row"><dt>' . esc_html__( 'Description', 'mnpr-client-portal' ) . '</dt><dd>' . wp_kses_post( wpautop( $mnprcp_data['content'] ) ) . '</dd></div>';
							}
							if ( $d['section']['supports']['thumbnail'] && ! empty( $mnprcp_data['thumbnail'] ) ) {
								$mnprcp_rows .= '<div class="mnprcp-dl-row"><dt>' . esc_html__( 'Main image', 'mnpr-client-portal' ) . '</dt><dd>' . wp_get_attachment_image( (int) $mnprcp_data['thumbnail'], 'thumbnail' ) . '</dd></div>';
							}
						}
						$mnprcp_list = MNPRCP_Display::definition_list( $d['fields'], isset( $mnprcp_data['values'] ) ? (array) $mnprcp_data['values'] : array(), array( 'plain' => true ) );
						if ( $mnprcp_rows ) {
							$mnprcp_list = '<dl class="mnprcp-dl">' . $mnprcp_rows . ( $mnprcp_list ? preg_replace( '#^<dl class="mnprcp-dl">|</dl>$#', '', $mnprcp_list ) : '' ) . '</dl>';
						}
						echo $mnprcp_list ? $mnprcp_list : '<p class="mp-muted">' . esc_html__( 'Everything was empty in this version.', 'mnpr-client-portal' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts above and by MNPRCP_Display.
						?>
					</div>
				</details>

				<?php if ( ! $mnprcp_v['live'] && ! $mnprcp_v['same'] ) : ?>
					<details class="mp-history-restore">
						<summary class="mp-btn mp-btn-small"><?php esc_html_e( 'Restore', 'mnpr-client-portal' ); ?></summary>
						<form method="post" class="mp-history-confirm">
							<?php MNPRCP_Portal_View::nonce( $d['nonce'] ); ?>
							<input type="hidden" name="version" value="<?php echo esc_attr( $mnprcp_v['id'] ); ?>">
							<p><?php esc_html_e( 'This replaces the current version with this one. The current version stays in the history, so you can switch back.', 'mnpr-client-portal' ); ?></p>
							<button type="submit" class="mp-btn mp-btn-primary mp-btn-small"><?php esc_html_e( 'Yes, restore this version', 'mnpr-client-portal' ); ?></button>
						</form>
					</details>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ol>
<?php endif; ?>
