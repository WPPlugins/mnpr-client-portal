<?php
/**
 * Dashboard: a card for each section plus Site details.
 *
 * @package MNPR_Client_Portal
 * @var array $d Template data.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$mnprcp_user = wp_get_current_user();
?>
<div class="mp-page-head">
	<h1>
		<?php
		/* translators: %s: user's first name or display name. */
		echo esc_html( sprintf( __( 'Hello, %s', 'mnpr-client-portal' ), $mnprcp_user->first_name ? $mnprcp_user->first_name : $mnprcp_user->display_name ) );
		?>
	</h1>
	<p class="mp-muted"><?php esc_html_e( 'What would you like to update today?', 'mnpr-client-portal' ); ?></p>
</div>

<?php if ( MNPRCP_Coming_Soon::is_on() ) : ?>
	<div class="mp-alert" role="status">
		<?php esc_html_e( 'Your website is hidden behind a holding page for now. You can still see the real site while you\'re logged in, and your changes are saved as normal.', 'mnpr-client-portal' ); ?>
	</div>
<?php endif; ?>

<div class="mp-cards">
	<?php foreach ( mnprcp_get_sections() as $mnprcp_section ) : ?>
		<?php
		if ( ! MNPRCP_Roles::can_manage_section( $mnprcp_section ) ) {
			continue;
		}
		$mnprcp_count_args = array(
			'post_type'      => $mnprcp_section['post_type'],
			'post_status'    => MNPRCP_Portal_Content::STATUSES,
			'posts_per_page' => 1,
			'fields'         => 'ids',
		);
		if ( MNPRCP_Roles::own_only( $mnprcp_section ) ) {
			$mnprcp_count_args['author'] = get_current_user_id();
		}
		$mnprcp_count = ( new WP_Query( $mnprcp_count_args ) )->found_posts;
		?>
		<div class="mp-card mp-dash-card">
			<a class="mp-dash-main" href="<?php echo esc_url( MNPRCP_Portal::url( $mnprcp_section['key'] ) ); ?>">
				<span class="mp-dash-icon"><?php echo MNPRCP_Portal_View::icon( $mnprcp_section['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></span>
				<span class="mp-dash-label"><?php echo esc_html( $mnprcp_section['label'] ); ?></span>
				<span class="mp-dash-count">
					<?php
					/* translators: %d: number of items. */
					echo esc_html( sprintf( _n( '%d item', '%d items', $mnprcp_count, 'mnpr-client-portal' ), $mnprcp_count ) );
					?>
				</span>
			</a>
			<a class="mp-btn mp-btn-small mp-btn-primary" href="<?php echo esc_url( MNPRCP_Portal::url( $mnprcp_section['key'] . '/new' ) ); ?>">
				<?php echo MNPRCP_Portal_View::icon( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
				<?php
				/* translators: %s: singular item name. */
				echo esc_html( sprintf( __( 'Add %s', 'mnpr-client-portal' ), strtolower( $mnprcp_section['singular'] ) ) );
				?>
			</a>
		</div>
	<?php endforeach; ?>

	<?php if ( MNPRCP_Config::get()['site_details']['fields'] ) : ?>
		<div class="mp-card mp-dash-card">
			<a class="mp-dash-main" href="<?php echo esc_url( MNPRCP_Portal::url( 'site-details' ) ); ?>">
				<span class="mp-dash-icon"><?php echo MNPRCP_Portal_View::icon( 'settings' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></span>
				<span class="mp-dash-label"><?php echo esc_html( MNPRCP_Config::get()['site_details']['label'] ); ?></span>
				<span class="mp-dash-count"><?php esc_html_e( 'Contact details, logo and more', 'mnpr-client-portal' ); ?></span>
			</a>
			<a class="mp-btn mp-btn-small" href="<?php echo esc_url( MNPRCP_Portal::url( 'site-details' ) ); ?>"><?php esc_html_e( 'Edit', 'mnpr-client-portal' ); ?></a>
		</div>
	<?php endif; ?>

	<?php
	/**
	 * Add cards to the portal dashboard.
	 *
	 * @since 1.1.0
	 */
	do_action( 'mnprcp_dashboard_cards' );
	?>
</div>

<?php if ( ! mnprcp_get_sections() && ! MNPRCP_Config::get()['site_details']['fields'] && ! has_action( 'mnprcp_dashboard_cards' ) ) : ?>
	<div class="mp-empty">
		<p><?php esc_html_e( 'There\'s nothing to manage here yet.', 'mnpr-client-portal' ); ?></p>
	</div>
<?php endif; ?>
