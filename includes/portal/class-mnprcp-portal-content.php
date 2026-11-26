<?php
/**
 * Portal content screens: lists, add/edit, delete and Site details.
 *
 * Portal users have no WordPress editing capabilities; every change goes
 * through these handlers, which check access, nonces and field values first.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Portal content controller.
 */
class MNPRCP_Portal_Content {

	const PER_PAGE = 20;

	/**
	 * Statuses the portal works with.
	 *
	 * @var string[]
	 */
	const STATUSES = array( 'publish', 'draft', 'pending', 'future', 'private' );

	/**
	 * List a section's entries.
	 *
	 * @param array $section Section definition.
	 */
	public static function listing( array $section ) {
		$search = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$paged  = isset( $_GET['pg'] ) ? max( 1, absint( $_GET['pg'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification

		$args = array(
			'post_type'           => $section['post_type'],
			'post_status'         => self::STATUSES,
			'posts_per_page'      => self::PER_PAGE,
			'paged'               => $paged,
			's'                   => $search,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => false,
		);
		if ( MNPRCP_Roles::own_only( $section ) ) {
			$args['author'] = get_current_user_id();
		}

		// Sort by the first date field if there is one (newest first), otherwise by date added.
		$date_field = self::first_field_of( $section, array( 'date', 'datetime' ) );
		if ( $date_field ) {
			$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
				'relation'   => 'OR',
				'mp_date'    => array(
					'key'     => $date_field['name'],
					'compare' => 'EXISTS',
				),
				'mp_no_date' => array(
					'key'     => $date_field['name'],
					'compare' => 'NOT EXISTS',
				),
			);
			$args['orderby']    = array(
				'mp_date' => 'DESC',
				'date'    => 'DESC',
			);
		}

		/**
		 * Filters the query used for a section's list in the portal.
		 *
		 * @param array $args    WP_Query arguments.
		 * @param array $section Section definition.
		 */
		$query = new WP_Query( apply_filters( 'mnprcp_list_query_args', $args, $section ) );

		MNPRCP_Portal_View::render(
			'list',
			array(
				'title'      => $section['label'],
				'nav'        => 'section-' . $section['key'],
				'section'    => $section,
				'query'      => $query,
				'search'     => $search,
				'paged'      => $paged,
				'date_field' => $date_field,
				'notice'     => self::notice_from_query(),
			)
		);
	}

	/**
	 * Add or edit an entry.
	 *
	 * @param array $section Section definition.
	 * @param int   $post_id Post ID, or 0 for a new entry.
	 */
	public static function edit( array $section, $post_id ) {
		$post = $post_id ? get_post( $post_id ) : null;
		if ( $post_id && ! MNPRCP_Roles::can_edit_post( $post, $section ) ) {
			MNPRCP_Portal_View::render( 'not-found', array( 'title' => __( 'Page not found', 'mnpr-client-portal' ) ), 404 );
		}

		$fields = $section['fields'];
		$errors = array();
		$core   = array(
			'title'     => $post ? $post->post_title : '',
			'content'   => $post ? $post->post_content : '',
			'thumbnail' => $post && get_post_thumbnail_id( $post ) ? (string) get_post_thumbnail_id( $post ) : '',
			'status'    => $post ? ( 'publish' === $post->post_status || 'future' === $post->post_status ? 'publish' : 'draft' ) : 'publish',
		);
		$values = array();
		foreach ( $fields as $field ) {
			$values[ $field['name'] ] = $post ? MNPRCP_Values::get_post( $post->ID, $field ) : MNPRCP_Values::fallback( $field );
		}

		if ( MNPRCP_Portal::is_post() ) {
			try {
				$result = self::handle_save( $section, $post, $fields );
			} finally {
				MNPRCP_Rich_Text::stop();
			}
			if ( isset( $result['redirect'] ) ) {
				MNPRCP_Portal::redirect( $section['key'], array( 'saved' => $result['redirect'] ) );
			}
			$errors = $result['errors'];
			$values = $result['values'];
			$core   = $result['core'];
		}

		MNPRCP_Portal_View::render(
			'edit',
			array(
				/* translators: %s: singular item name. */
				'title'   => $post ? sprintf( __( 'Edit %s', 'mnpr-client-portal' ), strtolower( $section['singular'] ) ) : sprintf( __( 'Add %s', 'mnpr-client-portal' ), strtolower( $section['singular'] ) ),
				'nav'     => 'section-' . $section['key'],
				'section' => $section,
				'post'    => $post,
				'fields'  => $fields,
				'values'  => $values,
				'core'    => $core,
				'errors'  => $errors,
				'action'  => MNPRCP_Portal::url( $section['key'] . '/' . ( $post ? $post->ID : 'new' ) ),
				'nonce'   => 'mnprcp_edit_' . $section['key'] . '_' . ( $post ? $post->ID : 0 ),
			)
		);
	}

	/**
	 * Process a submitted add/edit form.
	 *
	 * @param array        $section Section definition.
	 * @param WP_Post|null $post    Existing post, or null.
	 * @param array        $fields  Field definitions.
	 * @return array Either ['redirect' => 'created'|'updated'] or ['errors', 'values', 'core'].
	 */
	private static function handle_save( array $section, $post, array $fields ) {
		// Media already on this item may be kept, whoever uploaded it.
		if ( $post ) {
			$current = array();
			foreach ( $fields as $field ) {
				$current[ $field['name'] ] = MNPRCP_Values::get_post( $post->ID, $field );
			}
			MNPRCP_Values::allow_media_in( $fields, $current );
			MNPRCP_Values::allow_media( get_post_thumbnail_id( $post ) );
		}

		// Formatted text keeps to what the toolbar can create, plus anything this item already uses.
		MNPRCP_Rich_Text::start( $post ? array( $post->post_content, $current ) : array() );

		$errors   = array();
		$nonce_ok = isset( $_POST['_mnprcp_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_mnprcp_nonce'] ) ), 'mnprcp_edit_' . $section['key'] . '_' . ( $post ? $post->ID : 0 ) );

		// phpcs:disable WordPress.Security.ValidatedSanitizedInput -- each value is sanitised by its field type below.
		$input    = isset( $_POST['mnprcp'] ) && is_array( $_POST['mnprcp'] ) ? wp_unslash( $_POST['mnprcp'] ) : array();
		$raw_core = isset( $_POST['mnprcp_core'] ) && is_array( $_POST['mnprcp_core'] ) ? wp_unslash( $_POST['mnprcp_core'] ) : array();
		// phpcs:enable

		$core = array(
			'title'     => isset( $raw_core['title'] ) ? sanitize_text_field( $raw_core['title'] ) : '',
			'content'   => isset( $raw_core['content'] ) ? MNPRCP_Rich_Text::clean( $raw_core['content'] ) : '',
			'thumbnail' => isset( $raw_core['thumbnail'] ) ? (string) absint( $raw_core['thumbnail'] ) : '',
			'status'    => isset( $raw_core['status'] ) && 'draft' === $raw_core['status'] ? 'draft' : 'publish',
		);
		if ( '0' === $core['thumbnail'] ) {
			$core['thumbnail'] = '';
		}

		if ( ! $nonce_ok ) {
			$errors['_form'] = array( __( 'Your session timed out, so nothing was saved. Please try again.', 'mnpr-client-portal' ) );
		}

		// Uploads first, so their IDs are checked like any other value.
		$post_id = $post ? $post->ID : 0;
		if ( ! $errors ) {
			$files = isset( $_FILES['mnprcp_files'] ) ? MNPRCP_Uploads::tree( $_FILES['mnprcp_files'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			MNPRCP_Uploads::merge( $fields, $input, $files, $post_id, $errors );

			$core_files = isset( $_FILES['mnprcp_core_files'] ) ? MNPRCP_Uploads::tree( $_FILES['mnprcp_core_files'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			if ( $section['supports']['thumbnail'] && isset( $core_files['thumbnail'] ) && UPLOAD_ERR_NO_FILE !== $core_files['thumbnail']['error'] ) {
				$id = MNPRCP_Uploads::upload( $core_files['thumbnail'], $post_id, true, $message );
				if ( $id ) {
					$core['thumbnail'] = (string) $id;
				} else {
					$errors['_thumbnail'] = array( $message );
				}
			}
		}

		$prepared = MNPRCP_Values::prepare( $fields, $input );
		foreach ( $prepared['errors'] as $name => $msgs ) {
			$errors[ $name ] = array_merge( isset( $errors[ $name ] ) ? $errors[ $name ] : array(), $msgs );
		}

		if ( $section['supports']['title'] && '' === trim( $core['title'] ) ) {
			$errors['_title'] = array( __( 'This field is required.', 'mnpr-client-portal' ) );
		}
		if ( '' !== $core['thumbnail'] && ( ! wp_attachment_is_image( (int) $core['thumbnail'] ) || ! MNPRCP_Values::may_use_media( (int) $core['thumbnail'] ) ) ) {
			$errors['_thumbnail'] = array( __( 'Upload an image file.', 'mnpr-client-portal' ) );
			$core['thumbnail']    = '';
		}

		/**
		 * Filters the errors for an entry form, for checks across several fields.
		 * Return errors keyed by field name (or "_form"), each a list of messages.
		 *
		 * @since 1.1.0
		 *
		 * @param array $errors  Errors so far.
		 * @param array $values  Clean values keyed by field name.
		 * @param array $section Section definition.
		 * @param int   $post_id Post being edited (0 when new).
		 * @param array $core    Title, content, thumbnail and status.
		 */
		$errors = (array) apply_filters( 'mnprcp_validate_entry', $errors, $prepared['values'], $section, $post ? (int) $post->ID : 0, $core );

		if ( $errors ) {
			return array(
				'errors' => $errors,
				'values' => $prepared['values'],
				'core'   => $core,
			);
		}

		$title = $section['supports']['title'] ? $core['title'] : self::auto_title( $section, $prepared['values'] );
		$data  = array(
			'post_type'   => $section['post_type'],
			'post_title'  => $title,
			'post_status' => $core['status'],
		);
		if ( $section['supports']['editor'] ) {
			$data['post_content'] = $core['content'];
		}
		if ( $post ) {
			$data['ID'] = $post->ID;
			// Keep a scheduled post scheduled if it's still meant to be shown.
			if ( 'future' === $post->post_status && 'publish' === $core['status'] ) {
				$data['post_status'] = 'future';
			}
			$result = wp_update_post( wp_slash( $data ), true );
		} else {
			$data['post_author'] = get_current_user_id();
			$result              = wp_insert_post( wp_slash( $data ), true );
		}

		if ( is_wp_error( $result ) ) {
			return array(
				'errors' => array( '_form' => array( $result->get_error_message() ) ),
				'values' => $prepared['values'],
				'core'   => $core,
			);
		}

		$saved_id = (int) $result;
		MNPRCP_Values::save_post( $saved_id, $section, $prepared['values'] );

		if ( $section['supports']['thumbnail'] ) {
			if ( '' !== $core['thumbnail'] ) {
				set_post_thumbnail( $saved_id, (int) $core['thumbnail'] );
			} else {
				delete_post_thumbnail( $saved_id );
			}
		}

		/**
		 * Fires after an entry has been saved through the portal.
		 *
		 * @param int   $post_id Post ID.
		 * @param array $section Section definition.
		 * @param bool  $created Whether the entry was new.
		 */
		do_action( 'mnprcp_portal_saved', $saved_id, $section, ! $post );

		return array( 'redirect' => $post ? 'updated' : 'created' );
	}

	/**
	 * Confirm and delete (move to the bin) an entry.
	 *
	 * @param array $section Section definition.
	 * @param int   $post_id Post ID.
	 */
	public static function delete( array $section, $post_id ) {
		$post = get_post( $post_id );
		if ( ! MNPRCP_Roles::can_edit_post( $post, $section ) ) {
			MNPRCP_Portal_View::render( 'not-found', array( 'title' => __( 'Page not found', 'mnpr-client-portal' ) ), 404 );
		}

		$error = '';
		if ( MNPRCP_Portal::is_post() ) {
			if ( isset( $_POST['_mnprcp_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_mnprcp_nonce'] ) ), 'mnprcp_delete_' . $post->ID ) ) {
				wp_trash_post( $post->ID );

				/**
				 * Fires after an entry has been deleted through the portal.
				 *
				 * @param int   $post_id Post ID.
				 * @param array $section Section definition.
				 */
				do_action( 'mnprcp_portal_deleted', $post->ID, $section );
				MNPRCP_Portal::redirect( $section['key'], array( 'deleted' => 1 ) );
			}
			$error = __( 'Your session timed out, so nothing was deleted. Please try again.', 'mnpr-client-portal' );
		}

		MNPRCP_Portal_View::render(
			'delete',
			array(
				/* translators: %s: singular item name. */
				'title'   => sprintf( __( 'Delete %s', 'mnpr-client-portal' ), strtolower( $section['singular'] ) ),
				'nav'     => 'section-' . $section['key'],
				'section' => $section,
				'post'    => $post,
				'error'   => $error,
			)
		);
	}

	/**
	 * A page's form (content that appears once, such as the About page text).
	 *
	 * @since 1.4.0
	 *
	 * @param array $page Page definition.
	 */
	public static function page( array $page ) {
		$fields = $page['fields'];
		$values = array();
		foreach ( $fields as $field ) {
			$values[ $field['name'] ] = MNPRCP_Values::get_page( $page, $field );
		}
		$errors = array();
		MNPRCP_Values::allow_media_in( $fields, $values );

		if ( MNPRCP_Portal::is_post() ) {
			if ( ! ( isset( $_POST['_mnprcp_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_mnprcp_nonce'] ) ), 'mnprcp_page_' . $page['key'] ) ) ) {
				$errors['_form'] = array( __( 'Your session timed out, so nothing was saved. Please try again.', 'mnpr-client-portal' ) );
			} else {
				$input = isset( $_POST['mnprcp'] ) && is_array( $_POST['mnprcp'] ) ? wp_unslash( $_POST['mnprcp'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Each value is sanitised by its field type in MNPRCP_Values::prepare().
				$files = isset( $_FILES['mnprcp_files'] ) ? MNPRCP_Uploads::tree( $_FILES['mnprcp_files'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
				MNPRCP_Uploads::merge( $fields, $input, $files, 0, $errors );

				MNPRCP_Rich_Text::start( $values );
				try {
					$prepared = MNPRCP_Values::prepare( $fields, $input );
					foreach ( $prepared['errors'] as $name => $msgs ) {
						$errors[ $name ] = array_merge( isset( $errors[ $name ] ) ? $errors[ $name ] : array(), $msgs );
					}
					$values = $prepared['values'];
					if ( ! $errors ) {
						MNPRCP_Values::save_page( $page, $prepared['values'] );
					}
				} finally {
					MNPRCP_Rich_Text::stop();
				}
				if ( ! $errors ) {
					MNPRCP_Portal::redirect( $page['key'], array( 'saved' => 'updated' ) );
				}
			}
		}

		MNPRCP_Portal_View::render(
			'page',
			array(
				'title'  => $page['label'],
				'nav'    => 'page-' . $page['key'],
				'page'   => $page,
				'fields' => $fields,
				'values' => $values,
				'errors' => $errors,
				'notice' => self::notice_from_query(),
				'saved'  => MNPRCP_Values::page_saved_time( $page ),
			)
		);
	}

	/**
	 * Site details form.
	 */
	public static function site_details() {
		$config = MNPRCP_Config::get();
		$fields = $config['site_details']['fields'];
		if ( ! $fields || ! MNPRCP_Roles::can_manage_site_details() ) {
			MNPRCP_Portal_View::render( 'not-found', array( 'title' => __( 'Page not found', 'mnpr-client-portal' ) ), 404 );
		}

		$values = array();
		foreach ( $fields as $field ) {
			$values[ $field['name'] ] = MNPRCP_Values::get_site( $field );
		}
		$errors = array();
		MNPRCP_Values::allow_media_in( $fields, $values );

		if ( MNPRCP_Portal::is_post() ) {
			if ( ! ( isset( $_POST['_mnprcp_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_mnprcp_nonce'] ) ), 'mnprcp_site_details' ) ) ) {
				$errors['_form'] = array( __( 'Your session timed out, so nothing was saved. Please try again.', 'mnpr-client-portal' ) );
			} else {
				$input = isset( $_POST['mnprcp'] ) && is_array( $_POST['mnprcp'] ) ? wp_unslash( $_POST['mnprcp'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Each value is sanitised by its field type in MNPRCP_Values::prepare().
				$files = isset( $_FILES['mnprcp_files'] ) ? MNPRCP_Uploads::tree( $_FILES['mnprcp_files'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
				MNPRCP_Uploads::merge( $fields, $input, $files, 0, $errors );

				MNPRCP_Rich_Text::start( $values );
				try {
					$prepared = MNPRCP_Values::prepare( $fields, $input );
					foreach ( $prepared['errors'] as $name => $msgs ) {
						$errors[ $name ] = array_merge( isset( $errors[ $name ] ) ? $errors[ $name ] : array(), $msgs );
					}
					$values = $prepared['values'];

					if ( ! $errors ) {
						MNPRCP_Values::save_site( $prepared['values'] );
					}
				} finally {
					MNPRCP_Rich_Text::stop();
				}
				if ( ! $errors ) {
					MNPRCP_Portal::redirect( 'site-details', array( 'saved' => 'updated' ) );
				}
			}
		}

		MNPRCP_Portal_View::render(
			'site-details',
			array(
				'title'  => $config['site_details']['label'],
				'nav'    => 'site-details',
				'fields' => $fields,
				'values' => $values,
				'errors' => $errors,
				'notice' => self::notice_from_query(),
			)
		);
	}

	/**
	 * Make a title for sections without a title field, e.g. "The Fleece – 5 Dec 2026".
	 *
	 * Public since 1.2.0 (used by the abilities).
	 *
	 * @param array $section Section definition.
	 * @param array $values  Clean values.
	 * @return string
	 */
	public static function auto_title( array $section, array $values ) {
		$parts = array();
		foreach ( $section['fields'] as $field ) {
			$v = isset( $values[ $field['name'] ] ) ? $values[ $field['name'] ] : '';
			if ( is_array( $v ) || '' === trim( (string) $v ) ) {
				continue;
			}
			if ( in_array( $field['type'], array( 'text', 'email', 'phone', 'select', 'radio' ), true ) ) {
				$parts[] = $v;
			} elseif ( in_array( $field['type'], array( 'date', 'datetime' ), true ) ) {
				$parts[] = self::format_date( $v, $field['type'] );
			}
			if ( count( $parts ) >= 2 ) {
				break;
			}
		}
		/* translators: %s: singular item name. */
		return $parts ? implode( ' – ', $parts ) : sprintf( __( 'Untitled %s', 'mnpr-client-portal' ), strtolower( $section['singular'] ) );
	}

	/**
	 * The first field of one of the given types.
	 *
	 * @param array    $section Section definition.
	 * @param string[] $types   Field types.
	 * @return array|null
	 */
	public static function first_field_of( array $section, array $types ) {
		foreach ( $section['fields'] as $field ) {
			if ( in_array( $field['type'], $types, true ) ) {
				return $field;
			}
		}
		return null;
	}

	/**
	 * Format a stored date for display using the site's date format.
	 *
	 * @param string $value Stored value.
	 * @param string $type  date or datetime.
	 * @return string
	 */
	public static function format_date( $value, $type = 'date' ) {
		$ts = strtotime( $value );
		if ( ! $ts ) {
			return (string) $value;
		}
		$format = get_option( 'date_format' ) . ( 'datetime' === $type ? ' ' . get_option( 'time_format' ) : '' );
		return date_i18n( $format, $ts );
	}

	/**
	 * Success message from ?saved= / ?deleted= after a redirect.
	 *
	 * @return string
	 */
	private static function notice_from_query() {
		// phpcs:disable WordPress.Security.NonceVerification
		if ( isset( $_GET['saved'] ) ) {
			$saved = sanitize_key( $_GET['saved'] );
			return 'created' === $saved ? __( 'Added.', 'mnpr-client-portal' ) : __( 'Changes saved.', 'mnpr-client-portal' );
		}
		if ( isset( $_GET['deleted'] ) ) {
			return __( 'Deleted.', 'mnpr-client-portal' );
		}
		// phpcs:enable
		return '';
	}
}
