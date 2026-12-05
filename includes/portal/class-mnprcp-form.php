<?php
/**
 * Draws portal form inputs for every field type.
 *
 * Values post back as mnprcp[...] and files as mnprcp_files[...], both
 * mirroring the field structure (including group and repeater nesting).
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Portal form renderer.
 */
class MNPRCP_Form {

	/**
	 * Draw a list of fields.
	 *
	 * @param array $fields Field definitions.
	 * @param array $values Values keyed by field name.
	 * @param array $errors Errors keyed by field name (top level only).
	 * @param array $path   Name path of the parent (empty at top level).
	 */
	public static function fields( array $fields, array $values, array $errors = array(), array $path = array() ) {
		echo '<div class="mp-grid">';
		foreach ( $fields as $field ) {
			$value = array_key_exists( $field['name'], $values ) ? $values[ $field['name'] ] : MNPRCP_Values::fallback( $field );
			$errs  = isset( $errors[ $field['name'] ] ) ? (array) $errors[ $field['name'] ] : array();
			// An image's mobile version and focus point are drawn inside the image field (since 1.5.0).
			if ( 'image' === $field['type'] && ! $path ) {
				foreach ( MNPRCP_Values::companions( array( $field ) ) as $companion ) {
					$field[ '_' . $companion['companion'] ] = array(
						'field' => $companion,
						'value' => array_key_exists( $companion['name'], $values ) ? $values[ $companion['name'] ] : '',
					);
					if ( isset( $errors[ $companion['name'] ] ) ) {
						$errs = array_merge( $errs, (array) $errors[ $companion['name'] ] );
					}
				}
			}
			self::field( $field, $value, $errs, array_merge( $path, array( $field['name'] ) ) );
		}
		echo '</div>';
	}

	/**
	 * Draw one field with its label, help text and errors.
	 *
	 * @param array    $field  Field definition.
	 * @param mixed    $value  Current value.
	 * @param string[] $errors Errors for this field.
	 * @param array    $path   Name path.
	 */
	public static function field( array $field, $value, array $errors, array $path ) {
		$id      = self::id( $path );
		$classes = array( 'mp-field', 'mp-field-' . $field['type'], 'mp-w-' . (int) $field['width'] );
		if ( $errors ) {
			$classes[] = 'has-error';
		}
		$fieldset = in_array( $field['type'], array( 'radio', 'checkbox', 'group', 'repeater', 'gallery' ), true );
		$help_id  = $id . '-help';

		echo '<div class="' . esc_attr( implode( ' ', $classes ) ) . '">';
		if ( $fieldset ) {
			echo '<fieldset' . ( '' !== $field['instructions'] ? ' aria-describedby="' . esc_attr( $help_id ) . '"' : '' ) . '><legend>' . esc_html( $field['label'] ) . ( $field['required'] ? self::required_mark() : '' ) . '</legend>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- required_mark() is static markup.
		} elseif ( 'toggle' !== $field['type'] ) {
			echo '<label for="' . esc_attr( $id ) . '" id="' . esc_attr( $id ) . '-label">' . esc_html( $field['label'] ) . ( $field['required'] ? self::required_mark() : '' ) . '</label>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- required_mark() is static markup.
		}

		if ( '' !== $field['instructions'] ) {
			echo '<p class="mp-help" id="' . esc_attr( $help_id ) . '">' . esc_html( $field['instructions'] ) . '</p>';
		}

		self::input( $field, $value, $path, $id );

		foreach ( $errors as $message ) {
			echo '<p class="mp-error">' . esc_html( $message ) . '</p>';
		}
		if ( $fieldset ) {
			echo '</fieldset>';
		}
		echo '</div>';
	}

	/**
	 * Draw the input itself.
	 *
	 * @param array  $field Field definition.
	 * @param mixed  $value Current value.
	 * @param array  $path  Name path.
	 * @param string $id    Element ID.
	 */
	private static function input( array $field, $value, array $path, $id ) {
		$name     = self::name( $path );
		$required = $field['required'] ? ' required' : '';
		$scalar   = is_array( $value ) ? '' : (string) $value;

		switch ( $field['type'] ) {
			case 'text':
				printf(
					'<input type="text" id="%1$s" name="%2$s" value="%3$s"%4$s%5$s%6$s>',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( $scalar ),
					$field['maxlength'] > 0 ? ' maxlength="' . (int) $field['maxlength'] . '"' : '',
					'' !== $field['placeholder'] ? ' placeholder="' . esc_attr( $field['placeholder'] ) . '"' : '',
					$required // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static attribute.
				);
				break;

			case 'textarea':
				printf(
					'<textarea id="%1$s" name="%2$s" rows="%3$d"%4$s%5$s>%6$s</textarea>',
					esc_attr( $id ),
					esc_attr( $name ),
					(int) $field['rows'],
					$field['maxlength'] > 0 ? ' maxlength="' . (int) $field['maxlength'] . '"' : '',
					$required, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static attribute.
					esc_textarea( $scalar )
				);
				break;

			case 'rich_text':
				self::rich_text( $id, $name, $scalar );
				break;

			case 'number':
				printf(
					'<input type="number" id="%1$s" name="%2$s" value="%3$s" step="%4$s"%5$s%6$s%7$s inputmode="decimal">',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( $scalar ),
					esc_attr( $field['step'] ),
					'' !== $field['min'] ? ' min="' . esc_attr( $field['min'] ) . '"' : '',
					'' !== $field['max'] ? ' max="' . esc_attr( $field['max'] ) . '"' : '',
					$required // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static attribute.
				);
				break;

			case 'email':
				printf( '<input type="email" id="%1$s" name="%2$s" value="%3$s" autocomplete="email"%4$s>', esc_attr( $id ), esc_attr( $name ), esc_attr( $scalar ), $required ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				break;

			case 'url':
			case 'video':
				// Plain text so "example.com" is accepted; https:// is added on save.
				printf(
					'<input type="text" inputmode="url" id="%1$s" name="%2$s" value="%3$s" placeholder="%4$s"%5$s>',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( $scalar ),
					esc_attr( 'video' === $field['type'] ? 'https://www.youtube.com/watch?v=…' : 'https://' ),
					$required // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static attribute.
				);
				break;

			case 'phone':
				printf( '<input type="tel" id="%1$s" name="%2$s" value="%3$s" autocomplete="tel"%4$s>', esc_attr( $id ), esc_attr( $name ), esc_attr( $scalar ), $required ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				break;

			case 'select':
				$multiple = ! empty( $field['multiple'] );
				$chosen   = array_map( 'strval', (array) $value );
				printf( '<select id="%1$s" name="%2$s"%3$s%4$s>', esc_attr( $id ), esc_attr( $name . ( $multiple ? '[]' : '' ) ), $multiple ? ' multiple' : '', $required ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				if ( ! $multiple ) {
					echo '<option value="">' . esc_html__( 'Choose…', 'mnpr-client-portal' ) . '</option>';
				}
				foreach ( $field['choices'] as $choice ) {
					printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $choice['value'] ), selected( in_array( $choice['value'], $chosen, true ), true, false ), esc_html( $choice['label'] ) );
				}
				echo '</select>';
				break;

			case 'radio':
			case 'checkbox':
				$is_cb  = 'checkbox' === $field['type'];
				$chosen = array_map( 'strval', (array) $value );
				echo '<div class="mp-choices">';
				foreach ( $field['choices'] as $i => $choice ) {
					printf(
						'<label class="mp-check"><input type="%1$s" name="%2$s" value="%3$s"%4$s%5$s> %6$s</label>',
						$is_cb ? 'checkbox' : 'radio',
						esc_attr( $name . ( $is_cb ? '[]' : '' ) ),
						esc_attr( $choice['value'] ),
						checked( in_array( $choice['value'], $chosen, true ), true, false ),
						( ! $is_cb && $field['required'] && 0 === $i ) ? ' required' : '',
						esc_html( $choice['label'] )
					);
				}
				echo '</div>';
				break;

			case 'toggle':
				printf(
					'<input type="hidden" name="%1$s" value="0"><label class="mp-switch" for="%2$s"><input type="checkbox" id="%2$s" name="%1$s" value="1"%3$s><span class="mp-switch-track" aria-hidden="true"></span><span class="mp-switch-label">%4$s%5$s</span></label>',
					esc_attr( $name ),
					esc_attr( $id ),
					checked( '1', $scalar, false ),
					esc_html( $field['label'] ),
					$field['required'] ? self::required_mark() : '' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static markup.
				);
				break;

			case 'date':
				printf( '<input type="date" id="%1$s" name="%2$s" value="%3$s"%4$s>', esc_attr( $id ), esc_attr( $name ), esc_attr( $scalar ), $required ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				break;

			case 'time':
				printf( '<input type="time" id="%1$s" name="%2$s" value="%3$s"%4$s>', esc_attr( $id ), esc_attr( $name ), esc_attr( $scalar ), $required ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				break;

			case 'datetime':
				printf( '<input type="datetime-local" id="%1$s" name="%2$s" value="%3$s"%4$s>', esc_attr( $id ), esc_attr( $name ), esc_attr( str_replace( ' ', 'T', $scalar ) ), $required ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				break;

			case 'image':
			case 'file':
				self::media( $field, $scalar, $path, $id );
				break;

			case 'gallery':
				self::gallery( $field, is_array( $value ) ? $value : array(), $path, $id );
				break;

			case 'group':
				self::fields( $field['sub_fields'], is_array( $value ) ? $value : array(), array(), $path );
				break;

			case 'repeater':
				self::repeater( $field, is_array( $value ) ? array_values( $value ) : array(), $path, $id );
				break;

			default:
				/**
				 * Draw the input for a custom field type.
				 *
				 * @param array  $field Field definition.
				 * @param mixed  $value Current value.
				 * @param string $name  Input name.
				 * @param string $id    Element ID.
				 */
				do_action( 'mnprcp_render_field_' . $field['type'], $field, $value, $name, $id );
		}
	}

	/**
	 * Simple formatted-text editor (bold, italic, link, lists).
	 *
	 * The visible area is editable; a hidden textarea carries the HTML. The toolbar
	 * only offers formatting the site's theme styles itself (bold, italic, lists and
	 * links), and MNPRCP_Rich_Text keeps saved content to the same list. Without
	 * JavaScript the textarea is shown.
	 *
	 * @param string $id    Element ID.
	 * @param string $name  Input name.
	 * @param string $value HTML.
	 */
	public static function rich_text( $id, $name, $value ) {
		// Command => [ text or icon:name, label ]. A null entry adds a divider.
		$buttons = array(
			'bold'                => array( 'B', __( 'Bold', 'mnpr-client-portal' ) ),
			'italic'              => array( 'I', __( 'Italic', 'mnpr-client-portal' ) ),
			'sep1'                => null,
			'insertUnorderedList' => array( 'icon:list', __( 'Bulleted list', 'mnpr-client-portal' ) ),
			'insertOrderedList'   => array( 'icon:list-ol', __( 'Numbered list', 'mnpr-client-portal' ) ),
			'sep2'                => null,
			'createLink'          => array( 'icon:link', __( 'Add link', 'mnpr-client-portal' ) ),
			'unlink'              => array( 'icon:unlink', __( 'Remove link', 'mnpr-client-portal' ) ),
		);
		echo '<div class="mp-rich" data-mp-rich>';
		echo '<div class="mp-rich-bar" role="toolbar" aria-label="' . esc_attr__( 'Formatting', 'mnpr-client-portal' ) . '" hidden>';
		foreach ( $buttons as $cmd => $b ) {
			if ( null === $b ) {
				echo '<span class="mp-rich-sep" aria-hidden="true"></span>';
				continue;
			}
			$face = 0 === strpos( $b[0], 'icon:' ) ? MNPRCP_Portal_View::icon( substr( $b[0], 5 ) ) : esc_html( $b[0] );
			printf(
				'<button type="button" data-cmd="%1$s" title="%2$s" aria-label="%2$s" aria-pressed="false">%3$s</button>',
				esc_attr( $cmd ),
				esc_attr( $b[1] ),
				$face // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped text or static SVG.
			);
		}
		echo '</div>';
		echo '<div class="mp-rich-link" hidden>';
		echo '<label class="mp-sr" for="' . esc_attr( $id ) . '-link">' . esc_html__( 'Web address for the link', 'mnpr-client-portal' ) . '</label>';
		echo '<input type="text" inputmode="url" id="' . esc_attr( $id ) . '-link" placeholder="https://">';
		echo '<button type="button" class="mp-btn mp-btn-small mp-btn-primary" data-link-add>' . esc_html__( 'Add link', 'mnpr-client-portal' ) . '</button>';
		echo '<button type="button" class="mp-btn mp-btn-small" data-link-cancel>' . esc_html__( 'Cancel', 'mnpr-client-portal' ) . '</button>';
		echo '</div>';
		echo '<div class="mp-rich-area" contenteditable="true" role="textbox" aria-multiline="true" aria-labelledby="' . esc_attr( $id ) . '-label" hidden></div>';
		printf( '<textarea id="%1$s" name="%2$s" rows="8" class="mp-rich-source">%3$s</textarea>', esc_attr( $id ), esc_attr( $name ), esc_textarea( $value ) );
		echo '</div>';
	}

	/**
	 * Image or file picker with preview and remove.
	 *
	 * @param array  $field Field definition.
	 * @param string $value Attachment ID.
	 * @param array  $path  Name path.
	 * @param string $id    Element ID.
	 */
	private static function media( array $field, $value, array $path, $id ) {
		$is_image = 'image' === $field['type'];
		$att_id   = absint( $value );
		echo '<div class="mp-media" data-mp-media>';
		printf( '<input type="hidden" name="%1$s" value="%2$s" data-mp-media-id>', esc_attr( self::name( $path ) ), $att_id ? (int) $att_id : '' );

		echo '<div class="mp-media-current"' . ( $att_id ? '' : ' hidden' ) . '>';
		if ( $att_id ) {
			if ( $is_image ) {
				$src = wp_get_attachment_image_url( $att_id, 'medium' );
				if ( $src ) {
					echo '<img src="' . esc_url( $src ) . '" alt="">';
				}
			} else {
				$url = wp_get_attachment_url( $att_id );
				echo '<a href="' . esc_url( (string) $url ) . '" target="_blank" rel="noopener">' . esc_html( wp_basename( (string) get_attached_file( $att_id ) ) ) . '</a>';
			}
		}
		echo '<button type="button" class="mp-btn mp-btn-small" data-mp-media-remove>' . esc_html__( 'Remove', 'mnpr-client-portal' ) . '</button>';
		echo '</div>';

		printf(
			'<input type="file" id="%1$s" name="%2$s"%3$s%4$s>',
			esc_attr( $id ),
			esc_attr( self::name( $path, 'mnprcp_files' ) ),
			$is_image ? ' accept="image/jpeg,image/png,image/gif,image/webp,image/avif"' : ( '' !== $field['mime_types'] ? ' accept="' . esc_attr( '.' . implode( ',.', array_map( 'trim', explode( ',', $field['mime_types'] ) ) ) ) . '"' : '' ),
			( $field['required'] && ! $att_id ) ? ' required' : ''
		);
		echo '<p class="mp-media-note" hidden></p>';

		if ( $is_image && ! empty( $field['_focus'] ) ) {
			self::focus_picker( $field['_focus']['field'], (string) $field['_focus']['value'], $att_id );
		}
		echo '</div>';

		if ( $is_image && ! empty( $field['_mobile'] ) ) {
			$mobile = $field['_mobile']['field'];
			$mid    = self::id( array( $mobile['name'] ) );
			echo '<div class="mp-media-mobile">';
			echo '<label for="' . esc_attr( $mid ) . '">' . esc_html__( 'Mobile version (optional)', 'mnpr-client-portal' ) . '</label>';
			echo '<p class="mp-help">' . esc_html__( 'For phones. An upright or closer-cropped photo usually works best. If you leave this empty, phones show the main image.', 'mnpr-client-portal' ) . '</p>';
			self::media( $mobile, (string) absint( $field['_mobile']['value'] ), array( $mobile['name'] ), $mid );
			echo '</div>';
		}
	}

	/**
	 * Tap the most important point of an image (since 1.5.0). Designs that
	 * crop the image keep that point in view.
	 *
	 * @param array  $focus  The focus companion field.
	 * @param string $value  Current focus point ("37% 20%").
	 * @param int    $att_id Current image.
	 */
	private static function focus_picker( array $focus, $value, $att_id ) {
		$value = MNPRCP_Values::clean_focus( $value );
		$parts = '' !== $value ? explode( ' ', $value ) : array( '50%', '50%' );
		$src   = $att_id ? wp_get_attachment_image_url( $att_id, 'medium_large' ) : '';
		echo '<div class="mp-focus" data-mp-focus' . ( $src ? '' : ' hidden' ) . '>';
		printf( '<input type="hidden" name="%1$s" value="%2$s" data-mp-focus-value>', esc_attr( self::name( array( $focus['name'] ) ) ), esc_attr( $value ) );
		echo '<p class="mp-focus-label">' . esc_html__( 'Tap the most important part of the photo, such as a face. Where the website crops the photo to fit, it keeps that part in view.', 'mnpr-client-portal' ) . '</p>';
		echo '<div class="mp-focus-frame" data-mp-focus-frame role="button" tabindex="0" aria-label="' . esc_attr__( 'Choose the most important part of the photo', 'mnpr-client-portal' ) . '">';
		echo '<img src="' . esc_url( (string) $src ) . '" alt="" draggable="false">';
		echo '<span class="mp-focus-dot" style="left:' . esc_attr( $parts[0] ) . ';top:' . esc_attr( $parts[1] ) . '"' . ( '' === $value ? ' hidden' : '' ) . '></span>';
		echo '</div>';
		echo '<button type="button" class="mp-btn mp-btn-small mp-btn-quiet" data-mp-focus-reset' . ( '' === $value ? ' hidden' : '' ) . '>' . esc_html__( 'Use the middle instead', 'mnpr-client-portal' ) . '</button>';
		echo '</div>';
	}

	/**
	 * Gallery: current images (remove/reorder) plus a multiple file picker.
	 *
	 * @param array  $field Field definition.
	 * @param array  $ids   Attachment IDs.
	 * @param array  $path  Name path.
	 * @param string $id    Element ID.
	 */
	private static function gallery( array $field, array $ids, array $path, $id ) {
		$name = self::name( $path ) . '[]';
		echo '<div class="mp-gallery" data-mp-gallery>';
		echo '<ul class="mp-gallery-list">';
		foreach ( $ids as $att_id ) {
			$src = wp_get_attachment_image_url( (int) $att_id, 'thumbnail' );
			if ( ! $src ) {
				continue;
			}
			echo '<li class="mp-gallery-item">';
			printf( '<input type="hidden" name="%1$s" value="%2$d">', esc_attr( $name ), (int) $att_id );
			echo '<img src="' . esc_url( $src ) . '" alt="">';
			echo '<span class="mp-gallery-tools">';
			echo '<button type="button" data-mp-move="up" aria-label="' . esc_attr__( 'Move left', 'mnpr-client-portal' ) . '">&larr;</button>';
			echo '<button type="button" data-mp-move="down" aria-label="' . esc_attr__( 'Move right', 'mnpr-client-portal' ) . '">&rarr;</button>';
			echo '<button type="button" data-mp-remove aria-label="' . esc_attr__( 'Remove', 'mnpr-client-portal' ) . '">&times;</button>';
			echo '</span></li>';
		}
		echo '</ul>';
		printf(
			'<label class="mp-btn mp-btn-small mp-file-btn" for="%1$s">%2$s</label><input type="file" id="%1$s" name="%3$s" multiple accept="image/jpeg,image/png,image/gif,image/webp,image/avif" class="mp-file-hidden">',
			esc_attr( $id ),
			esc_html__( 'Add images', 'mnpr-client-portal' ),
			esc_attr( self::name( $path, 'mnprcp_files' ) . '[]' )
		);
		echo '<p class="mp-media-note" hidden></p>';
		echo '</div>';
	}

	/**
	 * Repeater: rows of sub-fields with add, remove and reorder.
	 *
	 * @param array  $field Field definition.
	 * @param array  $rows  Current rows.
	 * @param array  $path  Name path.
	 * @param string $id    Element ID.
	 */
	private static function repeater( array $field, array $rows, array $path, $id ) {
		$label = '' !== $field['button_label'] ? $field['button_label'] : __( 'Add row', 'mnpr-client-portal' );

		// Each nesting level gets its own placeholder (__I1__, __I2__) so adding an
		// outer row never disturbs the placeholders of repeaters inside it.
		$depth = 1;
		foreach ( $path as $segment ) {
			if ( ctype_digit( (string) $segment ) || preg_match( '/^__I\d+__$/', (string) $segment ) ) {
				++$depth;
			}
		}
		$placeholder = '__I' . $depth . '__';

		printf( '<div class="mp-repeater" data-mp-repeater data-max="%1$d" data-placeholder="%2$s">', (int) $field['max'], esc_attr( $placeholder ) );
		echo '<div class="mp-rows">';
		foreach ( $rows as $i => $row ) {
			self::repeater_row( $field, is_array( $row ) ? $row : array(), array_merge( $path, array( (string) $i ) ) );
		}
		echo '</div>';

		echo '<template>';
		self::repeater_row( $field, array(), array_merge( $path, array( $placeholder ) ) );
		echo '</template>';

		echo '<button type="button" class="mp-btn mp-btn-small" data-mp-add-row>' . MNPRCP_Portal_View::icon( 'plus' ) . ' ' . esc_html( $label ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
		echo '</div>';
	}

	/**
	 * One repeater row.
	 *
	 * @param array $field Repeater field.
	 * @param array $row   Row values.
	 * @param array $path  Name path including the row index.
	 */
	private static function repeater_row( array $field, array $row, array $path ) {
		echo '<div class="mp-row">';
		echo '<div class="mp-row-tools">';
		echo '<button type="button" data-mp-move="up" aria-label="' . esc_attr__( 'Move up', 'mnpr-client-portal' ) . '">&uarr;</button>';
		echo '<button type="button" data-mp-move="down" aria-label="' . esc_attr__( 'Move down', 'mnpr-client-portal' ) . '">&darr;</button>';
		echo '<button type="button" data-mp-remove aria-label="' . esc_attr__( 'Remove row', 'mnpr-client-portal' ) . '">&times;</button>';
		echo '</div>';
		self::fields( $field['sub_fields'], $row, array(), $path );
		echo '</div>';
	}

	/**
	 * Input name from a path, e.g. mnprcp[price_list][0][item].
	 *
	 * @param array  $path Name path.
	 * @param string $base Base name.
	 * @return string
	 */
	public static function name( array $path, $base = 'mnprcp' ) {
		return $base . '[' . implode( '][', $path ) . ']';
	}

	/**
	 * Element ID from a path.
	 *
	 * @param array $path Name path.
	 * @return string
	 */
	public static function id( array $path ) {
		return 'mp-f-' . implode( '-', $path );
	}

	/**
	 * Marker shown next to required labels.
	 *
	 * @return string
	 */
	private static function required_mark() {
		return ' <span class="mp-req" aria-hidden="true">*</span><span class="mp-sr"> ' . esc_html__( '(required)', 'mnpr-client-portal' ) . '</span>';
	}
}
