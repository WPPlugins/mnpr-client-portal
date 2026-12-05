<?php
/**
 * Tools screen: see the current setup, export it and import one.
 *
 * The full setup screens come later; this covers export/import from day one.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tools screen.
 */
class MNPRCP_Admin_Tools {

	const PAGE = 'mnprcp-tools';

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'admin_post_mnprcp_export', array( __CLASS__, 'handle_export' ) );
		add_action( 'admin_post_mnprcp_import', array( __CLASS__, 'handle_import' ) );
		add_action( 'admin_post_mnprcp_save_tools', array( __CLASS__, 'handle_options' ) );
	}

	/**
	 * Download the current setup as a JSON file.
	 */
	public static function handle_export() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'mnpr-client-portal' ), 403 );
		}
		check_admin_referer( 'mnprcp_export' );

		$filename = 'client-portal-setup-' . sanitize_file_name( wp_parse_url( home_url(), PHP_URL_HOST ) ) . '-' . gmdate( 'Y-m-d' ) . '.json';
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		echo MNPRCP_IO::export_json(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON download.
		exit;
	}

	/**
	 * Import a setup from an uploaded file or pasted JSON.
	 */
	public static function handle_import() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'mnpr-client-portal' ), 403 );
		}
		check_admin_referer( 'mnprcp_import' );

		$json    = '';
		$too_big = false;
		if ( ! empty( $_FILES['mnprcp_file']['tmp_name'] ) && is_uploaded_file( $_FILES['mnprcp_file']['tmp_name'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			// A setup file is a few kilobytes; refuse anything over 1 MB.
			if ( filesize( $_FILES['mnprcp_file']['tmp_name'] ) > MB_IN_BYTES ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
				$too_big = true;
			} else {
				$json = (string) file_get_contents( $_FILES['mnprcp_file']['tmp_name'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput, WordPress.WP.AlternativeFunctions -- Local uploaded file; decoded and sanitised in MNPRCP_IO::parse().
			}
		} elseif ( isset( $_POST['mnprcp_json'] ) ) {
			$json = (string) wp_unslash( $_POST['mnprcp_json'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON: decoded and every value sanitised in MNPRCP_IO::parse() before use.
		}

		if ( $too_big ) {
			$result = array(
				'ok'     => false,
				'errors' => array( __( 'That file is too big to be a setup file.', 'mnpr-client-portal' ) ),
			);
		} elseif ( '' === trim( $json ) ) {
			$result = array(
				'ok'     => false,
				'errors' => array( __( 'Choose a setup file or paste a setup first.', 'mnpr-client-portal' ) ),
			);
		} else {
			$result = MNPRCP_IO::import( $json );
		}

		set_transient( 'mnprcp_tools_notice_' . get_current_user_id(), $result['ok'] ? array( 'ok' => true ) : array( 'errors' => $result['errors'] ), 60 );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE ) );
		exit;
	}

	/**
	 * Render the page.
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$config = MNPRCP_Config::get();
		$notice = get_transient( 'mnprcp_tools_notice_' . get_current_user_id() );
		delete_transient( 'mnprcp_tools_notice_' . get_current_user_id() );
		?>
		<div class="wrap mnprcp-wrap">
			<?php MNPRCP_Admin::header( __( 'Tools', 'mnpr-client-portal' ) ); ?>
			<?php MNPRCP_Admin::show_flash(); ?>

			<?php if ( is_array( $notice ) && ! empty( $notice['ok'] ) ) : ?>
				<div class="notice notice-success"><p><?php esc_html_e( 'Setup imported. Existing content has been kept.', 'mnpr-client-portal' ); ?></p></div>
			<?php elseif ( is_array( $notice ) && ! empty( $notice['errors'] ) ) : ?>
				<div class="notice notice-error">
					<p><strong><?php esc_html_e( 'Nothing was imported. Please fix the following:', 'mnpr-client-portal' ); ?></strong></p>
					<ul style="list-style:disc;padding-left:20px">
						<?php foreach ( $notice['errors'] as $error ) : ?>
							<li><?php echo esc_html( $error ); ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>

			<?php
			/**
			 * Print a section at the top of the Tools screen (Pro puts its licence here).
			 *
			 * @since 1.4.0
			 */
			do_action( 'mnprcp_tools_top' );
			?>

			<h2><?php esc_html_e( 'Current setup', 'mnpr-client-portal' ); ?></h2>
			<?php if ( empty( $config['sections'] ) && empty( $config['pages'] ) && empty( $config['site_details']['fields'] ) ) : ?>
				<p><?php esc_html_e( 'Nothing set up yet. Import a setup below to get started.', 'mnpr-client-portal' ); ?></p>
			<?php else : ?>
				<table class="widefat striped" style="max-width:900px">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Name', 'mnpr-client-portal' ); ?></th>
							<th><?php esc_html_e( 'Kind', 'mnpr-client-portal' ); ?></th>
							<th><?php esc_html_e( 'Fields', 'mnpr-client-portal' ); ?></th>
							<th><?php esc_html_e( 'Status', 'mnpr-client-portal' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $config['pages'] as $page ) : ?>
							<tr>
								<td><strong><?php echo esc_html( $page['label'] ); ?></strong></td>
								<td><?php esc_html_e( 'Page', 'mnpr-client-portal' ); ?> <code><?php echo esc_html( $page['key'] ); ?></code></td>
								<td><?php echo esc_html( self::field_summary( $page['fields'] ) ); ?></td>
								<td><?php echo $page['enabled'] ? esc_html__( 'On', 'mnpr-client-portal' ) : esc_html__( 'Off', 'mnpr-client-portal' ); ?></td>
							</tr>
						<?php endforeach; ?>
						<?php foreach ( $config['sections'] as $section ) : ?>
							<tr>
								<td><strong><?php echo esc_html( $section['label'] ); ?></strong></td>
								<td><?php esc_html_e( 'List', 'mnpr-client-portal' ); ?> <code><?php echo esc_html( $section['post_type'] ); ?></code><?php echo 'existing' === $section['source'] ? ' ' . esc_html__( '(existing)', 'mnpr-client-portal' ) : ''; ?></td>
								<td><?php echo esc_html( self::field_summary( $section['fields'] ) ); ?></td>
								<td><?php echo $section['enabled'] ? esc_html__( 'On', 'mnpr-client-portal' ) : esc_html__( 'Off', 'mnpr-client-portal' ); ?></td>
							</tr>
						<?php endforeach; ?>
						<tr>
							<td><strong><?php echo esc_html( $config['site_details']['label'] ); ?></strong></td>
							<td><?php esc_html_e( 'Business details', 'mnpr-client-portal' ); ?></td>
							<td><?php echo esc_html( self::field_summary( $config['site_details']['fields'] ) ); ?></td>
							<td><?php esc_html_e( 'On', 'mnpr-client-portal' ); ?></td>
						</tr>
					</tbody>
				</table>
			<?php endif; ?>

			<h2 style="margin-top:2em"><?php esc_html_e( 'Export', 'mnpr-client-portal' ); ?></h2>
			<p><?php esc_html_e( 'Download this site\'s setup (pages, lists and fields, not content) to use on another site.', 'mnpr-client-portal' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="mnprcp_export">
				<?php wp_nonce_field( 'mnprcp_export' ); ?>
				<?php submit_button( __( 'Download setup', 'mnpr-client-portal' ), 'secondary', 'submit', false ); ?>
			</form>

			<h2 style="margin-top:2em"><?php esc_html_e( 'Import', 'mnpr-client-portal' ); ?></h2>
			<p><?php esc_html_e( 'Importing replaces the current setup. Existing content is kept: fields that are no longer in the setup stop showing, and come back if you add them again.', 'mnpr-client-portal' ); ?></p>
			<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="mnprcp_import">
				<?php wp_nonce_field( 'mnprcp_import' ); ?>
				<p>
					<label for="mnprcp_file"><?php esc_html_e( 'Setup file', 'mnpr-client-portal' ); ?></label><br>
					<input type="file" id="mnprcp_file" name="mnprcp_file" accept=".json,application/json">
				</p>
				<p>
					<label for="mnprcp_json"><?php esc_html_e( 'Or paste a setup', 'mnpr-client-portal' ); ?></label><br>
					<textarea id="mnprcp_json" name="mnprcp_json" rows="10" class="large-text code" style="max-width:900px"></textarea>
				</p>
				<?php submit_button( __( 'Import setup', 'mnpr-client-portal' ), 'primary', 'submit', false ); ?>
			</form>

			<h2 style="margin-top:2em"><?php esc_html_e( 'When the plugin is deleted', 'mnpr-client-portal' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="mnprcp_save_tools">
				<?php wp_nonce_field( 'mnprcp_save_tools' ); ?>
				<label><input type="checkbox" name="delete_data" value="1"<?php checked( (bool) get_option( 'mnprcp_delete_data_on_uninstall' ) ); ?>> <?php esc_html_e( 'Also delete the portal setup, appearance settings, page content, Business details and version history', 'mnpr-client-portal' ); ?></label>
				<p class="description"><?php esc_html_e( 'Items added to lists (events, services and so on) are never deleted.', 'mnpr-client-portal' ); ?></p>
				<?php submit_button( __( 'Save', 'mnpr-client-portal' ), 'secondary', 'submit', false ); ?>
			</form>

			<?php MNPRCP_Admin_Display::reference(); ?>
		</div>
		<?php
	}

	/**
	 * Save the Tools options.
	 */
	public static function handle_options() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'mnpr-client-portal' ), 403 );
		}
		check_admin_referer( 'mnprcp_save_tools' );
		update_option( 'mnprcp_delete_data_on_uninstall', empty( $_POST['delete_data'] ) ? 0 : 1, false );
		MNPRCP_Admin::flash( 'success', __( 'Saved.', 'mnpr-client-portal' ) );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE ) );
		exit;
	}

	/**
	 * Short description of a field list, e.g. "Date (date), Venue (text)".
	 *
	 * @param array $fields Field definitions.
	 * @return string
	 */
	private static function field_summary( array $fields ) {
		if ( ! $fields ) {
			return __( 'None', 'mnpr-client-portal' );
		}
		$parts = array();
		foreach ( $fields as $field ) {
			$parts[] = $field['label'] . ' (' . $field['type'] . ')';
		}
		return implode( ', ', $parts );
	}
}
