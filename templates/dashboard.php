<?php
/**
 * Dashboard: anything that needs attention, a card for each section grouped
 * under headings, Site details under Settings, and the most recently updated items.
 *
 * @package MNPR_Client_Portal
 * @var array $d Template data.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$mnprcp_user     = wp_get_current_user();
$mnprcp_sections = array();
$mnprcp_items    = array();

foreach ( mnprcp_get_sections() as $mnprcp_section ) {
	if ( ! MNPRCP_Roles::can_manage_section( $mnprcp_section ) ) {
		continue;
	}
	$mnprcp_sections[ $mnprcp_section['post_type'] ] = $mnprcp_section;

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

	/**
	 * Filters which dashboard group a section's card appears in.
	 *
	 * @since 1.3.0
	 *
	 * @param string $group   Group key. Default "content".
	 * @param array  $section Section.
	 */
	$mnprcp_group = (string) apply_filters( 'mnprcp_dashboard_group', 'content', $mnprcp_section );

	$mnprcp_items[] = array(
		'key'        => $mnprcp_section['key'],
		'group'      => $mnprcp_group,
		'icon'       => $mnprcp_section['icon'],
		'label'      => $mnprcp_section['label'],
		/* translators: %d: number of items. */
		'meta'       => sprintf( _n( '%d item', '%d items', $mnprcp_count, 'mnpr-client-portal' ), $mnprcp_count ),
		'url'        => MNPRCP_Portal::url( $mnprcp_section['key'] ),
		'link_label' => __( 'View all', 'mnpr-client-portal' ),
		'add_url'    => MNPRCP_Portal::url( $mnprcp_section['key'] . '/new' ),
		/* translators: %s: singular item name. */
		'add_label'  => sprintf( __( 'Add %s', 'mnpr-client-portal' ), strtolower( $mnprcp_section['singular'] ) ),
	);
}

foreach ( MNPRCP_Config::get()['pages'] as $mnprcp_page ) {
	if ( ! MNPRCP_Roles::can_manage_page( $mnprcp_page ) ) {
		continue;
	}
	$mnprcp_saved   = MNPRCP_Values::page_saved_time( $mnprcp_page );
	$mnprcp_items[] = array(
		'key'        => $mnprcp_page['key'],
		'group'      => 'pages',
		'icon'       => $mnprcp_page['icon'],
		'label'      => $mnprcp_page['label'],
		/* translators: %s: time since the page was saved, such as "2 days". */
		'meta'       => $mnprcp_saved ? sprintf( __( 'Updated %s ago', 'mnpr-client-portal' ), human_time_diff( $mnprcp_saved, time() ) ) : __( 'Not filled in yet', 'mnpr-client-portal' ),
		'url'        => MNPRCP_Portal::url( $mnprcp_page['key'] ),
		'link_label' => __( 'Edit', 'mnpr-client-portal' ),
		'add_url'    => '',
		'add_label'  => '',
	);
}

if ( MNPRCP_Roles::can_manage_site_details() ) {
	$mnprcp_items[] = array(
		'key'        => 'site-details',
		'group'      => 'settings',
		'icon'       => 'settings',
		'label'      => MNPRCP_Config::get()['site_details']['label'],
		'meta'       => __( 'Contact details, opening hours and logo', 'mnpr-client-portal' ),
		'url'        => MNPRCP_Portal::url( 'site-details' ),
		'link_label' => __( 'Edit', 'mnpr-client-portal' ),
		'add_url'    => '',
		'add_label'  => '',
	);
}

/**
 * Filters the dashboard cards.
 *
 * Each card is an array with key, group, icon, label, meta, url, link_label,
 * and optionally add_url and add_label.
 *
 * @since 1.3.0
 *
 * @param array $items Cards.
 */
$mnprcp_items = (array) apply_filters( 'mnprcp_dashboard_items', $mnprcp_items );

/**
 * Filters the dashboard groups, in display order. "settings" always comes last.
 *
 * @since 1.3.0
 *
 * @param array $groups Group labels keyed by group.
 */
$mnprcp_groups = (array) apply_filters(
	'mnprcp_dashboard_groups',
	array(
		'pages'   => __( 'Pages', 'mnpr-client-portal' ),
		'content' => __( 'Lists', 'mnpr-client-portal' ),
	)
);
unset( $mnprcp_groups['settings'] );
$mnprcp_groups['settings'] = __( 'Settings', 'mnpr-client-portal' );

/**
 * Filters the "needs attention" notices at the top of the dashboard.
 *
 * Each notice is an array with text, url and link_label.
 *
 * @since 1.3.0
 *
 * @param array $notices Notices.
 */
$mnprcp_attention = (array) apply_filters( 'mnprcp_dashboard_attention', array() );

// Recently updated items, from the sections this person can manage.
$mnprcp_recent = array();
if ( $mnprcp_sections ) {
	$mnprcp_recent_query = new WP_Query(
		array(
			'post_type'              => array_keys( $mnprcp_sections ),
			'post_status'            => MNPRCP_Portal_Content::STATUSES,
			'posts_per_page'         => 12,
			'orderby'                => 'modified',
			'order'                  => 'DESC',
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		)
	);
	foreach ( $mnprcp_recent_query->posts as $mnprcp_post ) {
		$mnprcp_post_section = $mnprcp_sections[ $mnprcp_post->post_type ];
		if ( MNPRCP_Roles::own_only( $mnprcp_post_section ) && get_current_user_id() !== (int) $mnprcp_post->post_author ) {
			continue;
		}
		$mnprcp_recent[] = array( $mnprcp_post, $mnprcp_post_section );
		if ( count( $mnprcp_recent ) >= 5 ) {
			break;
		}
	}
}
?>
<div class="mp-page-head mp-dash-head">
	<div>
		<h1>
			<?php
			/* translators: %s: user's first name or display name. */
			echo esc_html( sprintf( __( 'Hello, %s', 'mnpr-client-portal' ), $mnprcp_user->first_name ? $mnprcp_user->first_name : $mnprcp_user->display_name ) );
			?>
		</h1>
		<p class="mp-muted">
			<?php
			/* translators: %s: website name. */
			echo esc_html( sprintf( __( '%s: what would you like to update today?', 'mnpr-client-portal' ), MNPRCP_Settings::portal_name() ) );
			?>
		</p>
	</div>
	<a class="mp-btn mp-btn-small" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener">
		<?php echo MNPRCP_Portal_View::icon( 'external' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
		<?php esc_html_e( 'View website', 'mnpr-client-portal' ); ?>
	</a>
</div>

<?php if ( MNPRCP_Coming_Soon::is_on() ) : ?>
	<div class="mp-alert" role="status">
		<?php esc_html_e( 'Your website is hidden behind a holding page for now. You can still see the real site while you\'re logged in, and your changes are saved as normal.', 'mnpr-client-portal' ); ?>
	</div>
<?php endif; ?>

<?php foreach ( $mnprcp_attention as $mnprcp_notice ) : ?>
	<?php
	if ( empty( $mnprcp_notice['text'] ) ) {
		continue;
	}
	?>
	<div class="mp-attention" role="status">
		<span class="mp-attention-text">
			<?php echo MNPRCP_Portal_View::icon( 'bell' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
			<?php echo esc_html( $mnprcp_notice['text'] ); ?>
		</span>
		<?php if ( ! empty( $mnprcp_notice['url'] ) ) : ?>
			<a class="mp-attention-link" href="<?php echo esc_url( $mnprcp_notice['url'] ); ?>"><?php echo esc_html( ! empty( $mnprcp_notice['link_label'] ) ? $mnprcp_notice['link_label'] : __( 'Open', 'mnpr-client-portal' ) ); ?></a>
		<?php endif; ?>
	</div>
<?php endforeach; ?>

<?php
$mnprcp_shown = false;
foreach ( $mnprcp_groups as $mnprcp_group_key => $mnprcp_group_label ) :
	if ( 'settings' === $mnprcp_group_key ) {
		continue;
	}
	$mnprcp_group_items = array();
	foreach ( $mnprcp_items as $mnprcp_item ) {
		if ( ( $mnprcp_item['group'] ?? 'content' ) === $mnprcp_group_key || ( ! isset( $mnprcp_groups[ $mnprcp_item['group'] ?? 'content' ] ) && 'content' === $mnprcp_group_key ) ) {
			$mnprcp_group_items[] = $mnprcp_item;
		}
	}
	if ( ! $mnprcp_group_items ) {
		continue;
	}
	$mnprcp_shown = true;
	?>
	<section class="mp-dash-group" aria-labelledby="mp-dash-group-<?php echo esc_attr( $mnprcp_group_key ); ?>">
		<h2 class="mp-dash-group-title" id="mp-dash-group-<?php echo esc_attr( $mnprcp_group_key ); ?>"><?php echo esc_html( $mnprcp_group_label ); ?></h2>
		<div class="mp-cards">
			<?php foreach ( $mnprcp_group_items as $mnprcp_item ) : ?>
				<div class="mp-card mp-dash-card<?php echo 'settings' === $mnprcp_group_key ? ' is-setting' : ''; ?>">
					<a class="mp-dash-main" href="<?php echo esc_url( $mnprcp_item['url'] ); ?>">
						<span class="mp-dash-icon"><?php echo MNPRCP_Portal_View::icon( $mnprcp_item['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></span>
						<span class="mp-dash-text">
							<span class="mp-dash-label"><?php echo esc_html( $mnprcp_item['label'] ); ?></span>
							<span class="mp-dash-count"><?php echo esc_html( $mnprcp_item['meta'] ); ?></span>
						</span>
					</a>
					<div class="mp-dash-foot">
						<a class="mp-dash-link" href="<?php echo esc_url( $mnprcp_item['url'] ); ?>"><?php echo esc_html( $mnprcp_item['link_label'] ); ?></a>
						<?php if ( ! empty( $mnprcp_item['add_url'] ) ) : ?>
							<a class="mp-dash-add" href="<?php echo esc_url( $mnprcp_item['add_url'] ); ?>" aria-label="<?php echo esc_attr( $mnprcp_item['add_label'] ); ?>">
								<?php echo MNPRCP_Portal_View::icon( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
								<?php esc_html_e( 'Add', 'mnpr-client-portal' ); ?>
							</a>
						<?php endif; ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	</section>
<?php endforeach; ?>

<?php
/**
 * Print a section on the portal dashboard, after the groups of cards and
 * before Settings (Pro shows upcoming events here).
 *
 * @since 1.4.1
 */
do_action( 'mnprcp_dashboard_after_groups' );
?>

<?php if ( has_action( 'mnprcp_dashboard_cards' ) ) : ?>
	<div class="mp-cards mp-dash-legacy">
		<?php
		/**
		 * Add cards to the portal dashboard (older hook; prefer the mnprcp_dashboard_items filter).
		 *
		 * @since 1.1.0
		 */
		do_action( 'mnprcp_dashboard_cards' );
		?>
	</div>
<?php endif; ?>

<?php
$mnprcp_settings_items = array();
foreach ( $mnprcp_items as $mnprcp_item ) {
	if ( 'settings' === ( $mnprcp_item['group'] ?? '' ) ) {
		$mnprcp_settings_items[] = $mnprcp_item;
	}
}
if ( $mnprcp_settings_items ) {
	$mnprcp_shown = true;
}
?>
<?php if ( $mnprcp_settings_items ) : ?>
	<section class="mp-dash-group mp-dash-settings" aria-labelledby="mp-dash-group-settings">
		<h2 class="mp-dash-group-title" id="mp-dash-group-settings"><?php echo esc_html( $mnprcp_groups['settings'] ); ?></h2>
		<div class="mp-cards">
			<?php foreach ( $mnprcp_settings_items as $mnprcp_item ) : ?>
				<div class="mp-card mp-dash-card is-setting">
					<a class="mp-dash-main" href="<?php echo esc_url( $mnprcp_item['url'] ); ?>">
						<span class="mp-dash-icon"><?php echo MNPRCP_Portal_View::icon( $mnprcp_item['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></span>
						<span class="mp-dash-text">
							<span class="mp-dash-label"><?php echo esc_html( $mnprcp_item['label'] ); ?></span>
							<span class="mp-dash-count"><?php echo esc_html( $mnprcp_item['meta'] ); ?></span>
						</span>
					</a>
					<div class="mp-dash-foot">
						<a class="mp-dash-link" href="<?php echo esc_url( $mnprcp_item['url'] ); ?>"><?php echo esc_html( $mnprcp_item['link_label'] ); ?></a>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	</section>
<?php endif; ?>

<?php if ( $mnprcp_recent ) : ?>
	<section class="mp-dash-group mp-dash-recent" aria-labelledby="mp-recent-title">
		<h2 class="mp-dash-group-title" id="mp-recent-title"><?php esc_html_e( 'Recently updated', 'mnpr-client-portal' ); ?></h2>
		<div class="mp-card mp-recent">
			<ul class="mp-recent-list">
				<?php foreach ( $mnprcp_recent as $mnprcp_row ) : ?>
					<?php
					$mnprcp_post         = $mnprcp_row[0];
					$mnprcp_post_section = $mnprcp_row[1];
					$mnprcp_title        = get_the_title( $mnprcp_post );
					?>
					<li>
						<a href="<?php echo esc_url( MNPRCP_Portal::url( $mnprcp_post_section['key'] . '/' . $mnprcp_post->ID ) ); ?>">
							<span class="mp-recent-name"><?php echo esc_html( '' !== $mnprcp_title ? $mnprcp_title : __( '(no title)', 'mnpr-client-portal' ) ); ?></span>
							<span class="mp-recent-section"><?php echo esc_html( $mnprcp_post_section['label'] ); ?></span>
						</a>
						<span class="mp-recent-when">
							<?php
							/* translators: %s: time since the item was updated, such as "2 hours". */
							echo esc_html( sprintf( __( '%s ago', 'mnpr-client-portal' ), human_time_diff( get_post_modified_time( 'U', true, $mnprcp_post ), time() ) ) );
							?>
						</span>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>
<?php endif; ?>

<?php if ( ! $mnprcp_shown && ! has_action( 'mnprcp_dashboard_cards' ) ) : ?>
	<div class="mp-empty">
		<p><?php esc_html_e( 'There\'s nothing to manage here yet.', 'mnpr-client-portal' ); ?></p>
	</div>
<?php endif; ?>
