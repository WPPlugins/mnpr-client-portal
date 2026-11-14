<?php
/**
 * Coming soon screen (Client Portal → Coming soon).
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Coming soon settings.
 */
class MNPRCP_Admin_Coming_Soon {

	const PAGE = 'mnprcp-coming-soon';

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'admin_post_mnprcp_save_coming_soon', array( __CLASS__, 'save' ) );
		add_action( 'admin_post_mnprcp_coming_soon_key', array( __CLASS__, 'new_key' ) );
	}

	/**
	 * Save.
	 */
	public static function save() {
		if ( ! current_user_can( MNPRCP_Admin::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'mnpr-client-portal' ), 403 );
		}
		check_admin_referer( 'mnprcp_save_coming_soon' );
		$raw     = isset( $_POST['soon'] ) && is_array( $_POST['soon'] ) ? map_deep( wp_unslash( $_POST['soon'] ), 'sanitize_textarea_field' ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitised by map_deep(), then each setting is checked in MNPRCP_Coming_Soon::sanitize().
		$current = MNPRCP_Coming_Soon::get();
		$new     = MNPRCP_Coming_Soon::sanitize( $raw, $current );
		update_option( MNPRCP_Coming_Soon::OPTION, $new );
		MNPRCP_Site_Tools::purge();

		$notes = array();
		if ( isset( $raw['show'] ) && 'page' === $raw['show'] && ! $new['page'] ) {
			$notes[] = __( 'Choose a published page to show, or the plain holding page is used.', 'mnpr-client-portal' );
		}
		if ( $notes ) {
			MNPRCP_Admin::flash( 'error', __( 'Saved, with this to check:', 'mnpr-client-portal' ), $notes );
		} elseif ( $new['enabled'] !== $current['enabled'] ) {
			MNPRCP_Admin::flash( 'success', $new['enabled'] ? __( 'Coming soon is on. Visitors now see the holding page; you still see the real site.', 'mnpr-client-portal' ) : __( 'Coming soon is off. The website is open to everyone.', 'mnpr-client-portal' ) );
		} else {
			MNPRCP_Admin::flash( 'success', __( 'Coming soon settings saved.', 'mnpr-client-portal' ) );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE ) );
		exit;
	}

	/**
	 * Make a new preview link.
	 */
	public static function new_key() {
		if ( ! current_user_can( MNPRCP_Admin::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'mnpr-client-portal' ), 403 );
		}
		check_admin_referer( 'mnprcp_coming_soon_key' );
		MNPRCP_Coming_Soon::key( true );
		MNPRCP_Admin::flash( 'success', __( 'New preview link made. The old link no longer works.', 'mnpr-client-portal' ) );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE ) );
		exit;
	}

	/**
	 * An image picker.
	 *
	 * @param string $name     Field name.
	 * @param int    $id       Attachment ID.
	 * @param string $choose   Button text.
	 */
	private static function picker( $name, $id, $choose ) {
		$url = $id ? wp_get_attachment_image_url( $id, 'medium' ) : '';
		?>
		<div class="mnprcp-logo" data-mnprcp-logo>
			<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $id ? (string) $id : '' ); ?>">
			<div class="mnprcp-logo-preview"<?php echo $url ? '' : ' hidden'; ?>>
				<?php if ( $url ) : ?>
					<img src="<?php echo esc_url( $url ); ?>" alt="">
				<?php endif; ?>
			</div>
			<button type="button" class="button" data-logo-choose><?php echo esc_html( $choose ); ?></button>
			<button type="button" class="button-link mnprcp-link-danger" data-logo-remove<?php echo $url ? '' : ' hidden'; ?>><?php esc_html_e( 'Remove', 'mnpr-client-portal' ); ?></button>
		</div>
		<?php
	}

	/**
	 * The screen.
	 */
	public static function render() {
		if ( ! current_user_can( MNPRCP_Admin::CAP ) ) {
			return;
		}
		$s       = MNPRCP_Coming_Soon::get();
		$preview = MNPRCP_Coming_Soon::preview_url();
		$pages   = get_pages(
			array(
				'post_status' => 'publish',
				'sort_column' => 'post_title',
			)
		);
		$show    = $s['page'] ? 'page' : 'plain';
		?>
		<div class="wrap mnprcp-wrap">
			<?php MNPRCP_Admin::header( __( 'Coming soon', 'mnpr-client-portal' ) ); ?>
			<?php MNPRCP_Admin::show_flash(); ?>
			<p class="mnprcp-lead"><?php esc_html_e( 'Hide the website behind a holding page while it\'s being built or worked on. The portal keeps working, and anyone logged in who edits the site or uses the portal still sees the real website.', 'mnpr-client-portal' ); ?></p>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mnprcp-card mnprcp-narrow">
				<input type="hidden" name="action" value="mnprcp_save_coming_soon">
				<?php wp_nonce_field( 'mnprcp_save_coming_soon' ); ?>

				<div class="mnprcp-ctl">
					<label class="mnprcp-check-strong"><input type="checkbox" name="soon[enabled]" value="1" <?php checked( $s['enabled'] ); ?>> <?php esc_html_e( 'Show the holding page to visitors', 'mnpr-client-portal' ); ?></label>
					<p class="description"><?php esc_html_e( 'Turn this off when the website is ready to go live.', 'mnpr-client-portal' ); ?></p>
				</div>

				<fieldset class="mnprcp-ctl">
					<legend class="mnprcp-legend"><?php esc_html_e( 'Why it\'s hidden', 'mnpr-client-portal' ); ?></legend>
					<label><input type="radio" name="soon[mode]" value="soon" <?php checked( 'soon', $s['mode'] ); ?>> <?php esc_html_e( 'Coming soon: the website hasn\'t launched yet', 'mnpr-client-portal' ); ?></label><br>
					<label><input type="radio" name="soon[mode]" value="maintenance" <?php checked( 'maintenance', $s['mode'] ); ?>> <?php esc_html_e( 'Maintenance: the website is live but briefly closed for work', 'mnpr-client-portal' ); ?></label>
					<p class="description"><?php esc_html_e( 'Maintenance tells search engines to come back later, so a live site keeps its place in search results. Use it only for short breaks.', 'mnpr-client-portal' ); ?></p>
				</fieldset>

				<fieldset class="mnprcp-ctl">
					<legend class="mnprcp-legend"><?php esc_html_e( 'What visitors see', 'mnpr-client-portal' ); ?></legend>
					<label><input type="radio" name="soon[show]" value="plain" <?php checked( 'plain', $show ); ?>> <?php esc_html_e( 'A simple holding page, set up below', 'mnpr-client-portal' ); ?></label><br>
					<label><input type="radio" name="soon[show]" value="page" <?php checked( 'page', $show ); ?>> <?php esc_html_e( 'One of the website\'s own pages (for a page designed with your theme or page builder)', 'mnpr-client-portal' ); ?></label>
					<div class="mnprcp-indent">
						<label class="screen-reader-text" for="mnprcp-soon-page"><?php esc_html_e( 'Page to show', 'mnpr-client-portal' ); ?></label>
						<select id="mnprcp-soon-page" name="soon[page]">
							<option value="0"><?php esc_html_e( 'Choose a published page…', 'mnpr-client-portal' ); ?></option>
							<?php foreach ( $pages as $mnprcp_page ) : ?>
								<option value="<?php echo esc_attr( $mnprcp_page->ID ); ?>" <?php selected( $s['page'], $mnprcp_page->ID ); ?>><?php echo esc_html( '' !== $mnprcp_page->post_title ? $mnprcp_page->post_title : '#' . $mnprcp_page->ID ); ?></option>
							<?php endforeach; ?>
						</select>
						<p class="description"><?php esc_html_e( 'Every address on the site shows this page to visitors.', 'mnpr-client-portal' ); ?></p>
					</div>
				</fieldset>

				<h2 class="mnprcp-h2"><?php esc_html_e( 'Simple holding page', 'mnpr-client-portal' ); ?></h2>

				<div class="mnprcp-ctl">
					<label for="mnprcp-soon-name"><?php esc_html_e( 'Name', 'mnpr-client-portal' ); ?></label>
					<input type="text" id="mnprcp-soon-name" name="soon[name]" value="<?php echo esc_attr( $s['name'] ); ?>" placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
					<p class="description"><?php esc_html_e( 'Shown large at the top. With a logo, it\'s used as the logo\'s text for screen readers. Blank uses the site title.', 'mnpr-client-portal' ); ?></p>
				</div>

				<div class="mnprcp-ctl">
					<label><?php esc_html_e( 'Logo', 'mnpr-client-portal' ); ?></label>
					<?php self::picker( 'soon[logo]', $s['logo'], __( 'Choose logo', 'mnpr-client-portal' ) ); ?>
					<p class="description"><?php esc_html_e( 'Optional. A PNG with a transparent background, in a colour that stands out on the background below.', 'mnpr-client-portal' ); ?></p>
				</div>

				<div class="mnprcp-ctl">
					<label for="mnprcp-soon-message"><?php esc_html_e( 'Message', 'mnpr-client-portal' ); ?></label>
					<textarea id="mnprcp-soon-message" name="soon[message]" rows="3"><?php echo esc_textarea( $s['message'] ); ?></textarea>
					<p class="description"><?php esc_html_e( 'A line or two, for example when the site launches or where to find you meanwhile. Blank shows a short standard message.', 'mnpr-client-portal' ); ?></p>
				</div>

				<div class="mnprcp-ctl">
					<label for="mnprcp-soon-bg"><?php esc_html_e( 'Background colour', 'mnpr-client-portal' ); ?></label>
					<input type="text" id="mnprcp-soon-bg" name="soon[background]" value="<?php echo esc_attr( $s['background'] ); ?>" class="mnprcp-color" data-default-color="#111827">
					<p class="description"><?php esc_html_e( 'The text turns black or white to suit.', 'mnpr-client-portal' ); ?></p>
				</div>

				<div class="mnprcp-ctl">
					<label><?php esc_html_e( 'Background photo', 'mnpr-client-portal' ); ?></label>
					<?php self::picker( 'soon[image]', $s['image'], __( 'Choose photo', 'mnpr-client-portal' ) ); ?>
					<p class="description"><?php esc_html_e( 'Optional. Darkened a little so white text reads clearly.', 'mnpr-client-portal' ); ?></p>
				</div>

				<div class="mnprcp-ctl">
					<label><input type="checkbox" name="soon[portal_link]" value="1" <?php checked( $s['portal_link'] ); ?>> <?php esc_html_e( 'Show a small "Client login" link to the portal', 'mnpr-client-portal' ); ?></label>
				</div>

				<p>
					<?php submit_button( __( 'Save', 'mnpr-client-portal' ), 'primary', 'submit', false ); ?>
					<a class="button" href="<?php echo esc_url( add_query_arg( 'mnprcp_soon_view', '1', home_url( '/' ) ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'See the holding page', 'mnpr-client-portal' ); ?></a>
				</p>
				<p class="description"><?php esc_html_e( 'Shows the simple holding page as it was last saved.', 'mnpr-client-portal' ); ?></p>
			</form>

			<div class="mnprcp-card mnprcp-narrow">
				<h2 class="mnprcp-h2"><?php esc_html_e( 'Preview link', 'mnpr-client-portal' ); ?></h2>
				<p><?php esc_html_e( 'Share this link with anyone who should see the real website without logging in. It works on their browser for a week; open it again to renew.', 'mnpr-client-portal' ); ?></p>
				<div class="mnprcp-copy-row">
					<input type="text" readonly class="code" id="mnprcp-soon-link" value="<?php echo esc_attr( $preview ); ?>">
				</div>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="mnprcp_coming_soon_key">
					<?php wp_nonce_field( 'mnprcp_coming_soon_key' ); ?>
					<p><button type="submit" class="button-link"><?php esc_html_e( 'Make a new link (the current one stops working)', 'mnpr-client-portal' ); ?></button></p>
				</form>
			</div>
		</div>
		<?php
	}
}
