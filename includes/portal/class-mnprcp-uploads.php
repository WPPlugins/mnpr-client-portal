<?php
/**
 * Handles image and file uploads from portal forms.
 *
 * Files arrive as mnprcp_files[...] mirroring the field structure. Each upload
 * becomes a media library item and its ID is put into the submitted values,
 * so the normal field checks then run on it.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Portal uploads.
 */
class MNPRCP_Uploads {

	/**
	 * Image file types allowed in image and gallery fields.
	 *
	 * @var array
	 */
	const IMAGE_MIMES = array(
		'jpg|jpeg|jpe' => 'image/jpeg',
		'png'          => 'image/png',
		'gif'          => 'image/gif',
		'webp'         => 'image/webp',
		'avif'         => 'image/avif',
	);

	/**
	 * Turn PHP's $_FILES layout (name/type/tmp_name split) into a tree of files.
	 *
	 * @param array|null $entry One $_FILES entry.
	 * @return array
	 */
	public static function tree( $entry ) {
		if ( ! is_array( $entry ) || ! isset( $entry['name'] ) ) {
			return array();
		}
		return self::walk( $entry['name'], $entry['type'], $entry['tmp_name'], $entry['error'], $entry['size'] );
	}

	/**
	 * Recursive helper for tree().
	 *
	 * @param mixed $name  Names.
	 * @param mixed $type  Types.
	 * @param mixed $tmp   Temp paths.
	 * @param mixed $error Error codes.
	 * @param mixed $size  Sizes.
	 * @return array
	 */
	private static function walk( $name, $type, $tmp, $error, $size ) {
		if ( ! is_array( $name ) ) {
			return array(
				'name'     => $name,
				'type'     => $type,
				'tmp_name' => $tmp,
				'error'    => (int) $error,
				'size'     => (int) $size,
				'__file'   => true,
			);
		}
		$out = array();
		foreach ( $name as $k => $v ) {
			$out[ $k ] = self::walk( $v, $type[ $k ], $tmp[ $k ], $error[ $k ], $size[ $k ] );
		}
		return $out;
	}

	/**
	 * Upload any files for a set of fields and put their IDs into the input.
	 *
	 * @param array $fields  Field definitions.
	 * @param array $input   Submitted values (changed in place).
	 * @param array $files   File tree for these fields.
	 * @param int   $post_id Post the files belong to (0 for Site details).
	 * @param array $errors  Upload errors keyed by field name (added to).
	 */
	public static function merge( array $fields, array &$input, array $files, $post_id, array &$errors ) {
		foreach ( MNPRCP_Values::with_companions( $fields ) as $field ) {
			$name = $field['name'];
			if ( ! isset( $files[ $name ] ) ) {
				continue;
			}
			$branch = $files[ $name ];

			switch ( $field['type'] ) {
				case 'image':
				case 'file':
					if ( self::is_file( $branch ) ) {
						$id = self::upload( $branch, $post_id, 'image' === $field['type'], $message );
						if ( $id ) {
							$input[ $name ] = (string) $id;
						} elseif ( $message ) {
							$errors[ $name ][] = $message;
						}
					}
					break;

				case 'gallery':
					$current = isset( $input[ $name ] ) && is_array( $input[ $name ] ) ? $input[ $name ] : array();
					foreach ( is_array( $branch ) ? $branch : array() as $file ) {
						if ( self::is_file( $file ) ) {
							$id = self::upload( $file, $post_id, true, $message );
							if ( $id ) {
								$current[] = (string) $id;
							} elseif ( $message ) {
								$errors[ $name ][] = $message;
							}
						}
					}
					$input[ $name ] = $current;
					break;

				case 'group':
					$sub = isset( $input[ $name ] ) && is_array( $input[ $name ] ) ? $input[ $name ] : array();
					self::merge( $field['sub_fields'], $sub, is_array( $branch ) ? $branch : array(), $post_id, $errors );
					$input[ $name ] = $sub;
					break;

				case 'repeater':
					$rows = isset( $input[ $name ] ) && is_array( $input[ $name ] ) ? $input[ $name ] : array();
					foreach ( is_array( $branch ) ? $branch : array() as $i => $row_files ) {
						$row = isset( $rows[ $i ] ) && is_array( $rows[ $i ] ) ? $rows[ $i ] : array();
						self::merge( $field['sub_fields'], $row, is_array( $row_files ) ? $row_files : array(), $post_id, $errors );
						$rows[ $i ] = $row;
					}
					$input[ $name ] = $rows;
					break;
			}
		}
	}

	/**
	 * Whether a tree node is a single submitted file (not "no file chosen").
	 *
	 * @param mixed $node Tree node.
	 * @return bool
	 */
	private static function is_file( $node ) {
		return is_array( $node ) && ! empty( $node['__file'] ) && UPLOAD_ERR_NO_FILE !== $node['error'];
	}

	/**
	 * Upload one file into the media library.
	 *
	 * @param array       $file     File info.
	 * @param int         $post_id  Parent post.
	 * @param bool        $image    Whether it must be an image.
	 * @param string|null $message  Set to an error message on failure.
	 * @return int Attachment ID, or 0 on failure.
	 */
	public static function upload( array $file, $post_id, $image, &$message = null ) {
		$message = '';

		if ( UPLOAD_ERR_OK !== $file['error'] ) {
			$message = in_array( $file['error'], array( UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ), true )
				/* translators: 1: file name, 2: maximum upload size, e.g. 8 MB. */
				? sprintf( __( '%1$s is too big. The largest file you can upload is %2$s.', 'mnpr-client-portal' ), $file['name'], size_format( wp_max_upload_size() ) )
				/* translators: %s: file name. */
				: sprintf( __( '%s couldn\'t be uploaded. Please try again.', 'mnpr-client-portal' ), $file['name'] );
			return 0;
		}
		if ( ! is_uploaded_file( $file['tmp_name'] ) ) {
			/* translators: %s: file name. */
			$message = sprintf( __( '%s couldn\'t be uploaded. Please try again.', 'mnpr-client-portal' ), $file['name'] );
			return 0;
		}

		if ( $image ) {
			$check = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'], self::IMAGE_MIMES );
			if ( empty( $check['type'] ) ) {
				/* translators: %s: file name. */
				$message = sprintf( __( '%s isn\'t an image. Upload a JPG, PNG, GIF or WebP file.', 'mnpr-client-portal' ), $file['name'] );
				return 0;
			}
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$id = media_handle_sideload(
			array(
				'name'     => sanitize_file_name( $file['name'] ),
				'tmp_name' => $file['tmp_name'],
			),
			(int) $post_id
		);

		if ( is_wp_error( $id ) ) {
			/* translators: 1: file name, 2: reason. */
			$message = sprintf( __( '%1$s couldn\'t be uploaded: %2$s', 'mnpr-client-portal' ), $file['name'], $id->get_error_message() );
			return 0;
		}
		MNPRCP_Values::allow_media( (int) $id );
		return (int) $id;
	}
}
