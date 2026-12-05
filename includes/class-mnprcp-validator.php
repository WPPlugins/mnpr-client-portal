<?php
/**
 * Checks and normalises a portal setup.
 *
 * Every setup passes through here, whether it comes from the database, an
 * import or the admin screens, so the rest of the plugin can trust its shape.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Setup validator.
 */
class MNPRCP_Validator {

	/**
	 * Field types that hold long or several values, so lists leave them out by default.
	 *
	 * @var string[]
	 */
	const LONG_TYPES = array( 'gallery', 'repeater', 'group', 'rich_text', 'textarea', 'file' );

	/**
	 * Post types a new section may not use.
	 *
	 * @var string[]
	 */
	const RESERVED_POST_TYPES = array(
		'post',
		'page',
		'attachment',
		'revision',
		'nav_menu_item',
		'custom_css',
		'customize_changeset',
		'oembed_cache',
		'user_request',
		'wp_block',
		'wp_template',
		'wp_template_part',
		'wp_global_styles',
		'wp_navigation',
		'wp_font_family',
		'wp_font_face',
		'action',
		'author',
		'order',
		'theme',
		'product',
		'shop_order',
		'shop_coupon',
	);

	/**
	 * Field names that clash with a post's own title and content.
	 *
	 * @var string[]
	 */
	const RESERVED_FIELD_NAMES = array( 'title', 'content', 'excerpt', 'status', 'id', 'ID', 'author', 'date', 'slug', 'type' );

	/**
	 * Section keys used by portal pages (/portal/login/ etc.).
	 *
	 * @var string[]
	 */
	const RESERVED_SECTION_KEYS = array( 'login', 'logout', 'lost_password', 'reset_password', 'account', 'site_details', 'assets', 'new', 'preview' );

	/**
	 * Icons available for sections (the portal draws these).
	 *
	 * @var string[]
	 */
	const ICONS = array(
		'calendar',
		'music',
		'video',
		'news',
		'image',
		'star',
		'quote',
		'list',
		'tag',
		'users',
		'user',
		'map',
		'clock',
		'food',
		'cart',
		'tool',
		'heart',
		'home',
		'mail',
		'phone',
		'ticket',
		'trophy',
		'briefcase',
		'brush',
		'car',
		'leaf',
		'file',
		'grid',
	);

	/**
	 * Decode a setup sent as JSON and sanitise every key and value in it.
	 *
	 * Text is cleaned with sanitize_textarea_field(), which keeps line breaks
	 * (used by help text and choice lists) but removes tags. Numbers and
	 * true/false values are kept as they are. The result still goes through
	 * validate() before anything is saved.
	 *
	 * @param string $json JSON from a form or a setup file.
	 * @return array|null The sanitised setup, or null if it isn't valid JSON.
	 */
	public static function decode_input( $json ) {
		$data = json_decode( (string) $json, true );
		return is_array( $data ) ? self::clean_input( $data ) : null;
	}

	/**
	 * Sanitise a decoded value recursively.
	 *
	 * @param mixed $value Value.
	 * @param int   $depth Current depth.
	 * @return mixed
	 */
	public static function clean_input( $value, $depth = 0 ) {
		if ( is_array( $value ) ) {
			if ( $depth > 12 ) {
				return array();
			}
			$clean = array();
			foreach ( $value as $key => $item ) {
				$key           = is_int( $key ) ? $key : sanitize_text_field( (string) $key );
				$clean[ $key ] = self::clean_input( $item, $depth + 1 );
			}
			return $clean;
		}
		if ( is_bool( $value ) || is_int( $value ) || is_float( $value ) || null === $value ) {
			return $value;
		}
		return sanitize_textarea_field( (string) $value );
	}

	/**
	 * Validate a raw setup.
	 *
	 * Invalid parts are dropped from the returned config and described in
	 * errors, so callers can refuse to save when anything was wrong.
	 *
	 * @param array $raw Raw setup.
	 * @return array{config:array,errors:string[]}
	 */
	public static function validate( array $raw ) {
		$errors = array();
		$config = MNPRCP_Config::blank();

		if ( isset( $raw['schema'] ) && (int) $raw['schema'] > MNPRCP_Config::SCHEMA_VERSION ) {
			$errors[] = __( 'This setup was made with a newer version of MNPR Client Portal. Update the plugin and try again.', 'mnpr-client-portal' );
			return array(
				'config' => $config,
				'errors' => $errors,
			);
		}

		// Sections.
		$sections   = isset( $raw['sections'] ) && is_array( $raw['sections'] ) ? $raw['sections'] : array();
		$keys       = array();
		$post_types = array();
		foreach ( array_values( $sections ) as $i => $section ) {
			$clean = self::section( $section, $i, $errors );
			if ( ! $clean ) {
				continue;
			}
			if ( in_array( $clean['key'], $keys, true ) ) {
				/* translators: %s: section key. */
				$errors[] = sprintf( __( 'Two sections use the key "%s". Each section needs its own key.', 'mnpr-client-portal' ), $clean['key'] );
				continue;
			}
			if ( in_array( $clean['post_type'], $post_types, true ) ) {
				/* translators: %s: post type. */
				$errors[] = sprintf( __( 'Two sections manage the post type "%s". Each post type can only belong to one section.', 'mnpr-client-portal' ), $clean['post_type'] );
				continue;
			}
			$keys[]               = $clean['key'];
			$post_types[]         = $clean['post_type'];
			$config['sections'][] = $clean;
		}

		// Pages: content that appears once (an About page's text, a home page intro).
		$pages = isset( $raw['pages'] ) && is_array( $raw['pages'] ) ? $raw['pages'] : array();
		foreach ( array_values( $pages ) as $i => $page ) {
			$clean = self::page( $page, $i, $errors );
			if ( ! $clean ) {
				continue;
			}
			if ( in_array( $clean['key'], $keys, true ) ) {
				/* translators: %s: page key. */
				$errors[] = sprintf( __( 'The key "%s" is used twice. Each page and list needs its own key, because it\'s part of the portal address.', 'mnpr-client-portal' ), $clean['key'] );
				continue;
			}
			$keys[]            = $clean['key'];
			$config['pages'][] = $clean;
		}

		// Business details (stored as site_details, so existing sites keep their values).
		$site = isset( $raw['site_details'] ) && is_array( $raw['site_details'] ) ? $raw['site_details'] : array();
		if ( ! empty( $site['label'] ) ) {
			$label = sanitize_text_field( (string) $site['label'] );
			// The old default name becomes the new one; a name someone chose is kept.
			$config['site_details']['label'] = 'Site details' === $label ? __( 'Business details', 'mnpr-client-portal' ) : $label;
		}
		$config['site_details']['preview_page'] = isset( $site['preview_page'] ) ? absint( $site['preview_page'] ) : 0;
		/**
		 * Filters the validated Business details settings (not the fields).
		 * Add-ons can carry extra settings here.
		 *
		 * @since 1.5.0
		 *
		 * @param array $site Validated settings (label, preview_page).
		 * @param array $raw  Raw Business details settings.
		 */
		$config['site_details']           = (array) apply_filters( 'mnprcp_validate_site_details', $config['site_details'], $site );
		$config['site_details']['fields'] = self::fields(
			isset( $site['fields'] ) ? $site['fields'] : array(),
			__( 'Business details', 'mnpr-client-portal' ),
			$errors,
			1
		);

		return array(
			'config' => $config,
			'errors' => $errors,
		);
	}

	/**
	 * Validate one section.
	 *
	 * @param mixed    $raw    Raw section.
	 * @param int      $index  Position, for messages.
	 * @param string[] $errors Collected errors.
	 * @return array|null
	 */
	private static function section( $raw, $index, array &$errors ) {
		if ( ! is_array( $raw ) ) {
			/* translators: %d: section number. */
			$errors[] = sprintf( __( 'Section %d is not set up correctly.', 'mnpr-client-portal' ), $index + 1 );
			return null;
		}

		$label = isset( $raw['label'] ) ? sanitize_text_field( (string) $raw['label'] ) : '';
		$key   = isset( $raw['key'] ) ? (string) $raw['key'] : self::make_key( $label );
		/* translators: %d: section number. */
		$where = '' !== $label ? sprintf( __( 'Section "%s"', 'mnpr-client-portal' ), $label ) : sprintf( __( 'Section %d', 'mnpr-client-portal' ), $index + 1 );

		if ( '' === $label ) {
			/* translators: %s: section description. */
			$errors[] = sprintf( __( '%s needs a name.', 'mnpr-client-portal' ), $where );
			return null;
		}
		if ( ! preg_match( '/^[a-z][a-z0-9_]{0,31}$/', $key ) ) {
			/* translators: %s: section description. */
			$errors[] = sprintf( __( '%s: the key must start with a letter and use only lowercase letters, numbers and underscores (32 characters at most).', 'mnpr-client-portal' ), $where );
			return null;
		}
		if ( in_array( $key, self::RESERVED_SECTION_KEYS, true ) ) {
			/* translators: 1: section description, 2: key. */
			$errors[] = sprintf( __( '%1$s: "%2$s" is used by the portal itself. Choose a different key.', 'mnpr-client-portal' ), $where, $key );
			return null;
		}

		$source = isset( $raw['source'] ) && 'existing' === $raw['source'] ? 'existing' : 'new';
		$pt     = isset( $raw['post_type'] ) ? (string) $raw['post_type'] : $key;
		if ( ! preg_match( '/^[a-z0-9_-]{1,20}$/', $pt ) ) {
			/* translators: %s: section description. */
			$errors[] = sprintf( __( '%s: the post type must be 20 characters or fewer, using lowercase letters, numbers, dashes and underscores.', 'mnpr-client-portal' ), $where );
			return null;
		}
		if ( 'new' === $source && in_array( $pt, self::RESERVED_POST_TYPES, true ) ) {
			/* translators: 1: section description, 2: post type. */
			$errors[] = sprintf( __( '%1$s: "%2$s" is already used by WordPress or another plugin. Choose a different post type, or set the section to use the existing one.', 'mnpr-client-portal' ), $where, $pt );
			return null;
		}

		$singular = isset( $raw['singular'] ) && '' !== trim( (string) $raw['singular'] ) ? sanitize_text_field( (string) $raw['singular'] ) : $label;
		$icon     = isset( $raw['icon'] ) && in_array( $raw['icon'], self::ICONS, true ) ? $raw['icon'] : 'list';
		$supports = isset( $raw['supports'] ) && is_array( $raw['supports'] ) ? $raw['supports'] : array();
		$slug     = isset( $raw['slug'] ) && '' !== trim( (string) $raw['slug'] ) ? sanitize_title( (string) $raw['slug'] ) : str_replace( '_', '-', $key );

		$section = array(
			'key'          => $key,
			'label'        => $label,
			'singular'     => $singular,
			'icon'         => $icon,
			'source'       => $source,
			'post_type'    => $pt,
			'supports'     => array(
				'title'     => array_key_exists( 'title', $supports ) ? (bool) $supports['title'] : true,
				'editor'    => ! empty( $supports['editor'] ),
				'thumbnail' => ! empty( $supports['thumbnail'] ),
			),
			'public'       => array_key_exists( 'public', $raw ) ? (bool) $raw['public'] : true,
			'has_archive'  => array_key_exists( 'has_archive', $raw ) ? (bool) $raw['has_archive'] : true,
			'slug'         => $slug,
			'enabled'      => array_key_exists( 'enabled', $raw ) ? (bool) $raw['enabled'] : true,
			'own_only'     => ! empty( $raw['own_only'] ),
			'auto_display' => ! empty( $raw['auto_display'] ),
			'schema'       => isset( $raw['schema'] ) && 'event' === $raw['schema'] ? 'event' : '',
			'schema_map'   => array(),
			'fields'       => self::fields( isset( $raw['fields'] ) ? $raw['fields'] : array(), $where, $errors, 1 ),
		);

		// Search-engine data: map schema properties to this section's fields.
		if ( 'event' === $section['schema'] ) {
			$map   = isset( $raw['schema_map'] ) && is_array( $raw['schema_map'] ) ? $raw['schema_map'] : array();
			$names = wp_list_pluck( $section['fields'], 'type', 'name' );
			$allow = array(
				'start_date' => array( 'date', 'datetime' ),
				'start_time' => array( 'time' ),
				'end_date'   => array( 'date', 'datetime' ),
				'end_time'   => array( 'time' ),
				'location'   => array( 'text', 'textarea' ),
				'address'    => array( 'text', 'textarea' ),
				'url'        => array( 'url' ),
				'price'      => array( 'number', 'text' ),
				'sold_out'   => array( 'toggle' ),
			);
			foreach ( $allow as $prop => $types ) {
				$name = isset( $map[ $prop ] ) ? (string) $map[ $prop ] : '';
				if ( '' !== $name && isset( $names[ $name ] ) && in_array( $names[ $name ], $types, true ) ) {
					$section['schema_map'][ $prop ] = $name;
				}
			}
			if ( empty( $section['schema_map']['start_date'] ) ) {
				/* translators: %s: section description. */
				$errors[] = sprintf( __( '%s: event search-engine data needs a date field for the start date.', 'mnpr-client-portal' ), $where );
			}
		}

		/**
		 * Filters a validated section. Add-ons can carry extra settings here.
		 *
		 * @param array $section Validated section.
		 * @param array $raw     Raw section as submitted.
		 */
		return apply_filters( 'mnprcp_validate_section', $section, $raw );
	}

	/**
	 * Validate one page.
	 *
	 * @since 1.4.0
	 *
	 * @param mixed    $raw    Raw page.
	 * @param int      $index  Position, for messages.
	 * @param string[] $errors Collected errors.
	 * @return array|null
	 */
	private static function page( $raw, $index, array &$errors ) {
		if ( ! is_array( $raw ) ) {
			/* translators: %d: page number. */
			$errors[] = sprintf( __( 'Page %d is not set up correctly.', 'mnpr-client-portal' ), $index + 1 );
			return null;
		}
		$label = isset( $raw['label'] ) ? sanitize_text_field( (string) $raw['label'] ) : '';
		$key   = isset( $raw['key'] ) && '' !== (string) $raw['key'] ? (string) $raw['key'] : self::make_key( $label );
		/* translators: 1: page name, 2: page number. */
		$where = '' !== $label ? sprintf( __( 'Page "%s"', 'mnpr-client-portal' ), $label ) : sprintf( __( 'Page %d', 'mnpr-client-portal' ), $index + 1 );

		if ( '' === $label ) {
			/* translators: %s: page description. */
			$errors[] = sprintf( __( '%s needs a name.', 'mnpr-client-portal' ), $where );
			return null;
		}
		if ( ! preg_match( '/^[a-z][a-z0-9_]{0,31}$/', $key ) ) {
			/* translators: %s: page description. */
			$errors[] = sprintf( __( '%s: the key must start with a letter and use only lowercase letters, numbers and underscores (32 characters at most).', 'mnpr-client-portal' ), $where );
			return null;
		}
		if ( in_array( $key, self::RESERVED_SECTION_KEYS, true ) ) {
			/* translators: 1: page description, 2: key. */
			$errors[] = sprintf( __( '%1$s: "%2$s" is used by the portal itself. Choose a different key.', 'mnpr-client-portal' ), $where, $key );
			return null;
		}

		$page = array(
			'key'          => $key,
			'label'        => $label,
			'icon'         => isset( $raw['icon'] ) && in_array( $raw['icon'], self::ICONS, true ) ? $raw['icon'] : 'file',
			'enabled'      => array_key_exists( 'enabled', $raw ) ? (bool) $raw['enabled'] : true,
			// The website page preview opens on (since 1.5.0). The content can still appear anywhere.
			'preview_page' => isset( $raw['preview_page'] ) ? absint( $raw['preview_page'] ) : 0,
			'fields'       => self::fields( isset( $raw['fields'] ) ? $raw['fields'] : array(), $where, $errors, 1 ),
		);

		/**
		 * Filters a validated page. Add-ons can carry extra settings here.
		 *
		 * @since 1.4.0
		 *
		 * @param array $page Validated page.
		 * @param array $raw  Raw page as submitted.
		 */
		return apply_filters( 'mnprcp_validate_page', $page, $raw );
	}

	/**
	 * Validate a list of fields (recursing into groups and repeaters).
	 *
	 * @param mixed    $raw    Raw list.
	 * @param string   $where  Owner description, for messages.
	 * @param string[] $errors Collected errors.
	 * @param int      $depth  Nesting depth (1 = top level).
	 * @return array
	 */
	private static function fields( $raw, $where, array &$errors, $depth ) {
		$out   = array();
		$names = array();
		if ( ! is_array( $raw ) ) {
			return $out;
		}

		foreach ( array_values( $raw ) as $i => $field ) {
			if ( ! is_array( $field ) ) {
				continue;
			}
			$label = isset( $field['label'] ) ? sanitize_text_field( (string) $field['label'] ) : '';
			$name  = isset( $field['name'] ) ? (string) $field['name'] : self::make_key( $label );
			/* translators: 1: owner description, 2: field label or number. */
			$fwhere = sprintf( __( '%1$s, field "%2$s"', 'mnpr-client-portal' ), $where, '' !== $label ? $label : (string) ( $i + 1 ) );

			if ( '' === $label ) {
				/* translators: %s: field description. */
				$errors[] = sprintf( __( '%s needs a label.', 'mnpr-client-portal' ), $fwhere );
				continue;
			}
			if ( ! preg_match( '/^[a-z][a-z0-9_]{0,63}$/', $name ) ) {
				/* translators: %s: field description. */
				$errors[] = sprintf( __( '%s: the name must start with a letter and use only lowercase letters, numbers and underscores (64 characters at most).', 'mnpr-client-portal' ), $fwhere );
				continue;
			}
			if ( 1 === $depth && in_array( $name, self::RESERVED_FIELD_NAMES, true ) ) {
				/* translators: 1: field description, 2: field name. */
				$errors[] = sprintf( __( '%1$s: "%2$s" is reserved. Choose a different name.', 'mnpr-client-portal' ), $fwhere, $name );
				continue;
			}
			if ( in_array( $name, $names, true ) ) {
				/* translators: 1: owner description, 2: field name. */
				$errors[] = sprintf( __( '%1$s: two fields are named "%2$s". Each field needs its own name.', 'mnpr-client-portal' ), $where, $name );
				continue;
			}

			$type_name = isset( $field['type'] ) ? (string) $field['type'] : 'text';
			$type      = MNPRCP_Field_Types::get( $type_name );
			if ( ! $type ) {
				/* translators: 1: field description, 2: field type. */
				$errors[] = sprintf( __( '%1$s: "%2$s" is not a known field type.', 'mnpr-client-portal' ), $fwhere, $type_name );
				continue;
			}

			$width = isset( $field['width'] ) ? (int) $field['width'] : 100;
			$clean = array(
				'name'         => $name,
				'label'        => $label,
				'type'         => $type_name,
				'required'     => ! empty( $field['required'] ),
				'instructions' => isset( $field['instructions'] ) ? sanitize_textarea_field( (string) $field['instructions'] ) : '',
				'default'      => isset( $field['default'] ) && ( is_scalar( $field['default'] ) || is_array( $field['default'] ) ) ? $field['default'] : '',
				'width'        => in_array( $width, array( 25, 33, 50, 66, 75, 100 ), true ) ? $width : 100,
				// How it shows on the website (since 1.5.0): text when it's empty, and wording around it.
				'empty_text'   => isset( $field['empty_text'] ) ? sanitize_text_field( (string) $field['empty_text'] ) : '',
				'format'       => isset( $field['format'] ) ? sanitize_text_field( (string) $field['format'] ) : '',
			);
			if ( '' !== $clean['format'] && false === strpos( $clean['format'], '%value%' ) ) {
				/* translators: %s: field description. */
				$errors[]        = sprintf( __( '%s: the display format needs %%value%% where the value goes, for example "Doors %%value%%".', 'mnpr-client-portal' ), $fwhere );
				$clean['format'] = '';
			}
			// Where a top-level field appears on the website (automatic display and lists).
			if ( 1 === $depth ) {
				$clean['show_page'] = isset( $field['show_page'] ) ? (bool) $field['show_page'] : true;
				$clean['show_list'] = isset( $field['show_list'] ) ? (bool) $field['show_list'] : ! in_array( $type_name, self::LONG_TYPES, true );
			}

			// Type-specific settings.
			$extra = array_diff_key( $field, $clean );
			$clean = $type->normalize_settings( array_merge( $extra, $clean ), $errors, $fwhere );
			$clean = array_intersect_key( $clean, array_flip( array_merge( array_keys( $type->settings() ), array( 'name', 'label', 'type', 'required', 'instructions', 'default', 'width', 'show_page', 'show_list', 'empty_text', 'format' ) ) ) );

			// Sub-fields for groups and repeaters.
			if ( in_array( $type_name, array( 'group', 'repeater' ), true ) ) {
				if ( $depth >= 3 ) {
					/* translators: %s: field description. */
					$errors[] = sprintf( __( '%s: groups and repeaters can only be nested two levels deep.', 'mnpr-client-portal' ), $fwhere );
					continue;
				}
				$clean['sub_fields'] = self::fields( isset( $field['sub_fields'] ) ? $field['sub_fields'] : array(), $fwhere, $errors, $depth + 1 );
				if ( empty( $clean['sub_fields'] ) ) {
					/* translators: %s: field description. */
					$errors[] = sprintf( __( '%s needs at least one sub-field.', 'mnpr-client-portal' ), $fwhere );
					continue;
				}
			}

			$names[] = $name;
			$out[]   = $clean;
		}

		return $out;
	}

	/**
	 * Make a key from a label, e.g. "Ticket link" → "ticket_link".
	 *
	 * @param string $label Label.
	 * @return string
	 */
	public static function make_key( $label ) {
		$key = strtolower( remove_accents( (string) $label ) );
		$key = preg_replace( '/[^a-z0-9]+/', '_', $key );
		$key = trim( $key, '_' );
		if ( '' !== $key && ! preg_match( '/^[a-z]/', $key ) ) {
			$key = 'f_' . $key;
		}
		return substr( $key, 0, 32 );
	}
}
