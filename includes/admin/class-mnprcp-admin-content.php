<?php
/**
 * Content tab: fill in a page's content, or Business details, from wp-admin.
 *
 * Designers often have the client's copy before the client logs in, so they can
 * paste it here. It uses the same form, checks and storage as the portal.
 *
 * @package MNPR_Client_Portal
 * @since   1.4.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Content editing in wp-admin.
 */
class MNPRCP_Admin_Content {

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'admin_post_mnprcp_save_content', array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	/**
	 * What's being edited, from ?edit=page:about or ?edit=site.
	 *
	 * @param string|null $raw Raw value (defaults to the request).
	 * @return array|null array( 'key' => 'page:about', 'label', 'fields', 'page' (or null), 'portal' URL ).
	 */
	public static function target( $raw = null ) {
		if ( null === $raw ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only: which screen to show.
			$raw = isset( $_GET['edit'] ) ? sanitize_text_field( wp_unslash( $_GET['edit'] ) ) : '';
		}
		$raw    = (string) $raw;
		$config = MNPRCP_Config::get();
		if ( 'site' === $raw ) {
			return array(
				'key'    => 'site',
				'label'  => $config['site_details']['label'],
				'fields' => $config['site_details']['fields'],
				'page'   => null,
				'portal' => MNPRCP_Portal::url( 'site-details' ),
			);
		}
		if ( 0 === strpos( $raw, 'page:' ) ) {
			$page = MNPRCP_Config::page( sanitize_key( substr( $raw, 5 ) ) );
			if ( $page ) {
				return array(
					'key'    => 'page:' . $page['key'],
					'label'  => $page['label'],
					'fields' => $page['fields'],
					'page'   => $page,
					'portal' => MNPRCP_Portal::url( $page['key'] ),
				);
			}
		}
		return null;
	}

	/**
	 * Current values for a target.
	 *
	 * @param array $target Target.
	 * @return array
	 */
	private static function values( array $target ) {
		$values = array();
		foreach ( MNPRCP_Values::with_companions( $target['fields'] ) as $field ) {
			$values[ $field['name'] ] = $target['page'] ? MNPRCP_Values::get_page( $target['page'], $field ) : MNPRCP_Values::get_site( $field );
		}
		return $values;
	}

	/**
	 * The portal's form styles and script, on this screen only.
	 *
	 * @param string $hook Screen hook.
	 */
	public static function assets( $hook ) {
		if ( 'toplevel_page_' . MNPRCP_Admin_Setup::PAGE !== $hook || ! self::target() ) {
			return;
		}
		wp_enqueue_style( 'mnprcp-portal-form', MNPRCP_URL . 'assets/portal.css', array( 'mnprcp-ui' ), MNPRCP_Admin::version( 'portal.css' ) );
		// In wp-admin the form uses the admin accent, not the client's.
		wp_add_inline_style( 'mnprcp-portal-form', ':root{--mp-accent:#4f46e5;--mp-accent-soft:#4f46e51a;}' );
		wp_enqueue_script( 'mnprcp-portal-form', MNPRCP_URL . 'assets/portal.js', array(), MNPRCP_Admin::version( 'portal.js' ), true );
		wp_add_inline_script( 'mnprcp-portal-form', 'window.mnprcpStrings=' . wp_json_encode( MNPRCP_Portal_View::script_strings() ) . ';', 'before' );
	}

	/**
	 * Key for values and errors kept after a failed save.
	 *
	 * @return string
	 */
	private static function draft_key() {
		return 'mnprcp_content_draft_' . get_current_user_id();
	}

	/**
	 * Render the screen.
	 */
	public static function render() {
		$target = self::target();
		if ( ! $target ) {
			return;
		}
		$values = self::values( $target );
		$errors = array();
		$draft  = get_transient( self::draft_key() );
		if ( is_array( $draft ) && isset( $draft['target'] ) && $draft['target'] === $target['key'] ) {
			$values = array_merge( $values, (array) $draft['values'] );
			$errors = (array) $draft['errors'];
		}
		delete_transient( self::draft_key() );
		$back = add_query_arg(
			array(
				'page'   => MNPRCP_Admin_Setup::PAGE,
				'select' => $target['page'] ? 'page:' . $target['page']['key'] : 'site',
				'tab'    => 'content',
			),
			admin_url( 'admin.php' )
		);
		?>
		<div class="wrap mnprcp-wrap mnprcp-ui mnprcp-content-screen">
			<div class="mn-head mnprcp-sticky-head">
				<div>
					<a class="mnprcp-crumb" href="<?php echo esc_url( $back ); ?>">&larr; <?php esc_html_e( 'Content', 'mnpr-client-portal' ); ?></a>
					<h1 class="mn-head-title"><?php echo esc_html( $target['label'] ); ?></h1>
					<p class="mn-head-desc"><?php esc_html_e( 'This is the same form your client sees in the portal. Anything you save shows on the site straight away.', 'mnpr-client-portal' ); ?></p>
				</div>
				<div class="mn-head-actions">
					<a class="mn-btn mn-btn-ghost" href="<?php echo esc_url( trailingslashit( $target['portal'] ) . 'history/' ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'History', 'mnpr-client-portal' ); ?> <span class="dashicons dashicons-external" aria-hidden="true"></span></a>
					<a class="mn-btn mn-btn-ghost" href="<?php echo esc_url( $target['portal'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open in the portal', 'mnpr-client-portal' ); ?> <span class="dashicons dashicons-external" aria-hidden="true"></span></a>
					<button type="submit" form="mnprcp-content-form" class="mn-btn mn-btn-primary"><?php esc_html_e( 'Save changes', 'mnpr-client-portal' ); ?></button>
				</div>
			</div>
			<hr class="wp-header-end">
			<?php MNPRCP_Admin::show_flash(); ?>
			<?php if ( MNPRCP_Drafts::get( $target['page'] ? 'page' : 'site', $target['page'] ? $target['page']['key'] : 'site' ) ) : ?>
				<div class="mn-notice mn-notice-warning">
					<p><?php esc_html_e( 'There are unpublished changes (a draft) for this in the portal. This form shows what\'s live. Saving here changes what\'s live and leaves the draft as it is, so publishing the draft later would replace what you save here.', 'mnpr-client-portal' ); ?>
					<a href="<?php echo esc_url( $target['portal'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'See the draft in the portal', 'mnpr-client-portal' ); ?></a></p>
				</div>
			<?php endif; ?>
			<?php if ( ! $target['fields'] ) : ?>
				<div class="mn-card">
					<p><?php esc_html_e( 'There are no fields to fill in yet. Add some on the Fields tab first.', 'mnpr-client-portal' ); ?></p>
					<p><a class="mn-btn mn-btn-outline" href="<?php echo esc_url( add_query_arg( 'tab', 'fields', $back ) ); ?>"><?php esc_html_e( 'Go to Fields', 'mnpr-client-portal' ); ?></a></p>
				</div>
			<?php else : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" id="mnprcp-content-form" class="mp mnprcp-content-form" data-mp-form novalidate>
					<input type="hidden" name="action" value="mnprcp_save_content">
					<input type="hidden" name="mnprcp_target" value="<?php echo esc_attr( $target['key'] ); ?>">
					<?php wp_nonce_field( 'mnprcp_save_content_' . $target['key'] ); ?>
					<div class="mp-card">
						<?php MNPRCP_Form::fields( $target['fields'], $values, $errors ); ?>
					</div>
					<p><button type="submit" class="mn-btn mn-btn-primary mn-btn-lg"><?php esc_html_e( 'Save changes', 'mnpr-client-portal' ); ?></button></p>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Save the content.
	 */
	public static function handle_save() {
		if ( ! current_user_can( MNPRCP_Admin::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'mnpr-client-portal' ), 403 );
		}
		$key    = isset( $_POST['mnprcp_target'] ) ? sanitize_text_field( wp_unslash( $_POST['mnprcp_target'] ) ) : '';
		$target = self::target( $key );
		if ( ! $target ) {
			wp_die( esc_html__( 'That page couldn\'t be found.', 'mnpr-client-portal' ), 404 );
		}
		check_admin_referer( 'mnprcp_save_content_' . $target['key'] );

		$fields  = $target['fields'];
		$current = self::values( $target );
		$errors  = array();
		MNPRCP_Values::allow_media_in( $fields, $current );

		$input = isset( $_POST['mnprcp'] ) && is_array( $_POST['mnprcp'] ) ? wp_unslash( $_POST['mnprcp'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Each value is sanitised by its field type in MNPRCP_Values::prepare().
		$files = isset( $_FILES['mnprcp_files'] ) ? MNPRCP_Uploads::tree( $_FILES['mnprcp_files'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		MNPRCP_Uploads::merge( $fields, $input, $files, 0, $errors );

		MNPRCP_Rich_Text::start( $current );
		try {
			$prepared = MNPRCP_Values::prepare( $fields, $input );
			foreach ( $prepared['errors'] as $name => $msgs ) {
				$errors[ $name ] = array_merge( isset( $errors[ $name ] ) ? $errors[ $name ] : array(), $msgs );
			}
			if ( ! $errors ) {
				if ( $target['page'] ) {
					MNPRCP_Values::save_page( $target['page'], $prepared['values'] );
				} else {
					MNPRCP_Values::save_site( $prepared['values'] );
				}
			}
		} finally {
			MNPRCP_Rich_Text::stop();
		}

		if ( $errors ) {
			set_transient(
				self::draft_key(),
				array(
					'target' => $target['key'],
					'values' => $prepared['values'],
					'errors' => $errors,
				),
				5 * MINUTE_IN_SECONDS
			);
			MNPRCP_Admin::flash( 'error', __( 'Nothing was saved yet. Please check the highlighted fields.', 'mnpr-client-portal' ) );
		} else {
			MNPRCP_Admin::flash( 'success', __( 'Saved. It\'s on the site now.', 'mnpr-client-portal' ) );
		}
		wp_safe_redirect(
			add_query_arg(
				array(
					'page' => MNPRCP_Admin_Setup::PAGE,
					'edit' => $target['key'],
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}
}
