<?php
/**
 * Add or edit an entry.
 *
 * @package MNPR_Client_Portal
 * @var array $d Template data.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$mnprcp_section = $d['section'];
$mnprcp_errors  = $d['errors'];
$mnprcp_core    = $d['core'];
?>
<div class="mp-page-head">
	<p class="mp-crumb"><a href="<?php echo esc_url( MNPRCP_Portal::url( $mnprcp_section['key'] ) ); ?>">&larr; <?php echo esc_html( $mnprcp_section['label'] ); ?></a></p>
	<h1><?php echo esc_html( $d['title'] ); ?></h1>
</div>

<?php if ( ! empty( $d['notice'] ) ) : ?>
	<div class="mp-alert mp-alert-success mp-toast" role="status"><?php echo esc_html( $d['notice'] ); ?></div>
<?php endif; ?>
<?php if ( $mnprcp_errors ) : ?>
	<div class="mp-alert mp-alert-error" role="alert">
		<?php echo esc_html( isset( $mnprcp_errors['_form'] ) ? implode( ' ', $mnprcp_errors['_form'] ) : __( 'Nothing was saved yet. Please check the highlighted fields.', 'mnpr-client-portal' ) ); ?>
	</div>
<?php endif; ?>

<?php
/**
 * Filters the wording of the edit form's built-in fields for a section.
 *
 * @since 1.1.0
 *
 * @param array $labels  'title' and 'title_help' (the title field), 'status' and 'status_help' (the on/off switch).
 * @param array $section Section definition.
 */
$mnprcp_labels = array_merge(
	array(
		'title'       => __( 'Title', 'mnpr-client-portal' ),
		'title_help'  => '',
		'status'      => __( 'Show on the website', 'mnpr-client-portal' ),
		'status_help' => __( 'Switch this off to keep it hidden while you work on it.', 'mnpr-client-portal' ),
	),
	(array) apply_filters( 'mnprcp_edit_labels', array(), $mnprcp_section )
);
?>
<?php
if ( ! empty( $d['draft'] ) ) {
	MNPRCP_Drafts::banner( $d['draft'], 'post', (string) $d['post']->ID, $d['action'], $d['nonce'] );
}
?>
<form method="post" action="<?php echo esc_url( $d['action'] ); ?>" enctype="multipart/form-data" class="mp-form" data-mp-form novalidate>
	<?php MNPRCP_Portal_View::nonce( $d['nonce'] ); ?>

	<div class="mp-edit-grid">
	<div class="mp-card mp-edit-main">
		<?php if ( $mnprcp_section['supports']['title'] ) : ?>
			<div class="mp-field<?php echo isset( $mnprcp_errors['_title'] ) ? ' has-error' : ''; ?>">
				<label for="mp-core-title"><?php echo esc_html( $mnprcp_labels['title'] ); ?> <span class="mp-req" aria-hidden="true">*</span></label>
				<?php if ( '' !== (string) $mnprcp_labels['title_help'] ) : ?>
					<p class="mp-help" id="mp-core-title-help"><?php echo esc_html( $mnprcp_labels['title_help'] ); ?></p>
				<?php endif; ?>
				<input type="text" id="mp-core-title" name="mnprcp_core[title]" value="<?php echo esc_attr( $mnprcp_core['title'] ); ?>" required>
				<?php if ( isset( $mnprcp_errors['_title'] ) ) : ?>
					<p class="mp-error"><?php echo esc_html( implode( ' ', $mnprcp_errors['_title'] ) ); ?></p>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<?php
		MNPRCP_Form::fields(
			$d['fields'],
			$d['values'],
			array_diff_key( $mnprcp_errors, array_flip( array( '_form', '_title', '_thumbnail' ) ) )
		);
		?>

		<?php if ( $mnprcp_section['supports']['editor'] ) : ?>
			<div class="mp-field mp-field-rich_text">
				<label for="mp-core-content" id="mp-core-content-label"><?php esc_html_e( 'Description', 'mnpr-client-portal' ); ?></label>
				<?php MNPRCP_Form::rich_text( 'mp-core-content', 'mnprcp_core[content]', $mnprcp_core['content'] ); ?>
			</div>
		<?php endif; ?>

		<?php if ( $mnprcp_section['supports']['thumbnail'] ) : ?>
			<div class="mp-field mp-field-image<?php echo isset( $mnprcp_errors['_thumbnail'] ) ? ' has-error' : ''; ?>">
				<label for="mp-core-thumbnail"><?php esc_html_e( 'Main image', 'mnpr-client-portal' ); ?></label>
				<div class="mp-media" data-mp-media>
					<input type="hidden" name="mnprcp_core[thumbnail]" value="<?php echo esc_attr( $mnprcp_core['thumbnail'] ); ?>" data-mp-media-id>
					<div class="mp-media-current"<?php echo '' === $mnprcp_core['thumbnail'] ? ' hidden' : ''; ?>>
						<?php
						$mnprcp_src = '' !== $mnprcp_core['thumbnail'] ? wp_get_attachment_image_url( (int) $mnprcp_core['thumbnail'], 'medium' ) : '';
						if ( $mnprcp_src ) :
							?>
							<img src="<?php echo esc_url( $mnprcp_src ); ?>" alt="">
						<?php endif; ?>
						<button type="button" class="mp-btn mp-btn-small" data-mp-media-remove><?php esc_html_e( 'Remove', 'mnpr-client-portal' ); ?></button>
					</div>
					<input type="file" id="mp-core-thumbnail" name="mnprcp_core_files[thumbnail]" accept="image/jpeg,image/png,image/gif,image/webp,image/avif">
					<p class="mp-media-note" hidden></p>
				</div>
				<?php if ( isset( $mnprcp_errors['_thumbnail'] ) ) : ?>
					<p class="mp-error"><?php echo esc_html( implode( ' ', $mnprcp_errors['_thumbnail'] ) ); ?></p>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>

	<aside class="mp-edit-side">
		<div class="mp-card mp-publish">
			<?php $mnprcp_waiting = ! empty( $d['approval'] ) && empty( $d['drafts'] ); ?>
			<?php if ( $mnprcp_waiting ) : ?>
				<?php if ( $d['post'] && 'pending' === $d['post']->post_status ) : ?>
					<p class="mp-approval-state"><span class="mn-tag mn-tag-changes"><?php esc_html_e( 'Waiting for approval', 'mnpr-client-portal' ); ?></span></p>
				<?php endif; ?>
				<p class="mp-help"><?php esc_html_e( 'This list needs approval: it goes on the website once it\'s been approved.', 'mnpr-client-portal' ); ?></p>
			<?php else : ?>
				<input type="hidden" name="mnprcp_core[status]" value="draft">
				<label class="mp-switch" for="mp-core-status">
					<input type="checkbox" id="mp-core-status" name="mnprcp_core[status]" value="publish"<?php checked( 'publish', $mnprcp_core['status'] ); ?>>
					<span class="mp-switch-track" aria-hidden="true"></span>
					<span class="mp-switch-label"><?php echo esc_html( $mnprcp_labels['status'] ); ?></span>
				</label>
				<p class="mp-help"><?php echo esc_html( $mnprcp_labels['status_help'] ); ?></p>
			<?php endif; ?>

			<div class="mp-edit-save">
				<?php if ( ! empty( $d['drafts'] ) && ! empty( $d['approval'] ) ) : ?>
					<button type="submit" name="mnprcp_draft" value="submit" class="mp-btn mp-btn-primary"><?php esc_html_e( 'Send for approval', 'mnpr-client-portal' ); ?></button>
					<button type="submit" name="mnprcp_draft" value="save" class="mp-btn"><?php esc_html_e( 'Save as draft', 'mnpr-client-portal' ); ?></button>
				<?php elseif ( ! empty( $d['drafts'] ) ) : ?>
					<button type="submit" class="mp-btn mp-btn-primary"><?php esc_html_e( 'Publish changes', 'mnpr-client-portal' ); ?></button>
					<button type="submit" name="mnprcp_draft" value="save" class="mp-btn"><?php esc_html_e( 'Save as draft', 'mnpr-client-portal' ); ?></button>
				<?php elseif ( $mnprcp_waiting ) : ?>
					<button type="submit" class="mp-btn mp-btn-primary"><?php esc_html_e( 'Send for approval', 'mnpr-client-portal' ); ?></button>
				<?php else : ?>
					<button type="submit" class="mp-btn mp-btn-primary"><?php echo $d['post'] ? esc_html__( 'Save changes', 'mnpr-client-portal' ) : esc_html__( 'Add', 'mnpr-client-portal' ); ?></button>
				<?php endif; ?>
				<a href="<?php echo esc_url( MNPRCP_Portal::url( $mnprcp_section['key'] ) ); ?>" class="mp-btn"><?php esc_html_e( 'Cancel', 'mnpr-client-portal' ); ?></a>
			</div>
			<?php if ( ! empty( $d['drafts'] ) && ! empty( $d['approval'] ) ) : ?>
				<p class="mp-help mp-draft-help"><?php esc_html_e( 'This is live on the website. Changes here need approval before they go live; visitors keep seeing the live version until then.', 'mnpr-client-portal' ); ?></p>
			<?php elseif ( ! empty( $d['drafts'] ) ) : ?>
				<p class="mp-help mp-draft-help"><?php esc_html_e( 'This is live on the website. Save as draft keeps your changes hidden from visitors until you publish them, and lets you preview them first.', 'mnpr-client-portal' ); ?></p>
			<?php endif; ?>

			<?php if ( $d['post'] ) : ?>
				<p class="mp-edit-updated">
					<?php
					/* translators: %s: time since the entry was last changed, e.g. "5 minutes". */
					echo esc_html( sprintf( __( 'Last saved %s ago', 'mnpr-client-portal' ), human_time_diff( (int) get_post_modified_time( 'U', true, $d['post'] ) ) ) );
					?>
				</p>
				<div class="mp-edit-links">
					<?php if ( 'publish' === $d['post']->post_status && $mnprcp_section['public'] ) : ?>
						<a href="<?php echo esc_url( get_permalink( $d['post'] ) ); ?>" class="mp-link" target="_blank" rel="noopener"><?php echo MNPRCP_Portal_View::icon( 'external' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?> <?php esc_html_e( 'View on website', 'mnpr-client-portal' ); ?></a>
					<?php endif; ?>
					<a href="<?php echo esc_url( MNPRCP_Portal::url( $mnprcp_section['key'] . '/' . $d['post']->ID . '/history' ) ); ?>" class="mp-link"><?php echo MNPRCP_Portal_View::icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?> <?php esc_html_e( 'History', 'mnpr-client-portal' ); ?></a>
					<?php if ( ! empty( $d['deletable'] ) ) : ?>
						<a href="<?php echo esc_url( MNPRCP_Portal::url( $mnprcp_section['key'] . '/' . $d['post']->ID . '/delete' ) ); ?>" class="mp-link mp-link-danger"><?php esc_html_e( 'Delete', 'mnpr-client-portal' ); ?></a>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
		/**
		 * Print more in the side column of the edit form, under the save
		 * buttons (Pro shows Approve and Send back here for entries waiting).
		 *
		 * @since 1.5.0
		 *
		 * @param WP_Post|null $post    The entry (null when adding).
		 * @param array        $section Section definition.
		 */
		do_action( 'mnprcp_edit_side_after', $d['post'], $mnprcp_section );
		?>
	</aside>
	</div>
</form>
