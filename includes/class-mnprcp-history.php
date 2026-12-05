<?php
/**
 * Version history for pages, list items and Business details.
 *
 * Every save keeps a copy of what was saved, so an earlier version can be
 * looked at and restored. The table also holds drafts (see MNPRCP_Drafts),
 * which use the same object types and keys with a different status.
 *
 * Object types and keys:
 * - "page": the page key, e.g. "about_page".
 * - "site": always "site" (Business details).
 * - "post": the list item's post ID.
 *
 * @package MNPR_Client_Portal
 * @since   1.5.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Version history.
 */
class MNPRCP_History {

	/**
	 * Database schema version, stored in the mnprcp_db_version option.
	 */
	const DB_VERSION = '1';

	/**
	 * How many published versions to keep for each page, list item or Business details.
	 */
	const KEEP = 10;

	/**
	 * Set when a save is a restore, so the new version is labelled as one.
	 *
	 * @var string
	 */
	private static $note = '';

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'maybe_install' ), 0 );
		add_action( 'mnprcp_portal_saved', array( __CLASS__, 'record_post_after_save' ), 5, 2 );
		add_action( 'deleted_post', array( __CLASS__, 'forget_post' ) );
	}

	/**
	 * The table name.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'mnprcp_versions';
	}

	/**
	 * Create or update the table when the schema version changes.
	 */
	public static function maybe_install() {
		if ( get_option( 'mnprcp_db_version' ) === self::DB_VERSION ) {
			return;
		}
		self::install();
	}

	/**
	 * Create or update the table.
	 */
	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table   = self::table();
		$charset = $wpdb->get_charset_collate();
		dbDelta(
			"CREATE TABLE {$table} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				object_type varchar(20) NOT NULL DEFAULT '',
				object_key varchar(64) NOT NULL DEFAULT '',
				status varchar(20) NOT NULL DEFAULT 'published',
				data longtext NOT NULL,
				user_id bigint(20) unsigned NOT NULL DEFAULT 0,
				created datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
				note varchar(40) NOT NULL DEFAULT '',
				PRIMARY KEY  (id),
				KEY object (object_type,object_key,status)
			) {$charset};"
		);
		update_option( 'mnprcp_db_version', self::DB_VERSION );
	}

	/**
	 * Whether the table is there (it may not be on a site where installing failed).
	 *
	 * @return bool
	 */
	public static function ready() {
		static $ready = null;
		if ( null === $ready ) {
			$ready = get_option( 'mnprcp_db_version' ) === self::DB_VERSION;
		}
		return $ready;
	}

	/*
	 * ------------------------------------------------------------------
	 * Snapshots of what's live now.
	 * ------------------------------------------------------------------
	 */

	/**
	 * What a page holds now.
	 *
	 * @param array $page Page definition.
	 * @return array
	 */
	public static function page_snapshot( array $page ) {
		$values = array();
		foreach ( MNPRCP_Values::with_companions( $page['fields'] ) as $field ) {
			$values[ $field['name'] ] = MNPRCP_Values::get_page( $page, $field );
		}
		return array( 'values' => $values );
	}

	/**
	 * What Business details hold now.
	 *
	 * @return array
	 */
	public static function site_snapshot() {
		$values = array();
		foreach ( MNPRCP_Values::with_companions( MNPRCP_Config::get()['site_details']['fields'] ) as $field ) {
			$values[ $field['name'] ] = MNPRCP_Values::get_site( $field );
		}
		return array( 'values' => $values );
	}

	/**
	 * What a list item holds now.
	 *
	 * @param WP_Post $post    Post.
	 * @param array   $section Section definition.
	 * @return array
	 */
	public static function post_snapshot( $post, array $section ) {
		$values = array();
		foreach ( MNPRCP_Values::with_companions( $section['fields'] ) as $field ) {
			$values[ $field['name'] ] = MNPRCP_Values::get_post( $post->ID, $field );
		}
		return array(
			'title'     => $post->post_title,
			'content'   => $section['supports']['editor'] ? $post->post_content : '',
			'thumbnail' => (int) get_post_thumbnail_id( $post ),
			'values'    => $values,
		);
	}

	/*
	 * ------------------------------------------------------------------
	 * Recording.
	 * ------------------------------------------------------------------
	 */

	/**
	 * Keep what's there now as a starting version, the first time something
	 * is saved after history began (so that first change can be undone too).
	 *
	 * @param string $type Object type.
	 * @param string $key  Object key.
	 * @param array  $data Snapshot of what's live now.
	 * @param int    $when Unix time it was last saved, if known.
	 */
	public static function baseline( $type, $key, array $data, $when = 0 ) {
		if ( ! self::ready() || self::count( $type, $key ) || self::is_empty( $data ) ) {
			return;
		}
		self::insert( $type, $key, 'published', $data, 0, $when ? $when : time(), 'start' );
	}

	/**
	 * Keep a copy of what was just saved.
	 *
	 * @param string $type Object type.
	 * @param string $key  Object key.
	 * @param array  $data Snapshot of what was saved.
	 */
	public static function record( $type, $key, array $data ) {
		if ( ! self::ready() ) {
			return;
		}
		$latest = self::latest( $type, $key );
		if ( $latest && self::same( $latest['data'], $data ) ) {
			return;
		}
		self::insert( $type, $key, 'published', $data, get_current_user_id(), time(), self::$note );
		self::prune( $type, $key );
	}

	/**
	 * Baseline for a list item, called just before it's changed.
	 *
	 * @param WP_Post $post    Post.
	 * @param array   $section Section definition.
	 */
	public static function baseline_post( $post, array $section ) {
		if ( $post ) {
			self::baseline( 'post', (string) $post->ID, self::post_snapshot( $post, $section ), strtotime( $post->post_modified_gmt . ' UTC' ) );
		}
	}

	/**
	 * Record a list item once everything (title, values, main image) is saved.
	 *
	 * @param int   $post_id Post ID.
	 * @param array $section Section definition.
	 */
	public static function record_post_after_save( $post_id, array $section ) {
		$post = get_post( $post_id );
		if ( $post ) {
			self::record( 'post', (string) $post_id, self::post_snapshot( $post, $section ) );
		}
	}

	/**
	 * Remove a deleted list item's history.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function forget_post( $post_id ) {
		if ( ! self::ready() ) {
			return;
		}
		global $wpdb;
		$wpdb->delete(
			self::table(),
			array(
				'object_type' => 'post',
				'object_key'  => (string) $post_id,
			)
		); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/*
	 * ------------------------------------------------------------------
	 * Reading.
	 * ------------------------------------------------------------------
	 */

	/**
	 * Published versions, newest first.
	 *
	 * @param string $type Object type.
	 * @param string $key  Object key.
	 * @return array[] Each with id, data, user_id, created (Unix time) and note.
	 */
	public static function versions( $type, $key ) {
		if ( ! self::ready() ) {
			return array();
		}
		global $wpdb;
		$table = self::table();
		$rows  = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE object_type = %s AND object_key = %s AND status = 'published' ORDER BY id DESC LIMIT %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$type,
				(string) $key,
				self::KEEP
			),
			ARRAY_A
		);
		return array_map( array( __CLASS__, 'to_version' ), (array) $rows );
	}

	/**
	 * One version by ID, if it belongs to this page, item or Business details.
	 *
	 * @param string $type Object type.
	 * @param string $key  Object key.
	 * @param int    $id   Version ID.
	 * @return array|null
	 */
	public static function get( $type, $key, $id ) {
		if ( ! self::ready() ) {
			return null;
		}
		global $wpdb;
		$table = self::table();
		$row   = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE id = %d AND object_type = %s AND object_key = %s AND status = 'published'", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				(int) $id,
				$type,
				(string) $key
			),
			ARRAY_A
		);
		return $row ? self::to_version( $row ) : null;
	}

	/**
	 * The newest published version.
	 *
	 * @param string $type Object type.
	 * @param string $key  Object key.
	 * @return array|null
	 */
	public static function latest( $type, $key ) {
		$versions = self::versions( $type, $key );
		return $versions ? $versions[0] : null;
	}

	/**
	 * How many published versions there are.
	 *
	 * @param string $type Object type.
	 * @param string $key  Object key.
	 * @return int
	 */
	public static function count( $type, $key ) {
		if ( ! self::ready() ) {
			return 0;
		}
		global $wpdb;
		$table = self::table();
		return (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$table} WHERE object_type = %s AND object_key = %s AND status = 'published'", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$type,
				(string) $key
			)
		);
	}

	/**
	 * Names of the fields (and "_title", "_content", "_thumbnail") that differ
	 * between two snapshots.
	 *
	 * @param array $a Snapshot.
	 * @param array $b Snapshot.
	 * @return string[]
	 */
	public static function changed( array $a, array $b ) {
		$changed = array();
		foreach ( array( 'title', 'content', 'thumbnail' ) as $core ) {
			if ( ( isset( $a[ $core ] ) || isset( $b[ $core ] ) ) && self::normalise( isset( $a[ $core ] ) ? $a[ $core ] : '' ) !== self::normalise( isset( $b[ $core ] ) ? $b[ $core ] : '' ) ) {
				$changed[] = '_' . $core;
			}
		}
		$av    = isset( $a['values'] ) ? (array) $a['values'] : array();
		$bv    = isset( $b['values'] ) ? (array) $b['values'] : array();
		$names = array_unique( array_merge( array_keys( $av ), array_keys( $bv ) ) );
		foreach ( $names as $name ) {
			// Versions from before an image had a mobile version or focus point don't hold them, and restoring leaves them as they are.
			if ( ! array_key_exists( $name, $av ) && self::is_companion( $name ) ) {
				continue;
			}
			if ( self::normalise( isset( $av[ $name ] ) ? $av[ $name ] : '' ) !== self::normalise( isset( $bv[ $name ] ) ? $bv[ $name ] : '' ) ) {
				$changed[] = $name;
			}
		}
		return $changed;
	}

	/**
	 * Whether a value name is an image's mobile version or focus point.
	 *
	 * @param string $name Value name.
	 * @return bool
	 */
	private static function is_companion( $name ) {
		foreach ( array( MNPRCP_Values::MOBILE, MNPRCP_Values::FOCUS ) as $end ) {
			if ( strlen( $name ) > strlen( $end ) && substr( $name, -strlen( $end ) ) === $end ) {
				return true;
			}
		}
		return false;
	}

	/*
	 * ------------------------------------------------------------------
	 * Restoring.
	 * ------------------------------------------------------------------
	 */

	/**
	 * Put an earlier version of a page back. The restore is saved as a new version.
	 *
	 * @param array  $page    Page definition.
	 * @param array  $version Version (or a draft being published).
	 * @param string $note    Label for the new version: "restored", or empty when publishing a draft.
	 * @return array Errors keyed by field name (empty on success).
	 */
	public static function restore_page( array $page, array $version, $note = 'restored' ) {
		$values = self::values_for( $page['fields'], $version['data'] );
		return self::restoring(
			$page['fields'],
			$values,
			function () use ( $page, $values ) {
				return MNPRCP_Values::save_page( $page, $values );
			},
			$note
		);
	}

	/**
	 * Put an earlier version of Business details back.
	 *
	 * @param array  $version Version (or a draft being published).
	 * @param string $note    Label for the new version: "restored", or empty when publishing a draft.
	 * @return array Errors keyed by field name (empty on success).
	 */
	public static function restore_site( array $version, $note = 'restored' ) {
		$fields = MNPRCP_Config::get()['site_details']['fields'];
		$values = self::values_for( $fields, $version['data'] );
		return self::restoring(
			$fields,
			$values,
			function () use ( $values ) {
				return MNPRCP_Values::save_site( $values );
			},
			$note
		);
	}

	/**
	 * Put an earlier version of a list item back. Whether it's shown on the
	 * website stays as it is now.
	 *
	 * @param WP_Post $post    Post.
	 * @param array   $section Section definition.
	 * @param array   $version Version (or a draft being published).
	 * @param string  $note    Label for the new version: "restored", or empty when publishing a draft.
	 * @return array Errors keyed by field name (empty on success).
	 */
	public static function restore_post( $post, array $section, array $version, $note = 'restored' ) {
		$data   = $version['data'];
		$values = self::values_for( $section['fields'], $data );
		return self::restoring(
			$section['fields'],
			array_merge( $values, array( '_content' => isset( $data['content'] ) ? $data['content'] : '' ) ),
			function () use ( $post, $section, $data, $values ) {
				$prepared = MNPRCP_Values::prepare( $section['fields'], $values );
				if ( $prepared['errors'] ) {
					return $prepared['errors'];
				}
				$update = array( 'ID' => $post->ID );
				if ( $section['supports']['title'] && isset( $data['title'] ) ) {
					$update['post_title'] = $data['title'];
				} elseif ( ! $section['supports']['title'] ) {
					$update['post_title'] = MNPRCP_Portal_Content::auto_title( $section, $prepared['values'] );
				}
				if ( $section['supports']['editor'] && isset( $data['content'] ) ) {
					$update['post_content'] = MNPRCP_Rich_Text::clean( $data['content'] );
				}
				$result = wp_update_post( wp_slash( $update ), true );
				if ( is_wp_error( $result ) ) {
					return array( '_form' => array( $result->get_error_message() ) );
				}
				MNPRCP_Values::save_post( $post->ID, $section, $prepared['values'] );
				if ( $section['supports']['thumbnail'] ) {
					$thumb = isset( $data['thumbnail'] ) ? (int) $data['thumbnail'] : 0;
					if ( $thumb && wp_attachment_is_image( $thumb ) ) {
						set_post_thumbnail( $post->ID, $thumb );
					} else {
						delete_post_thumbnail( $post->ID );
					}
				}
				/** This action is documented in includes/portal/class-mnprcp-portal-content.php */
				do_action( 'mnprcp_portal_saved', $post->ID, $section, false );
				return array();
			},
			$note
		);
	}

	/**
	 * Run a restore: the version's own media and formatting are allowed, and
	 * the saved version is labelled as a restore.
	 *
	 * @param array    $fields Field definitions.
	 * @param array    $values Values being restored.
	 * @param callable $save   Does the saving; returns errors.
	 * @param string   $note   Label for the new version.
	 * @return array Errors.
	 */
	private static function restoring( array $fields, array $values, $save, $note = 'restored' ) {
		MNPRCP_Values::allow_media_in( $fields, $values );
		MNPRCP_Rich_Text::start( $values );
		self::$note = $note;
		try {
			$errors = call_user_func( $save );
		} finally {
			self::$note = '';
			MNPRCP_Rich_Text::stop();
		}
		return (array) $errors;
	}

	/**
	 * A version's values for the fields there are now. Fields added since get
	 * their default; fields removed since are left out.
	 *
	 * @param array $fields Field definitions.
	 * @param array $data   Snapshot.
	 * @return array
	 */
	public static function values_for( array $fields, array $data ) {
		$values = array();
		$stored = isset( $data['values'] ) ? (array) $data['values'] : array();
		foreach ( MNPRCP_Values::with_companions( $fields ) as $field ) {
			if ( array_key_exists( $field['name'], $stored ) ) {
				$values[ $field['name'] ] = $stored[ $field['name'] ];
			} elseif ( empty( $field['companion'] ) ) {
				// A companion (mobile version, focus point) missing from an older version stays as it is now.
				$values[ $field['name'] ] = MNPRCP_Values::fallback( $field );
			}
		}
		return $values;
	}

	/*
	 * ------------------------------------------------------------------
	 * Helpers.
	 * ------------------------------------------------------------------
	 */

	/**
	 * Save a row.
	 *
	 * @param string $type    Object type.
	 * @param string $key     Object key.
	 * @param string $status  "published" or a draft status.
	 * @param array  $data    Snapshot.
	 * @param int    $user_id Who saved it (0 if unknown).
	 * @param int    $time    Unix time.
	 * @param string $note    "start", "restored" or empty.
	 * @return int Row ID.
	 */
	public static function insert( $type, $key, $status, array $data, $user_id, $time, $note = '' ) {
		global $wpdb;
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			self::table(),
			array(
				'object_type' => $type,
				'object_key'  => (string) $key,
				'status'      => $status,
				'data'        => wp_json_encode( $data ),
				'user_id'     => (int) $user_id,
				'created'     => gmdate( 'Y-m-d H:i:s', (int) $time ),
				'note'        => $note,
			),
			array( '%s', '%s', '%s', '%s', '%d', '%s', '%s' )
		);
		return (int) $wpdb->insert_id;
	}

	/**
	 * Remove published versions beyond the number kept.
	 *
	 * @param string $type Object type.
	 * @param string $key  Object key.
	 */
	private static function prune( $type, $key ) {
		global $wpdb;
		$table = self::table();
		$keep  = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT id FROM {$table} WHERE object_type = %s AND object_key = %s AND status = 'published' ORDER BY id DESC LIMIT %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$type,
				(string) $key,
				self::KEEP
			)
		);
		if ( count( $keep ) < self::KEEP ) {
			return;
		}
		$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"DELETE FROM {$table} WHERE object_type = %s AND object_key = %s AND status = 'published' AND id < %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$type,
				(string) $key,
				(int) min( $keep )
			)
		);
	}

	/**
	 * Turn a database row into a version.
	 *
	 * @param array $row Row.
	 * @return array
	 */
	public static function to_version( array $row ) {
		$data = json_decode( (string) $row['data'], true );
		return array(
			'id'      => (int) $row['id'],
			'data'    => is_array( $data ) ? $data : array(),
			'user_id' => (int) $row['user_id'],
			'created' => (int) strtotime( $row['created'] . ' UTC' ),
			'note'    => (string) $row['note'],
			'status'  => (string) $row['status'],
		);
	}

	/**
	 * Whether two snapshots hold the same content.
	 *
	 * @param array $a Snapshot.
	 * @param array $b Snapshot.
	 * @return bool
	 */
	private static function same( array $a, array $b ) {
		return ! self::changed( $a, $b );
	}

	/**
	 * Whether a snapshot holds nothing at all (nothing worth keeping as a starting version).
	 *
	 * @param array $data Snapshot.
	 * @return bool
	 */
	private static function is_empty( array $data ) {
		foreach ( array( 'title', 'content', 'thumbnail' ) as $core ) {
			if ( ! empty( $data[ $core ] ) ) {
				return false;
			}
		}
		foreach ( isset( $data['values'] ) ? (array) $data['values'] : array() as $value ) {
			if ( '' !== self::normalise( $value ) && '[]' !== self::normalise( $value ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * A value in a form that compares reliably (numbers and strings alike).
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	private static function normalise( $value ) {
		if ( is_array( $value ) ) {
			return (string) wp_json_encode( self::stringify( $value ) );
		}
		return null === $value || false === $value ? '' : trim( (string) $value );
	}

	/**
	 * Cast every value in an array to a string, so "5" and 5 compare equal.
	 *
	 * @param array $value Array.
	 * @return array
	 */
	private static function stringify( array $value ) {
		foreach ( $value as $k => $v ) {
			$value[ $k ] = is_array( $v ) ? self::stringify( $v ) : ( null === $v || false === $v ? '' : (string) $v );
		}
		return $value;
	}

	/**
	 * Who saved a version, for display.
	 *
	 * @param array $version Version.
	 * @return string
	 */
	public static function who( array $version ) {
		if ( 'start' === $version['note'] ) {
			return __( 'Before history started', 'mnpr-client-portal' );
		}
		$user = $version['user_id'] ? get_userdata( $version['user_id'] ) : null;
		if ( ! $user ) {
			return __( 'Someone', 'mnpr-client-portal' );
		}
		return get_current_user_id() === $user->ID ? __( 'You', 'mnpr-client-portal' ) : $user->display_name;
	}
}
