<?php
/**
 * Appearance and Access screens.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings screens.
 */
class MNPRCP_Admin_Settings {

	const PAGE_APPEARANCE = 'mnprcp-appearance';
	const PAGE_ACCESS     = 'mnprcp-access';

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'admin_post_mnprcp_save_appearance', array( __CLASS__, 'save_appearance' ) );
		add_action( 'admin_post_mnprcp_save_access', array( __CLASS__, 'save_access' ) );
	}

	/**
	 * Appearance screen.
	 */
	public static function render_appearance() {
		if ( ! current_user_can( MNPRCP_Admin::CAP ) ) {
			return;
		}
		$s    = MNPRCP_Settings::all();
		$logo = $s['logo'] ? wp_get_attachment_image_url( $s['logo'], 'medium' ) : '';
		?>
		<div class="wrap mnprcp-wrap">
			<?php MNPRCP_Admin::header( __( 'Appearance', 'mnpr-client-portal' ) ); ?>
			<?php MNPRCP_Admin::show_flash(); ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mnprcp-card mnprcp-narrow">
				<input type="hidden" name="action" value="mnprcp_save_appearance">
				<?php wp_nonce_field( 'mnprcp_save_appearance' ); ?>

				<div class="mnprcp-ctl">
					<label for="mnprcp-name"><?php esc_html_e( 'Portal name', 'mnpr-client-portal' ); ?></label>
					<input type="text" id="mnprcp-name" name="portal_name" value="<?php echo esc_attr( $s['portal_name'] ); ?>" placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
					<p class="description"><?php esc_html_e( 'Shown at the top of the portal and on the login page. Leave blank to use the site name.', 'mnpr-client-portal' ); ?></p>
				</div>

				<div class="mnprcp-ctl">
					<label><?php esc_html_e( 'Logo', 'mnpr-client-portal' ); ?></label>
					<div class="mnprcp-logo" data-mnprcp-logo>
						<input type="hidden" name="logo" value="<?php echo esc_attr( $s['logo'] ? (string) $s['logo'] : '' ); ?>">
						<div class="mnprcp-logo-preview"<?php echo $logo ? '' : ' hidden'; ?>>
							<?php if ( $logo ) : ?>
								<img src="<?php echo esc_url( $logo ); ?>" alt="">
							<?php endif; ?>
						</div>
						<button type="button" class="button" data-logo-choose><?php esc_html_e( 'Choose logo', 'mnpr-client-portal' ); ?></button>
						<button type="button" class="button-link mnprcp-link-danger" data-logo-remove<?php echo $logo ? '' : ' hidden'; ?>><?php esc_html_e( 'Remove', 'mnpr-client-portal' ); ?></button>
					</div>
					<p class="description"><?php esc_html_e( 'Replaces the portal name at the top of the portal. A wide logo around 300 × 100 pixels works well.', 'mnpr-client-portal' ); ?></p>
				</div>

				<div class="mnprcp-ctl">
					<label for="mnprcp-accent"><?php esc_html_e( 'Accent colour', 'mnpr-client-portal' ); ?></label>
					<input type="text" id="mnprcp-accent" name="accent" value="<?php echo esc_attr( $s['accent'] ); ?>" class="mnprcp-color" data-default-color="#2563eb">
					<p class="description"><?php esc_html_e( 'Used for buttons, links and the current menu item. Choose a colour dark enough for white text.', 'mnpr-client-portal' ); ?></p>
				</div>

				<div class="mnprcp-ctl">
					<label for="mnprcp-login-text"><?php esc_html_e( 'Login page message', 'mnpr-client-portal' ); ?></label>
					<input type="text" id="mnprcp-login-text" name="login_text" value="<?php echo esc_attr( $s['login_text'] ); ?>">
					<p class="description"><?php esc_html_e( 'Optional, e.g. "Update your website here. Need help? Call 01234 567890."', 'mnpr-client-portal' ); ?></p>
				</div>

				<div class="mnprcp-ctl">
					<label for="mnprcp-slug"><?php esc_html_e( 'Portal address', 'mnpr-client-portal' ); ?></label>
					<div class="mnprcp-slug"><code><?php echo esc_html( home_url( '/' ) ); ?></code><input type="text" id="mnprcp-slug" name="slug" value="<?php echo esc_attr( $s['slug'] ); ?>" class="code"><code>/</code></div>
					<p class="description"><?php esc_html_e( 'If you change this, let your clients know the new address.', 'mnpr-client-portal' ); ?></p>
				</div>

				<?php submit_button( __( 'Save appearance', 'mnpr-client-portal' ) ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Save Appearance.
	 */
	public static function save_appearance() {
		if ( ! current_user_can( MNPRCP_Admin::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'mnpr-client-portal' ), 403 );
		}
		check_admin_referer( 'mnprcp_save_appearance' );

		$current = MNPRCP_Settings::all();
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- each value is unslashed and sanitised.
		$new = array(
			'portal_name' => isset( $_POST['portal_name'] ) ? sanitize_text_field( wp_unslash( $_POST['portal_name'] ) ) : '',
			'login_text'  => isset( $_POST['login_text'] ) ? sanitize_text_field( wp_unslash( $_POST['login_text'] ) ) : '',
			'accent'      => isset( $_POST['accent'] ) ? sanitize_hex_color( wp_unslash( $_POST['accent'] ) ) : '',
			'logo'        => isset( $_POST['logo'] ) ? absint( $_POST['logo'] ) : 0,
			'slug'        => isset( $_POST['slug'] ) ? sanitize_title( wp_unslash( $_POST['slug'] ) ) : '',
		);
		// phpcs:enable

		$errors = array();
		if ( ! $new['accent'] ) {
			$new['accent'] = $current['accent'];
			$errors[]      = __( 'The accent colour wasn\'t a valid colour, so it wasn\'t changed.', 'mnpr-client-portal' );
		}
		if ( $new['logo'] && ! wp_attachment_is_image( $new['logo'] ) ) {
			$new['logo'] = 0;
			$errors[]    = __( 'The logo must be an image.', 'mnpr-client-portal' );
		}
		if ( '' === $new['slug'] ) {
			$new['slug'] = 'portal';
		}
		$taken = get_page_by_path( $new['slug'] ) || post_type_exists( $new['slug'] ) || in_array( $new['slug'], array( 'wp-admin', 'wp-content', 'wp-includes', 'wp-json', 'feed' ), true );
		if ( $new['slug'] !== $current['slug'] && $taken ) {
			/* translators: %s: address slug. */
			$errors[]    = sprintf( __( '"%s" is already used on this site, so the portal address wasn\'t changed.', 'mnpr-client-portal' ), $new['slug'] );
			$new['slug'] = $current['slug'];
		}

		update_option( MNPRCP_Settings::OPTION, array_merge( $current, $new ) );
		if ( $new['slug'] !== $current['slug'] ) {
			update_option( 'mnprcp_flush_rewrites', 1, false );
		}

		if ( $errors ) {
			MNPRCP_Admin::flash( 'error', __( 'Saved, with these exceptions:', 'mnpr-client-portal' ), $errors );
		} else {
			MNPRCP_Admin::flash( 'success', __( 'Appearance saved.', 'mnpr-client-portal' ) );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE_APPEARANCE ) );
		exit;
	}

	/**
	 * Access screen.
	 */
	public static function render_access() {
		if ( ! current_user_can( MNPRCP_Admin::CAP ) ) {
			return;
		}
		$roles = wp_roles()->roles;
		?>
		<div class="wrap mnprcp-wrap">
			<?php MNPRCP_Admin::header( __( 'Access', 'mnpr-client-portal' ) ); ?>
			<?php MNPRCP_Admin::show_flash(); ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mnprcp-card mnprcp-narrow">
				<input type="hidden" name="action" value="mnprcp_save_access">
				<?php wp_nonce_field( 'mnprcp_save_access' ); ?>
				<h2><?php esc_html_e( 'Who can use the portal', 'mnpr-client-portal' ); ?></h2>
				<p class="description">
					<?php
					printf(
						/* translators: %s: role name. */
						esc_html__( 'Give clients the %s role: they can use the portal but never see wp-admin. You can also let other roles use the portal alongside wp-admin.', 'mnpr-client-portal' ),
						'<strong>' . esc_html__( 'Portal user', 'mnpr-client-portal' ) . '</strong>'
					);
					?>
				</p>
				<table class="widefat striped mnprcp-roles">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Role', 'mnpr-client-portal' ); ?></th>
							<th><?php esc_html_e( 'Can use the portal', 'mnpr-client-portal' ); ?></th>
							<th><?php esc_html_e( 'Users', 'mnpr-client-portal' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php
						$counts = count_users();
						foreach ( $roles as $key => $role ) :
							$fixed = in_array( $key, array( 'administrator', MNPRCP_Roles::ROLE ), true );
							$on    = ! empty( $role['capabilities'][ MNPRCP_Roles::CAP ] );
							$n     = isset( $counts['avail_roles'][ $key ] ) ? (int) $counts['avail_roles'][ $key ] : 0;
							?>
							<tr>
								<td><strong><?php echo esc_html( translate_user_role( $role['name'] ) ); ?></strong></td>
								<td>
									<?php if ( $fixed ) : ?>
										<span class="dashicons dashicons-yes" aria-hidden="true"></span> <?php esc_html_e( 'Always', 'mnpr-client-portal' ); ?>
									<?php else : ?>
										<label><input type="checkbox" name="roles[]" value="<?php echo esc_attr( $key ); ?>"<?php checked( $on ); ?>> <span class="screen-reader-text"><?php echo esc_html( translate_user_role( $role['name'] ) ); ?></span></label>
									<?php endif; ?>
								</td>
								<td>
									<?php if ( $n ) : ?>
										<a href="<?php echo esc_url( admin_url( 'users.php?role=' . $key ) ); ?>"><?php echo esc_html( (string) $n ); ?></a>
									<?php else : ?>
										0
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<p><a class="button" href="<?php echo esc_url( admin_url( 'user-new.php' ) ); ?>"><?php esc_html_e( 'Add a portal user', 'mnpr-client-portal' ); ?></a></p>
				<p class="description"><?php esc_html_e( 'To limit portal users to the entries they added themselves, use "Portal users only see entries they added" in each section\'s settings.', 'mnpr-client-portal' ); ?></p>
				<?php submit_button( __( 'Save access', 'mnpr-client-portal' ) ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Save Access.
	 */
	public static function save_access() {
		if ( ! current_user_can( MNPRCP_Admin::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'mnpr-client-portal' ), 403 );
		}
		check_admin_referer( 'mnprcp_save_access' );

		$chosen = isset( $_POST['roles'] ) && is_array( $_POST['roles'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['roles'] ) ) : array();
		foreach ( wp_roles()->role_objects as $key => $role ) {
			if ( in_array( $key, array( 'administrator', MNPRCP_Roles::ROLE ), true ) ) {
				continue;
			}
			if ( in_array( $key, $chosen, true ) ) {
				$role->add_cap( MNPRCP_Roles::CAP );
			} else {
				$role->remove_cap( MNPRCP_Roles::CAP );
			}
		}
		MNPRCP_Admin::flash( 'success', __( 'Access saved.', 'mnpr-client-portal' ) );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE_ACCESS ) );
		exit;
	}
}
