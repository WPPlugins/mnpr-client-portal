<?php
/**
 * Turns stored field values into HTML for the website.
 *
 * Used by the shortcodes, the blocks and automatic display on single pages.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Value formatter.
 */
class MNPRCP_Display {

	/**
	 * Field types a display format (such as "Doors %value%") can wrap: ones
	 * shown as a short piece of text.
	 *
	 * @since 1.5.0
	 */
	const FORMAT_TYPES = array( 'text', 'phone', 'number', 'email', 'url', 'select', 'radio', 'checkbox', 'toggle', 'date', 'datetime', 'time' );

	/**
	 * Format a value as HTML for the website.
	 *
	 * A field's display format (since 1.5.0) wraps the value in wording, such
	 * as "Doors %value%"; its "If empty, show" text is shown when there's no
	 * value. Pass plain => true to show the value on its own.
	 *
	 * @param array $field Field definition.
	 * @param mixed $value Stored value.
	 * @param array $args  Options: size (image size), link (bool), plain (bool, since 1.5.0),
	 *                     and for images mobile (attachment ID) and focus ("37% 20%") (since 1.5.0).
	 * @return string Safe HTML ('' when empty and there's no "If empty, show" text).
	 */
	public static function format( array $field, $value, array $args = array() ) {
		$args  = wp_parse_args(
			$args,
			array(
				'size'   => 'large',
				'link'   => true,
				'plain'  => false,
				'mobile' => 0,
				'focus'  => '',
			)
		);
		$html  = self::format_value( $field, $value, $args );
		$plain = ! empty( $args['plain'] );

		if ( '' === $html ) {
			return ! $plain && isset( $field['empty_text'] ) && '' !== $field['empty_text'] ? '<span class="mnprcp-empty">' . esc_html( $field['empty_text'] ) . '</span>' : '';
		}
		if ( ! $plain && ! empty( $field['format'] ) && false !== strpos( $field['format'], '%value%' ) && in_array( $field['type'], self::FORMAT_TYPES, true ) ) {
			$parts = explode( '%value%', $field['format'], 2 );
			$html  = esc_html( $parts[0] ) . $html . esc_html( $parts[1] );
		}
		return $html;
	}

	/**
	 * The value itself as HTML.
	 *
	 * @param array $field Field definition.
	 * @param mixed $value Stored value.
	 * @param array $args  Options.
	 * @return string Safe HTML ('' when empty).
	 */
	private static function format_value( array $field, $value, array $args ) {
		$type = MNPRCP_Field_Types::get( $field['type'] );
		if ( ! $type || ( $type->is_empty( $value ) && 'toggle' !== $field['type'] ) ) {
			return '';
		}

		switch ( $field['type'] ) {
			case 'text':
			case 'phone':
				if ( 'phone' === $field['type'] && $args['link'] ) {
					return '<a href="tel:' . esc_attr( preg_replace( '/[^0-9+]/', '', (string) $value ) ) . '">' . esc_html( $value ) . '</a>';
				}
				return esc_html( $value );

			case 'textarea':
				return nl2br( esc_html( $value ) );

			case 'rich_text':
				return wpautop( wp_kses_post( $value ) );

			case 'number':
				$decimals = false !== strpos( (string) $field['step'], '.' ) ? strlen( substr( strrchr( (string) $field['step'], '.' ), 1 ) ) : 0;
				return esc_html( number_format_i18n( (float) $value, $decimals ) );

			case 'email':
				return $args['link'] ? '<a href="mailto:' . esc_attr( antispambot( $value ) ) . '">' . esc_html( antispambot( $value ) ) . '</a>' : esc_html( $value );

			case 'url':
				if ( ! $args['link'] ) {
					return esc_html( $value );
				}
				$label = preg_replace( '#^https?://(www\.)?#', '', untrailingslashit( $value ) );
				return '<a href="' . esc_url( $value ) . '" target="_blank" rel="noopener">' . esc_html( $label ) . '</a>';

			case 'select':
			case 'radio':
			case 'checkbox':
				$labels = self::choice_labels( $field, (array) $value );
				return esc_html( implode( ', ', $labels ) );

			case 'toggle':
				if ( '1' === (string) $value ) {
					return esc_html( '' !== $field['on_label'] ? $field['on_label'] : __( 'Yes', 'mnpr-client-portal' ) );
				}
				return '' !== $field['off_label'] ? esc_html( $field['off_label'] ) : '';

			case 'date':
			case 'datetime':
				return esc_html( MNPRCP_Portal_Content::format_date( $value, $field['type'] ) );

			case 'time':
				$ts = strtotime( '2000-01-01 ' . $value );
				return esc_html( $ts ? date_i18n( get_option( 'time_format' ), $ts ) : $value );

			case 'image':
				return self::image( (int) $value, $args );

			case 'file':
				$url = wp_get_attachment_url( (int) $value );
				return $url ? '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( get_the_title( (int) $value ) ? get_the_title( (int) $value ) : wp_basename( $url ) ) . '</a>' : '';

			case 'gallery':
				$out = '';
				foreach ( (array) $value as $id ) {
					$full = wp_get_attachment_image_url( (int) $id, 'large' );
					$img  = wp_get_attachment_image( (int) $id, 'medium', false, array( 'loading' => 'lazy' ) );
					if ( $img ) {
						$out .= '<li>' . ( $args['link'] && $full ? '<a href="' . esc_url( $full ) . '">' . $img . '</a>' : $img ) . '</li>';
					}
				}
				return $out ? '<ul class="mnprcp-gallery">' . $out . '</ul>' : '';

			case 'video':
				$embed = wp_oembed_get( $value );
				return $embed ? '<div class="mnprcp-video">' . $embed . '</div>' : '<a href="' . esc_url( $value ) . '" target="_blank" rel="noopener">' . esc_html( $value ) . '</a>';

			case 'group':
				return self::definition_list( $field['sub_fields'], (array) $value, array_diff_key( $args, array( 'extras' => 1 ) ) );

			case 'repeater':
				return self::table( $field, (array) $value, array_diff_key( $args, array( 'extras' => 1 ) ) );
		}

		/**
		 * Format a value of a custom field type.
		 *
		 * @param string $html  HTML (empty by default).
		 * @param array  $field Field definition.
		 * @param mixed  $value Stored value.
		 * @param array  $args  Display options.
		 */
		return (string) apply_filters( 'mnprcp_format_' . $field['type'], '', $field, $value, $args );
	}

	/**
	 * An image, with its focus point and phone version when it has them (since 1.5.0).
	 *
	 * @param int   $id   Attachment ID.
	 * @param array $args Options: size, mobile, focus.
	 * @return string
	 */
	private static function image( $id, array $args ) {
		$attr  = array( 'class' => 'mnprcp-image' );
		$focus = MNPRCP_Values::clean_focus( (string) $args['focus'] );
		if ( '' !== $focus ) {
			// Wherever the design crops the image (object-fit: cover), the important part stays in view.
			$attr['style'] = 'object-position:' . $focus;
		}
		$img    = wp_get_attachment_image( $id, $args['size'], false, $attr );
		$mobile = absint( $args['mobile'] );
		if ( ! $img || ! $mobile || $mobile === $id || ! wp_attachment_is_image( $mobile ) ) {
			return $img;
		}
		$srcset = wp_get_attachment_image_srcset( $mobile, $args['size'] );
		if ( ! $srcset ) {
			$srcset = (string) wp_get_attachment_image_url( $mobile, $args['size'] );
		}
		if ( '' === $srcset ) {
			return $img;
		}
		self::enqueue_style();
		return '<picture class="mnprcp-picture mnprcp-has-mobile"><source media="' . esc_attr( self::mobile_media() ) . '" srcset="' . esc_attr( $srcset ) . '" sizes="100vw">' . $img . '</picture>';
	}

	/**
	 * The screens that get an image's mobile version.
	 *
	 * @since 1.5.0
	 *
	 * @return string Media query.
	 */
	public static function mobile_media() {
		/**
		 * Filters the screens that show an image's mobile version (phones by default).
		 *
		 * @since 1.5.0
		 *
		 * @param string $media Media query.
		 */
		return (string) apply_filters( 'mnprcp_mobile_media', '(max-width: 767px)' );
	}

	/**
	 * Labels for chosen values.
	 *
	 * @param array $field  Field definition.
	 * @param array $values Chosen values.
	 * @return string[]
	 */
	public static function choice_labels( array $field, array $values ) {
		$map = array();
		foreach ( $field['choices'] as $choice ) {
			$map[ $choice['value'] ] = $choice['label'];
		}
		$out = array();
		foreach ( $values as $v ) {
			$out[] = isset( $map[ $v ] ) ? $map[ $v ] : $v;
		}
		return $out;
	}

	/**
	 * A group as a definition list.
	 *
	 * @param array $fields Sub-fields.
	 * @param array $values Values.
	 * @param array $args   Display options.
	 * @return string
	 */
	public static function definition_list( array $fields, array $values, array $args = array() ) {
		$rows = '';
		foreach ( $fields as $sub ) {
			$sub_args = $args;
			if ( isset( $args['extras'][ $sub['name'] ] ) ) {
				$sub_args = array_merge( $args, $args['extras'][ $sub['name'] ] );
			}
			$html = self::format( $sub, isset( $values[ $sub['name'] ] ) ? $values[ $sub['name'] ] : '', $sub_args );
			if ( '' !== $html ) {
				$rows .= '<div class="mnprcp-dl-row mnprcp-f-' . esc_attr( $sub['name'] ) . '"><dt>' . esc_html( $sub['label'] ) . '</dt><dd>' . $html . '</dd></div>';
			}
		}
		return $rows ? '<dl class="mnprcp-dl">' . $rows . '</dl>' : '';
	}

	/**
	 * A repeater as a table (or a simple list when it has one sub-field).
	 *
	 * @param array $field Repeater field.
	 * @param array $rows  Rows.
	 * @param array $args  Display options.
	 * @return string
	 */
	private static function table( array $field, array $rows, array $args ) {
		$subs = $field['sub_fields'];
		if ( 1 === count( $subs ) ) {
			$items = '';
			foreach ( $rows as $row ) {
				$html = self::format( $subs[0], isset( $row[ $subs[0]['name'] ] ) ? $row[ $subs[0]['name'] ] : '', $args );
				if ( '' !== $html ) {
					$items .= '<li>' . $html . '</li>';
				}
			}
			return $items ? '<ul class="mnprcp-list-simple">' . $items . '</ul>' : '';
		}

		$head = '';
		foreach ( $subs as $sub ) {
			$head .= '<th scope="col">' . esc_html( $sub['label'] ) . '</th>';
		}
		$body = '';
		foreach ( $rows as $row ) {
			$body .= '<tr>';
			foreach ( $subs as $sub ) {
				$body .= '<td data-label="' . esc_attr( $sub['label'] ) . '">' . self::format( $sub, isset( $row[ $sub['name'] ] ) ? $row[ $sub['name'] ] : '', $args ) . '</td>';
			}
			$body .= '</tr>';
		}
		return '<table class="mnprcp-table"><thead><tr>' . $head . '</tr></thead><tbody>' . $body . '</tbody></table>';
	}

	/**
	 * Names of the fields set to appear in a place on the website.
	 *
	 * @param array  $section Section definition.
	 * @param string $where   'page' (automatic display on an item's page) or 'list'.
	 * @return string[]
	 */
	public static function shown_names( array $section, $where ) {
		$key   = 'list' === $where ? 'show_list' : 'show_page';
		$names = array();
		foreach ( $section['fields'] as $f ) {
			$on = isset( $f[ $key ] ) ? (bool) $f[ $key ] : ( 'show_page' === $key || ! in_array( $f['type'], MNPRCP_Validator::LONG_TYPES, true ) );
			if ( $on ) {
				$names[] = $f['name'];
			}
		}
		return $names;
	}

	/**
	 * Several fields of a post, labelled, e.g. for automatic display.
	 *
	 * @param int        $post_id Post ID.
	 * @param array      $section Section definition.
	 * @param array|null $names   Field names to include (null = all).
	 * @param array      $args    Display options.
	 * @return string
	 */
	public static function post_fields( $post_id, array $section, $names = null, array $args = array() ) {
		$fields = $section['fields'];
		if ( null !== $names ) {
			$by_name = array();
			foreach ( $fields as $f ) {
				$by_name[ $f['name'] ] = $f;
			}
			$fields = array();
			foreach ( $names as $n ) {
				if ( isset( $by_name[ $n ] ) ) {
					$fields[] = $by_name[ $n ];
				}
			}
		}
		$values = array();
		$extras = array();
		$get    = static function ( $f ) use ( $post_id ) {
			return MNPRCP_Values::get_post( $post_id, $f );
		};
		foreach ( $fields as $f ) {
			$values[ $f['name'] ] = MNPRCP_Values::get_post( $post_id, $f );
			if ( 'image' === $f['type'] ) {
				$extras[ $f['name'] ] = MNPRCP_Values::image_extras( $f, $get );
			}
		}
		return self::definition_list( $fields, $values, array_merge( $args, array( 'extras' => $extras ) ) );
	}

	/**
	 * Load the front-end stylesheet (only on pages that use it).
	 */
	public static function enqueue_style() {
		wp_enqueue_style( 'mnprcp-frontend', MNPRCP_URL . 'assets/frontend.css', array(), MNPRCP_Plugin::asset_version( 'frontend.css' ) );
		static $added = false;
		if ( ! $added ) {
			// A mobile version has its own framing, so the main image's focus point isn't used on it.
			wp_add_inline_style( 'mnprcp-frontend', '@media ' . wp_strip_all_tags( self::mobile_media() ) . '{.mnprcp-has-mobile .mnprcp-image{object-position:50% 50% !important}}' );
			$added = true;
		}
	}
}
