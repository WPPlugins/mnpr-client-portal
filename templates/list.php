<?php
/**
 * A section's list of entries.
 *
 * @package MNPR_Client_Portal
 * @var array $d Template data.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$mnprcp_section = $d['section'];
$mnprcp_query   = $d['query'];
?>
<div class="mp-page-head mp-page-head-row">
	<h1><?php echo esc_html( $mnprcp_section['label'] ); ?></h1>
	<?php
	/**
	 * Add buttons beside "Add …" at the top of a section's list.
	 *
	 * @since 1.1.0
	 *
	 * @param array $section Section definition.
	 */
	do_action( 'mnprcp_list_head_actions', $mnprcp_section );
	?>
	<a class="mp-btn mp-btn-primary" href="<?php echo esc_url( MNPRCP_Portal::url( $mnprcp_section['key'] . '/new' ) ); ?>">
		<?php echo MNPRCP_Portal_View::icon( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
		<?php
		/* translators: %s: singular item name. */
		echo esc_html( sprintf( __( 'Add %s', 'mnpr-client-portal' ), strtolower( $mnprcp_section['singular'] ) ) );
		?>
	</a>
</div>

<?php if ( $d['notice'] ) : ?>
	<div class="mp-alert mp-alert-success mp-toast" role="status"><?php echo esc_html( $d['notice'] ); ?></div>
<?php endif; ?>

<form method="get" action="<?php echo esc_url( MNPRCP_Portal::url( $mnprcp_section['key'] ) ); ?>" class="mp-search" role="search">
	<label for="mp-q" class="mp-sr">
		<?php
		/* translators: %s: plural item name. */
		echo esc_html( sprintf( __( 'Search %s', 'mnpr-client-portal' ), strtolower( $mnprcp_section['label'] ) ) );
		?>
	</label>
	<input type="search" id="mp-q" name="q" value="<?php echo esc_attr( $d['search'] ); ?>" placeholder="<?php esc_attr_e( 'Search…', 'mnpr-client-portal' ); ?>">
	<button type="submit" class="mp-btn"><?php esc_html_e( 'Search', 'mnpr-client-portal' ); ?></button>
	<?php if ( '' !== $d['search'] ) : ?>
		<a href="<?php echo esc_url( MNPRCP_Portal::url( $mnprcp_section['key'] ) ); ?>" class="mp-link"><?php esc_html_e( 'Clear', 'mnpr-client-portal' ); ?></a>
	<?php endif; ?>
</form>

<?php if ( ! $mnprcp_query->have_posts() ) : ?>
	<div class="mp-empty mp-card">
		<?php if ( '' !== $d['search'] ) : ?>
			<p><?php esc_html_e( 'Nothing matched your search.', 'mnpr-client-portal' ); ?></p>
		<?php else : ?>
			<p>
				<?php
				/* translators: %s: plural item name. */
				echo esc_html( sprintf( __( 'No %s yet.', 'mnpr-client-portal' ), strtolower( $mnprcp_section['label'] ) ) );
				?>
			</p>
		<?php endif; ?>
	</div>
<?php else : ?>
	<ul class="mp-list mp-card">
		<?php
		$mnprcp_changed = MNPRCP_Drafts::posts_with_drafts( wp_list_pluck( $mnprcp_query->posts, 'ID' ) );
		foreach ( $mnprcp_query->posts as $mnprcp_post ) :
			$mnprcp_edit  = MNPRCP_Portal::url( $mnprcp_section['key'] . '/' . $mnprcp_post->ID );
			$mnprcp_live  = 'publish' === $mnprcp_post->post_status;
			$mnprcp_later = 'future' === $mnprcp_post->post_status;
			$mnprcp_view  = $mnprcp_live && is_post_type_viewable( $mnprcp_post->post_type ) ? get_permalink( $mnprcp_post ) : '';
			$mnprcp_meta  = '';
			if ( $d['date_field'] ) {
				$mnprcp_raw  = get_post_meta( $mnprcp_post->ID, $d['date_field']['name'], true );
				$mnprcp_meta = $mnprcp_raw ? MNPRCP_Portal_Content::format_date( $mnprcp_raw, $d['date_field']['type'] ) : '';
			}
			if ( '' === $mnprcp_meta ) {
				/* translators: %s: date. */
				$mnprcp_meta = sprintf( __( 'Updated %s', 'mnpr-client-portal' ), get_the_modified_date( '', $mnprcp_post ) );
			}
			?>
			<?php
			/**
			 * Filters the line under an entry's title in a section's list.
			 *
			 * @since 1.1.0
			 *
			 * @param string  $meta    Text, e.g. "Updated 9 November 2026".
			 * @param WP_Post $post    Entry.
			 * @param array   $section Section definition.
			 */
			$mnprcp_meta = (string) apply_filters( 'mnprcp_list_item_meta', $mnprcp_meta, $mnprcp_post, $mnprcp_section );
			?>
			<li class="mp-list-item">
				<a class="mp-list-main" href="<?php echo esc_url( $mnprcp_edit ); ?>">
					<?php if ( has_post_thumbnail( $mnprcp_post ) ) : ?>
						<?php
						echo get_the_post_thumbnail(
							$mnprcp_post,
							'thumbnail',
							array(
								'class' => 'mp-list-thumb',
								'alt'   => '',
							)
						);
						?>
					<?php endif; ?>
					<span class="mp-list-text">
						<span class="mp-list-title"><?php echo esc_html( '' !== $mnprcp_post->post_title ? $mnprcp_post->post_title : __( '(no title)', 'mnpr-client-portal' ) ); ?></span>
						<span class="mp-list-meta"><?php echo esc_html( $mnprcp_meta ); ?></span>
					</span>
					<?php if ( $mnprcp_live && isset( $mnprcp_changed[ (int) $mnprcp_post->ID ] ) ) : ?>
						<span class="mn-tag mn-tag-changes"><?php echo 'submitted' === $mnprcp_changed[ (int) $mnprcp_post->ID ] ? esc_html__( 'Waiting for approval', 'mnpr-client-portal' ) : esc_html__( 'Unpublished changes', 'mnpr-client-portal' ); ?></span>
					<?php endif; ?>
					<?php if ( $mnprcp_live ) : ?>
						<span class="mn-tag mn-tag-live"><?php esc_html_e( 'Live', 'mnpr-client-portal' ); ?></span>
					<?php elseif ( $mnprcp_later ) : ?>
						<span class="mn-tag mn-tag-draft"><?php esc_html_e( 'Scheduled', 'mnpr-client-portal' ); ?></span>
					<?php elseif ( 'pending' === $mnprcp_post->post_status ) : ?>
						<span class="mn-tag mn-tag-changes"><?php esc_html_e( 'Waiting for approval', 'mnpr-client-portal' ); ?></span>
					<?php else : ?>
						<span class="mn-tag mn-tag-draft"><?php esc_html_e( 'Draft', 'mnpr-client-portal' ); ?></span>
					<?php endif; ?>
				</a>
				<details class="mp-more">
					<summary class="mn-icon-btn" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: entry title. */ __( 'More actions for %s', 'mnpr-client-portal' ), $mnprcp_post->post_title ) ); ?>">
						<?php echo MNPRCP_Portal_View::icon( 'more' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
					</summary>
					<div class="mn-popover mp-more-menu">
						<a class="mn-popover-item" href="<?php echo esc_url( $mnprcp_edit ); ?>"><?php esc_html_e( 'Edit', 'mnpr-client-portal' ); ?></a>
						<?php if ( $mnprcp_view ) : ?>
							<a class="mn-popover-item" href="<?php echo esc_url( $mnprcp_view ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View on website', 'mnpr-client-portal' ); ?></a>
						<?php endif; ?>
						<?php if ( MNPRCP_Portal_Content::can_delete( $mnprcp_post, $mnprcp_section ) ) : ?>
							<a class="mn-popover-item is-danger" href="<?php echo esc_url( MNPRCP_Portal::url( $mnprcp_section['key'] . '/' . $mnprcp_post->ID . '/delete' ) ); ?>"><?php esc_html_e( 'Delete', 'mnpr-client-portal' ); ?></a>
						<?php endif; ?>
					</div>
				</details>
			</li>
		<?php endforeach; ?>
	</ul>

	<?php if ( $mnprcp_query->max_num_pages > 1 ) : ?>
		<nav class="mp-pager" aria-label="<?php esc_attr_e( 'Pages', 'mnpr-client-portal' ); ?>">
			<?php if ( $d['paged'] > 1 ) : ?>
				<a class="mp-btn" href="
				<?php
				echo esc_url(
					MNPRCP_Portal::url(
						$mnprcp_section['key'],
						array_filter(
							array(
								'pg' => $d['paged'] - 1,
								'q'  => $d['search'],
							)
						)
					)
				);
				?>
										">&larr; <?php esc_html_e( 'Previous', 'mnpr-client-portal' ); ?></a>
			<?php endif; ?>
			<span class="mp-muted">
				<?php
				/* translators: 1: current page, 2: total pages. */
				echo esc_html( sprintf( __( 'Page %1$d of %2$d', 'mnpr-client-portal' ), $d['paged'], $mnprcp_query->max_num_pages ) );
				?>
			</span>
			<?php if ( $d['paged'] < $mnprcp_query->max_num_pages ) : ?>
				<a class="mp-btn" href="
				<?php
				echo esc_url(
					MNPRCP_Portal::url(
						$mnprcp_section['key'],
						array_filter(
							array(
								'pg' => $d['paged'] + 1,
								'q'  => $d['search'],
							)
						)
					)
				);
				?>
										"><?php esc_html_e( 'Next', 'mnpr-client-portal' ); ?> &rarr;</a>
			<?php endif; ?>
		</nav>
	<?php endif; ?>
<?php endif; ?>
