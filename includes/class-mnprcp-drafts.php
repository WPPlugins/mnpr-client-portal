<?php
/**
 * Drafts: changes to live content that are saved but not published yet.
 *
 * A draft is kept in the version history table with the status "draft", one
 * per page, Business details or list item. Visitors keep seeing the live
 * content until the draft is published. While someone is previewing (see
 * MNPRCP_Preview), the website shows them the drafts instead.
 *
 * @package MNPR_Client_Portal
 * @since   1.5.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Saves, reads, publishes and discards drafts.
 */
class MNPRCP_Drafts {

	/**
	 * Status used for drafts in the versions table.
	 */
	const STATUS = 'draft';

	/**
	 * Drafts loaded for previewing, keyed "type:key" (null until loaded).
	 *
	 * @var array|null
	 */
	private static $all = null;

	/**
	 * The draft for an item.
	 *
	 * @param string $type "page", "site" or "post".
	 * @param string $key  Page key, "site" or post ID.
	 * @return array|null Draft with id, data, user_id, created and note; null if there isn't one.
	 */
	public static function get( $type, $key ) {
		if ( ! MNPRCP_History::ready() ) {
			return null;
		}
		global $wpdb;
		$table = MNPRCP_History::table();
		$row   = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE object_type = %s AND object_key = %s AND status = %s ORDER BY id DESC LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$type,
				(string) $key,
				self::STATUS
			),
			ARRAY_A
		);
		return $row ? MNPRCP_History::to_version( $row ) : null;
	}

	/**
	 * Save a draft, replacing any earlier draft of the same item.
	 *
	 * @param string $type "page", "site" or "post".
	 * @param string $key  Page key, "site" or post ID.
	 * @param array  $data Snapshot, in the same shape as a version.
	 * @return bool
	 */
	public static function save( $type, $key, array $data ) {
		if ( ! MNPRCP_History::ready() ) {
			return false;
		}
		self::discard( $type, $key );
		MNPRCP_History::insert( $type, $key, self::STATUS, $data, get_current_user_id(), time() );
		self::$all = null;

		/**
		 * Fires after a draft has been saved.
		 *
		 * @since 1.5.0
		 *
		 * @param string $type "page", "site" or "post".
		 * @param string $key  Page key, "site" or post ID.
		 * @param array  $data The draft.
		 */
		do_action( 'mnprcp_draft_saved', $type, (string) $key, $data );
		return true;
	}

	/**
	 * Throw a draft away. What's live stays as it is.
	 *
	 * @param string $type "page", "site" or "post".
	 * @param string $key  Page key, "site" or post ID.
	 */
	public static function discard( $type, $key ) {
		if ( ! MNPRCP_History::ready() ) {
			return;
		}
		global $wpdb;
		$wpdb->delete( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			MNPRCP_History::table(),
			array(
				'object_type' => $type,
				'object_key'  => (string) $key,
				'status'      => self::STATUS,
			)
		);
		self::$all = null;
	}

	/**
	 * Publish a draft: it becomes what's live, is added to the history, and
	 * the draft is removed.
	 *
	 * @param string $type "page", "site" or "post".
	 * @param string $key  Page key, "site" or post ID.
	 * @return array Errors keyed by field name (empty on success).
	 */
	public static function publish( $type, $key ) {
		$draft = self::get( $type, $key );
		if ( ! $draft ) {
			return array( '_form' => array( __( 'There are no unpublished changes to publish. They may have been published or discarded already.', 'mnpr-client-portal' ) ) );
		}
		$errors = array( '_form' => array( __( 'That can\'t be published any more.', 'mnpr-client-portal' ) ) );
		if ( 'page' === $type ) {
			$page = MNPRCP_Config::page( $key );
			if ( $page ) {
				$errors = MNPRCP_History::restore_page( $page, $draft, '' );
			}
		} elseif ( 'site' === $type ) {
			$errors = MNPRCP_History::restore_site( $draft, '' );
		} elseif ( 'post' === $type ) {
			$post    = get_post( (int) $key );
			$section = $post ? MNPRCP_Config::section_for_post_type( $post->post_type ) : null;
			if ( $section ) {
				$errors = MNPRCP_History::restore_post( $post, $section, $draft, '' );
			}
		}
		if ( ! $errors ) {
			self::discard( $type, $key );

			/**
			 * Fires after a draft has been published (from the portal form,
			 * the preview bar, an approval or an AI agent's publish-draft).
			 *
			 * @since 1.5.0
			 *
			 * @param string $type  "page", "site" or "post".
			 * @param string $key   Page key, "site" or post ID.
			 * @param array  $draft The draft that was published, including its approval state.
			 */
			do_action( 'mnprcp_draft_published', $type, (string) $key, $draft );
		}
		return $errors;
	}

	/**
	 * After changes were published from the form: the draft they came from
	 * is no longer needed.
	 *
	 * @param string $type "page", "site" or "post".
	 * @param string $key  Page key, "site" or post ID.
	 */
	public static function published_from_form( $type, $key ) {
		$draft = self::get( $type, $key );
		if ( ! $draft ) {
			return;
		}
		self::discard( $type, $key );
		/** This action is documented in includes/class-mnprcp-drafts.php */
		do_action( 'mnprcp_draft_published', $type, (string) $key, $draft );
	}

	/*
	 * ------------------------------------------------------------------
	 * Approval. The free plugin keeps track of it; whether changes need
	 * approval, and who approves them, is decided by an add-on (Pro) through
	 * the mnprcp_needs_approval filter. Without one, nothing needs approval.
	 * ------------------------------------------------------------------
	 */

	/**
	 * Whether the current user's changes to an item must be sent for
	 * approval instead of published.
	 *
	 * @param string     $type    "page", "site" or "post".
	 * @param string     $key     Page key, "site", or post ID (0 for a new entry).
	 * @param array|null $section For entries: the section.
	 * @return bool
	 */
	public static function needs_approval( $type, $key, $section = null ) {
		/**
		 * Filters whether the current user's changes to an item must be sent
		 * for approval instead of going live. Off unless an add-on turns it on.
		 *
		 * @since 1.5.0
		 *
		 * @param bool       $needed  Whether approval is needed.
		 * @param string     $type    "page", "site" or "post".
		 * @param string     $key     Page key, "site", or post ID (0 for a new entry).
		 * @param array|null $section For entries: the section.
		 */
		return (bool) apply_filters( 'mnprcp_needs_approval', false, $type, (string) $key, $section );
	}

	/**
	 * A draft's approval state.
	 *
	 * @param array|null $draft Draft.
	 * @return array status ("submitted", "returned" or ""), note, by (user ID), at (Unix time).
	 */
	public static function review( $draft ) {
		$review = is_array( $draft ) && isset( $draft['data']['_review'] ) && is_array( $draft['data']['_review'] ) ? $draft['data']['_review'] : array();
		return array(
			'status' => isset( $review['status'] ) ? (string) $review['status'] : '',
			'note'   => isset( $review['note'] ) ? (string) $review['note'] : '',
			'by'     => isset( $review['by'] ) ? (int) $review['by'] : 0,
			'at'     => isset( $review['at'] ) ? (int) $review['at'] : 0,
		);
	}

	/**
	 * Send changes for approval: they're saved as a draft marked "waiting
	 * for approval", and what's live stays as it is.
	 *
	 * @param string $type "page", "site" or "post".
	 * @param string $key  Page key, "site" or post ID.
	 * @param array  $data Snapshot.
	 * @return bool
	 */
	public static function submit( $type, $key, array $data ) {
		$data['_review'] = array(
			'status' => 'submitted',
			'by'     => get_current_user_id(),
			'at'     => time(),
		);
		if ( ! self::save( $type, $key, $data ) ) {
			return false;
		}

		/**
		 * Fires after changes have been sent for approval.
		 *
		 * @since 1.5.0
		 *
		 * @param string $type "page", "site" or "post".
		 * @param string $key  Page key, "site" or post ID.
		 * @param int    $by   Who sent them.
		 */
		do_action( 'mnprcp_draft_submitted', $type, (string) $key, get_current_user_id() );
		return true;
	}

	/**
	 * Send changes back without publishing them, with a note saying why.
	 * The draft stays, so the person can change it and send it again.
	 *
	 * @param string $type "page", "site" or "post".
	 * @param string $key  Page key, "site" or post ID.
	 * @param string $note Note for the person who sent them.
	 * @return bool
	 */
	public static function send_back( $type, $key, $note ) {
		$draft = self::get( $type, $key );
		if ( ! $draft ) {
			return false;
		}
		$before                  = self::review( $draft );
		$data                    = $draft['data'];
		$data['_review']         = array(
			'status' => 'returned',
			'note'   => sanitize_textarea_field( $note ),
			'by'     => get_current_user_id(),
			'at'     => time(),
		);
		$data['_review']['sent'] = $before['by'];
		global $wpdb;
		$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			MNPRCP_History::table(),
			array( 'data' => wp_json_encode( $data ) ),
			array( 'id' => $draft['id'] ),
			array( '%s' ),
			array( '%d' )
		);
		self::$all = null;

		/**
		 * Fires after changes have been sent back without being published.
		 *
		 * @since 1.5.0
		 *
		 * @param string $type    "page", "site" or "post".
		 * @param string $key     Page key, "site" or post ID.
		 * @param string $note    The note.
		 * @param int    $sent_by Who had sent them for approval (0 if unknown).
		 */
		do_action( 'mnprcp_draft_returned', $type, (string) $key, $data['_review']['note'], $before['by'] );
		return true;
	}

	/**
	 * Drafts waiting for approval, oldest first.
	 *
	 * @return array[] Each with type, key and the draft.
	 */
	public static function submitted() {
		if ( ! MNPRCP_History::ready() ) {
			return array();
		}
		global $wpdb;
		$table = MNPRCP_History::table();
		$rows  = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE status = %s ORDER BY id ASC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				self::STATUS
			),
			ARRAY_A
		);
		$out   = array();
		foreach ( (array) $rows as $row ) {
			$draft = MNPRCP_History::to_version( $row );
			if ( 'submitted' === self::review( $draft )['status'] ) {
				$out[] = array(
					'type'  => $row['object_type'],
					'key'   => $row['object_key'],
					'draft' => $draft,
				);
			}
		}
		return $out;
	}

	/**
	 * Whether the current user may work with an item's draft.
	 *
	 * @param string $type "page", "site" or "post".
	 * @param string $key  Page key, "site" or post ID.
	 * @return bool
	 */
	public static function user_can( $type, $key ) {
		if ( ! MNPRCP_Roles::can_use_portal() ) {
			return false;
		}
		if ( 'page' === $type ) {
			$page = MNPRCP_Config::page( $key );
			return $page && MNPRCP_Roles::can_manage_page( $page );
		}
		if ( 'site' === $type ) {
			return MNPRCP_Roles::can_manage_site_details();
		}
		if ( 'post' === $type ) {
			$post    = get_post( (int) $key );
			$section = $post ? MNPRCP_Config::section_for_post_type( $post->post_type ) : null;
			return $section && 'publish' === $post->post_status && MNPRCP_Roles::can_edit_post( $post, $section );
		}
		return false;
	}

	/**
	 * Every draft the current user may preview, keyed "type:key".
	 *
	 * @return array
	 */
	public static function all_for_preview() {
		if ( null !== self::$all ) {
			return self::$all;
		}
		self::$all = array();
		if ( ! MNPRCP_History::ready() ) {
			return self::$all;
		}
		global $wpdb;
		$table = MNPRCP_History::table();
		$rows  = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE status = %s ORDER BY id ASC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				self::STATUS
			),
			ARRAY_A
		);
		foreach ( (array) $rows as $row ) {
			if ( self::user_can( $row['object_type'], $row['object_key'] ) ) {
				$version = MNPRCP_History::to_version( $row );

				self::$all[ $row['object_type'] . ':' . $row['object_key'] ] = $version['data'];
			}
		}
		return self::$all;
	}

	/**
	 * A draft value for the website while previewing.
	 *
	 * @param string $type  "page", "site" or "post".
	 * @param string $key   Page key, "site" or post ID.
	 * @param array  $field Field definition.
	 * @param bool   $found Set to true when the item has a draft.
	 * @return mixed The draft value (or the field's default), or null without a draft.
	 */
	public static function preview_value( $type, $key, array $field, &$found ) {
		$found = false;
		$all   = self::all_for_preview();
		$id    = $type . ':' . $key;
		if ( ! isset( $all[ $id ] ) ) {
			return null;
		}
		$found  = true;
		$values = isset( $all[ $id ]['values'] ) ? (array) $all[ $id ]['values'] : array();
		if ( array_key_exists( $field['name'], $values ) ) {
			$type_obj = MNPRCP_Field_Types::get( $field['type'] );
			if ( ! ( $type_obj && $type_obj->is_empty( $values[ $field['name'] ] ) && 'toggle' !== $field['type'] ) ) {
				return $values[ $field['name'] ];
			}
		}
		return MNPRCP_Values::fallback( $field );
	}

	/**
	 * A list item's draft (title, content, thumbnail and values) while previewing.
	 *
	 * @param int $post_id Post ID.
	 * @return array|null
	 */
	public static function preview_post( $post_id ) {
		$all = self::all_for_preview();
		return isset( $all[ 'post:' . (int) $post_id ] ) ? $all[ 'post:' . (int) $post_id ] : null;
	}

	/**
	 * Post IDs that have a draft, for marking them in lists.
	 *
	 * @param int[] $post_ids Post IDs to check.
	 * @return array Approval state ("submitted", "returned" or "") keyed by post ID.
	 */
	public static function posts_with_drafts( array $post_ids ) {
		$post_ids = array_filter( array_map( 'absint', $post_ids ) );
		if ( ! $post_ids || ! MNPRCP_History::ready() ) {
			return array();
		}
		global $wpdb;
		$table = MNPRCP_History::table();
		$in    = implode( ',', $post_ids );
		$rows  = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE object_type = 'post' AND status = %s AND object_key IN ({$in})", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $in is a list of integers.
				self::STATUS
			),
			ARRAY_A
		);
		$out   = array();
		foreach ( (array) $rows as $row ) {
			$out[ (int) $row['object_key'] ] = self::review( MNPRCP_History::to_version( $row ) )['status'];
		}
		return $out;
	}

	/**
	 * Show the "unpublished changes" box at the top of a form.
	 *
	 * It sits outside the main form, with its own small form for Discard, so
	 * pressing Enter in a field never discards the draft.
	 *
	 * @param array  $draft  The draft.
	 * @param string $type   "page", "site" or "post".
	 * @param string $key    Page key, "site" or post ID.
	 * @param string $action Address the form posts to.
	 * @param string $nonce  The form's nonce action.
	 */
	public static function banner( array $draft, $type, $key, $action, $nonce ) {
		$review = self::review( $draft );
		$when   = wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $draft['created'] );
		?>
		<div class="mp-draft-banner<?php echo $review['status'] ? ' is-' . esc_attr( $review['status'] ) : ''; ?>" role="status">
			<div class="mp-draft-banner-text">
				<?php if ( 'submitted' === $review['status'] ) : ?>
					<strong><?php esc_html_e( 'Waiting for approval', 'mnpr-client-portal' ); ?></strong>
					<span>
						<?php
						echo esc_html(
							sprintf(
								/* translators: 1: date and time, 2: who sent the changes ("You" or a name). */
								__( 'Sent for approval on %1$s by %2$s. Visitors still see the live version until the changes are approved.', 'mnpr-client-portal' ),
								$when,
								MNPRCP_History::who( $draft )
							)
						);
						?>
					</span>
				<?php elseif ( 'returned' === $review['status'] ) : ?>
					<strong><?php esc_html_e( 'Sent back: not published', 'mnpr-client-portal' ); ?></strong>
					<span>
						<?php
						$by = get_userdata( $review['by'] );
						echo esc_html(
							sprintf(
								/* translators: %s: name of the person who sent the changes back. */
								__( '%s looked at these changes and sent them back. Change what\'s needed, then send them again.', 'mnpr-client-portal' ),
								$by ? $by->display_name : __( 'Someone', 'mnpr-client-portal' )
							)
						);
						?>
					</span>
					<?php if ( '' !== $review['note'] ) : ?>
						<span class="mp-draft-note"><?php echo nl2br( esc_html( $review['note'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped, then line breaks added. ?></span>
					<?php endif; ?>
				<?php else : ?>
					<strong><?php esc_html_e( 'You have unpublished changes', 'mnpr-client-portal' ); ?></strong>
					<span>
						<?php
						echo esc_html(
							sprintf(
								/* translators: 1: date and time the draft was saved, 2: who saved it ("You" or a name). */
								__( 'Saved as a draft on %1$s by %2$s. Visitors still see the live version until you publish.', 'mnpr-client-portal' ),
								$when,
								MNPRCP_History::who( $draft )
							)
						);
						?>
					</span>
				<?php endif; ?>
			</div>
			<div class="mp-draft-banner-actions">
				<a class="mp-btn mp-btn-small" href="<?php echo esc_url( MNPRCP_Preview::start_url( $type, $key ) ); ?>" target="_blank" rel="noopener"><?php echo MNPRCP_Portal_View::icon( 'eye' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?> <?php esc_html_e( 'Preview', 'mnpr-client-portal' ); ?></a>
				<form method="post" action="<?php echo esc_url( $action ); ?>" class="mp-draft-discard" data-mp-confirm="<?php esc_attr_e( 'Throw away these unpublished changes? What\'s live stays as it is.', 'mnpr-client-portal' ); ?>">
					<?php MNPRCP_Portal_View::nonce( $nonce ); ?>
					<button type="submit" name="mnprcp_draft" value="discard" class="mp-btn mp-btn-small mp-btn-quiet"><?php esc_html_e( 'Discard draft', 'mnpr-client-portal' ); ?></button>
				</form>
			</div>
			<?php
			/**
			 * Print more inside the unpublished changes box, such as approval buttons.
			 *
			 * @since 1.5.0
			 *
			 * @param array  $draft  The draft.
			 * @param string $type   "page", "site" or "post".
			 * @param string $key    Page key, "site" or post ID.
			 * @param array  $review Approval state.
			 */
			do_action( 'mnprcp_draft_banner_after', $draft, $type, (string) $key, $review );
			?>
		</div>
		<?php
	}
}
