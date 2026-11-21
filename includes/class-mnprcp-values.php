<?php
/**
 * Reads and writes field values.
 *
 * Section fields are stored as ordinary post meta using the field's name as
 * the meta key, so themes and page builders can read them directly. Site
 * details are stored as options named mnprcp_site_{name}.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Field value storage.
 */
class MNPRCP_Values {

	const SITE_OPTION_PREFIX = 'mnprcp_site_';

	/**
	 * Option name prefix for page values: mnprcp_page_{page key}__{field name}.
	 *
	 * @since 1.4.0
	 */
	const PAGE_OPTION_PREFIX = 'mnprcp_page_';

	/**
	 * Media IDs the current request may use even though the person didn't
	 * upload them: files just uploaded, and those already on the item being edited.
	 *
	 * @var array<int,bool>
	 */
	private static $allowed_media = array();

	/**
	 * Allow media IDs for this request.
	 *
	 * @param int|int[] $ids Attachment IDs.
	 */
	public static function allow_media( $ids ) {
		foreach ( (array) $ids as $id ) {
			if ( absint( $id ) ) {
				self::$allowed_media[ absint( $id ) ] = true;
			}
		}
	}

	/**
	 * Allow every media ID found in a set of saved values (including inside groups and repeaters).
	 *
	 * @param array $fields Field definitions.
	 * @param array $values Values keyed by field name.
	 */
	public static function allow_media_in( array $fields, array $values ) {
		foreach ( $fields as $field ) {
			$value = isset( $values[ $field['name'] ] ) ? $values[ $field['name'] ] : null;
			if ( in_array( $field['type'], array( 'image', 'file', 'gallery' ), true ) ) {
				self::allow_media( is_array( $value ) ? $value : array( $value ) );
			} elseif ( 'group' === $field['type'] && is_array( $value ) ) {
				self::allow_media_in( $field['sub_fields'], $value );
			} elseif ( 'repeater' === $field['type'] && is_array( $value ) ) {
				foreach ( $value as $row ) {
					if ( is_array( $row ) ) {
						self::allow_media_in( $field['sub_fields'], $row );
					}
				}
			}
		}
	}

	/**
	 * Whether the current person may put this media item into a field: it's allowed
	 * for this request, they uploaded it, or they could edit it anyway.
	 *
	 * @param int $id Attachment ID.
	 * @return bool
	 */
	public static function may_use_media( $id ) {
		$id = absint( $id );
		if ( isset( self::$allowed_media[ $id ] ) ) {
			return true;
		}
		$post = get_post( $id );
		if ( ! $post ) {
			return false;
		}
		$user = get_current_user_id();
		if ( $user && isset( $post->post_author ) && (int) $post->post_author === $user ) {
			return true;
		}
		return current_user_can( 'edit_post', $id );
	}

	/**
	 * Clean and check a single value against its field.
	 *
	 * @param array $field Field definition.
	 * @param mixed $value Clean value.
	 * @return string[] Errors.
	 */
	public static function check( array $field, $value ) {
		$type = MNPRCP_Field_Types::get( $field['type'] );
		if ( ! $type ) {
			return array();
		}
		if ( $type->is_empty( $value ) ) {
			return $field['required'] ? array( __( 'This field is required.', 'mnpr-client-portal' ) ) : array();
		}
		return $type->validate( $value, $field );
	}

	/**
	 * Clean and check a set of submitted values without saving.
	 *
	 * @param array $fields Field definitions.
	 * @param array $input  Raw submitted values keyed by field name.
	 * @return array{values:array,errors:array} Errors keyed by field name.
	 */
	public static function prepare( array $fields, array $input ) {
		$values = array();
		$errors = array();
		foreach ( $fields as $field ) {
			$type = MNPRCP_Field_Types::get( $field['type'] );
			if ( ! $type ) {
				continue;
			}
			$raw   = array_key_exists( $field['name'], $input ) ? $input[ $field['name'] ] : null;
			$clean = $type->sanitize( $raw, $field );
			$found = self::check( $field, $clean );

			$values[ $field['name'] ] = $clean;
			if ( $found ) {
				$errors[ $field['name'] ] = $found;
			}
		}
		return array(
			'values' => $values,
			'errors' => $errors,
		);
	}

	/**
	 * Save submitted values for a post. Nothing is saved if any value fails.
	 *
	 * @param int   $post_id Post ID.
	 * @param array $section Section definition.
	 * @param array $input   Raw values keyed by field name.
	 * @return array Errors keyed by field name (empty on success).
	 */
	public static function save_post( $post_id, array $section, array $input ) {
		$prepared = self::prepare( $section['fields'], $input );
		if ( $prepared['errors'] ) {
			return $prepared['errors'];
		}
		foreach ( $section['fields'] as $field ) {
			self::write_meta( $post_id, $field, $prepared['values'][ $field['name'] ] );
		}

		/**
		 * Fires after portal field values have been saved for a post.
		 *
		 * @param int   $post_id Post ID.
		 * @param array $section Section definition.
		 * @param array $values  Clean values keyed by field name.
		 */
		do_action( 'mnprcp_saved_post_values', $post_id, $section, $prepared['values'] );
		return array();
	}

	/**
	 * Save Site details. Nothing is saved if any value fails.
	 *
	 * @param array $input Raw values keyed by field name.
	 * @return array Errors keyed by field name (empty on success).
	 */
	public static function save_site( array $input ) {
		$fields   = MNPRCP_Config::get()['site_details']['fields'];
		$prepared = self::prepare( $fields, $input );
		if ( $prepared['errors'] ) {
			return $prepared['errors'];
		}
		foreach ( $fields as $field ) {
			$value = $prepared['values'][ $field['name'] ];
			$type  = MNPRCP_Field_Types::get( $field['type'] );
			if ( $type->is_empty( $value ) && 'toggle' !== $field['type'] ) {
				delete_option( self::SITE_OPTION_PREFIX . $field['name'] );
			} else {
				update_option( self::SITE_OPTION_PREFIX . $field['name'], $value, false );
			}
		}

		/**
		 * Fires after Site details have been saved.
		 *
		 * @param array $values Clean values keyed by field name.
		 */
		do_action( 'mnprcp_saved_site_values', $prepared['values'] );
		return array();
	}

	/**
	 * The option a page value is stored in.
	 *
	 * @since 1.4.0
	 *
	 * @param string $page_key   Page key.
	 * @param string $field_name Field name.
	 * @return string
	 */
	public static function page_option( $page_key, $field_name ) {
		return self::PAGE_OPTION_PREFIX . $page_key . '__' . $field_name;
	}

	/**
	 * Save a page's content. Nothing is saved if any value fails.
	 *
	 * @since 1.4.0
	 *
	 * @param array $page  Page definition.
	 * @param array $input Raw values keyed by field name.
	 * @return array Errors keyed by field name (empty on success).
	 */
	public static function save_page( array $page, array $input ) {
		$prepared = self::prepare( $page['fields'], $input );
		if ( $prepared['errors'] ) {
			return $prepared['errors'];
		}
		foreach ( $page['fields'] as $field ) {
			$value  = $prepared['values'][ $field['name'] ];
			$type   = MNPRCP_Field_Types::get( $field['type'] );
			$option = self::page_option( $page['key'], $field['name'] );
			if ( $type->is_empty( $value ) && 'toggle' !== $field['type'] ) {
				delete_option( $option );
			} else {
				update_option( $option, $value, false );
			}
		}
		update_option( 'mnprcp_page_saved_' . $page['key'], time(), false );

		/**
		 * Fires after a page's content has been saved.
		 *
		 * @since 1.4.0
		 *
		 * @param array $page   Page definition.
		 * @param array $values Clean values keyed by field name.
		 */
		do_action( 'mnprcp_saved_page_values', $page, $prepared['values'] );
		return array();
	}

	/**
	 * Read a page value.
	 *
	 * @since 1.4.0
	 *
	 * @param array $page  Page definition.
	 * @param array $field Field definition.
	 * @return mixed
	 */
	public static function get_page( array $page, array $field ) {
		$value = get_option( self::page_option( $page['key'], $field['name'] ), null );
		return null === $value ? self::fallback( $field ) : $value;
	}

	/**
	 * When a page was last saved.
	 *
	 * @since 1.4.0
	 *
	 * @param array $page Page definition.
	 * @return int Unix time, or 0 if never.
	 */
	public static function page_saved_time( array $page ) {
		return (int) get_option( 'mnprcp_page_saved_' . $page['key'], 0 );
	}

	/**
	 * Write one meta value, removing the key when the value is empty.
	 *
	 * @param int   $post_id Post ID.
	 * @param array $field   Field definition.
	 * @param mixed $value   Clean value.
	 */
	private static function write_meta( $post_id, array $field, $value ) {
		$type = MNPRCP_Field_Types::get( $field['type'] );
		if ( $type->is_empty( $value ) && 'toggle' !== $field['type'] ) {
			delete_post_meta( $post_id, $field['name'] );
			return;
		}
		update_post_meta( $post_id, $field['name'], $value );
	}

	/**
	 * Read a post value.
	 *
	 * @param int   $post_id Post ID.
	 * @param array $field   Field definition.
	 * @return mixed Stored value, or the field's default / empty value.
	 */
	public static function get_post( $post_id, array $field ) {
		$value = metadata_exists( 'post', $post_id, $field['name'] ) ? get_post_meta( $post_id, $field['name'], true ) : self::fallback( $field );

		/**
		 * Filters a field value read for a post, for example to read it from
		 * another plugin's data instead of post meta.
		 *
		 * @since 1.1.0
		 *
		 * @param mixed $value   Stored value (or the field's default).
		 * @param int   $post_id Post ID.
		 * @param array $field   Field definition.
		 */
		return apply_filters( 'mnprcp_post_value', $value, (int) $post_id, $field );
	}

	/**
	 * Read a Site details value.
	 *
	 * @param array $field Field definition.
	 * @return mixed
	 */
	public static function get_site( array $field ) {
		$value = get_option( self::SITE_OPTION_PREFIX . $field['name'], null );
		return null === $value ? self::fallback( $field ) : $value;
	}

	/**
	 * Default value for a field with nothing stored.
	 *
	 * @param array $field Field definition.
	 * @return mixed
	 */
	public static function fallback( array $field ) {
		if ( '' !== $field['default'] && array() !== $field['default'] ) {
			return $field['default'];
		}
		if ( MNPRCP_Field_Types::stores_array( $field ) ) {
			return array();
		}
		$type = MNPRCP_Field_Types::get( $field['type'] );
		return $type ? $type->empty_value() : '';
	}
}
