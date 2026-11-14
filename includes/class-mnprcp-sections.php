<?php
/**
 * Registers post types and meta for portal sections.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Section registration.
 */
class MNPRCP_Sections {

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 5 );
		add_action( 'init', array( __CLASS__, 'maybe_flush' ), 99 );
	}

	/**
	 * Register new post types and the meta for every section's fields.
	 */
	public static function register() {
		foreach ( MNPRCP_Config::get()['sections'] as $section ) {
			if ( 'new' === $section['source'] ) {
				self::register_post_type( $section );
			}
			self::register_meta( $section );
		}
	}

	/**
	 * Register one post type.
	 *
	 * Disabled sections keep their post type registered (so content isn't
	 * orphaned) but are hidden from the public site.
	 *
	 * @param array $section Section definition.
	 */
	private static function register_post_type( array $section ) {
		if ( post_type_exists( $section['post_type'] ) ) {
			return;
		}

		$plural   = $section['label'];
		$singular = $section['singular'];
		$public   = $section['public'] && $section['enabled'];

		$supports = array( 'custom-fields' );
		foreach ( array( 'title', 'editor', 'thumbnail' ) as $feature ) {
			if ( $section['supports'][ $feature ] ) {
				$supports[] = $feature;
			}
		}

		$args = array(
			'labels'              => array(
				'name'          => $plural,
				'singular_name' => $singular,
				/* translators: %s: singular item name. */
				'add_new_item'  => sprintf( __( 'Add %s', 'mnpr-client-portal' ), $singular ),
				/* translators: %s: singular item name. */
				'edit_item'     => sprintf( __( 'Edit %s', 'mnpr-client-portal' ), $singular ),
				/* translators: %s: singular item name. */
				'new_item'      => sprintf( __( 'New %s', 'mnpr-client-portal' ), $singular ),
				/* translators: %s: singular item name. */
				'view_item'     => sprintf( __( 'View %s', 'mnpr-client-portal' ), $singular ),
				/* translators: %s: plural item name. */
				'search_items'  => sprintf( __( 'Search %s', 'mnpr-client-portal' ), $plural ),
				/* translators: %s: plural item name. */
				'not_found'     => sprintf( __( 'No %s found.', 'mnpr-client-portal' ), strtolower( $plural ) ),
				/* translators: %s: plural item name. */
				'all_items'     => sprintf( __( 'All %s', 'mnpr-client-portal' ), $plural ),
			),
			'public'              => $public,
			'publicly_queryable'  => $public,
			'exclude_from_search' => ! $public,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_nav_menus'   => $public,
			'show_in_rest'        => true,
			'has_archive'         => $public && $section['has_archive'] ? $section['slug'] : false,
			'rewrite'             => $public ? array(
				'slug'       => $section['slug'],
				'with_front' => false,
			) : false,
			'supports'            => $supports,
			'menu_icon'           => 'dashicons-' . self::dashicon( $section['icon'] ),
			'map_meta_cap'        => true,
		);

		/**
		 * Filters the arguments used to register a section's post type.
		 *
		 * @param array $args    register_post_type() arguments.
		 * @param array $section Section definition.
		 */
		register_post_type( $section['post_type'], apply_filters( 'mnprcp_post_type_args', $args, $section ) );
	}

	/**
	 * Register meta for a section's top-level fields.
	 *
	 * Simple values are exposed in the REST API (useful for the block editor and
	 * page builders); arrays stay out of REST to keep the schema simple.
	 *
	 * @param array $section Section definition.
	 */
	private static function register_meta( array $section ) {
		foreach ( $section['fields'] as $field ) {
			$type = MNPRCP_Field_Types::get( $field['type'] );
			if ( ! $type ) {
				continue;
			}
			$is_array = MNPRCP_Field_Types::stores_array( $field );
			if ( $is_array ) {
				$rest_type = null;
			} elseif ( 'select' === $field['type'] ) {
				$rest_type = 'string'; // Single-choice dropdowns store a plain string.
			} else {
				$rest_type = $type->rest_type();
			}

			$show_in_rest = false;
			if ( $rest_type ) {
				$schema   = array( 'type' => $rest_type );
				$patterns = array(
					'date'     => '^\d{4}-\d{2}-\d{2}$',
					'time'     => '^\d{2}:\d{2}(:\d{2})?$',
					'datetime' => '^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}(:\d{2})?$',
				);
				if ( isset( $patterns[ $field['type'] ] ) ) {
					// Allow an empty string so values can be cleared.
					$schema['pattern'] = '^$|' . $patterns[ $field['type'] ];
				}
				if ( 'select' === $field['type'] || 'radio' === $field['type'] ) {
					$schema['enum'] = array_merge( array( '' ), wp_list_pluck( $field['choices'], 'value' ) );
				}
				$show_in_rest = array( 'schema' => $schema );

				// Fields set not to show anywhere on the website stay private in the
				// public REST API: only people who can edit this content see them.
				$hidden = isset( $field['show_page'], $field['show_list'] ) && ! $field['show_page'] && ! $field['show_list'];
				if ( $hidden ) {
					$post_type                        = $section['post_type'];
					$show_in_rest['prepare_callback'] = function ( $value ) use ( $post_type ) {
						$object = get_post_type_object( $post_type );
						return $object && current_user_can( $object->cap->edit_posts ) ? $value : null;
					};
				}
			}

			register_post_meta(
				$section['post_type'],
				$field['name'],
				array(
					'type'              => $is_array ? 'array' : ( $rest_type ? $rest_type : 'string' ),
					'single'            => true,
					'show_in_rest'      => $show_in_rest,
					'sanitize_callback' => function ( $value ) use ( $type, $field ) {
						// Values saved outside the portal (REST API, other code) are
						// cleaned and checked too. Anything still invalid is not stored.
						$clean = $type->sanitize( $value, $field );
						if ( ! $type->is_empty( $clean ) && $type->validate( $clean, $field ) ) {
							return MNPRCP_Field_Types::stores_array( $field ) ? array() : $type->empty_value();
						}
						return $clean;
					},
					'auth_callback'     => function ( $allowed, $meta_key, $object_id ) {
						return current_user_can( 'edit_post', $object_id );
					},
				)
			);
		}
	}

	/**
	 * Rebuild rewrite rules once after the setup changes.
	 */
	public static function maybe_flush() {
		if ( get_option( 'mnprcp_flush_rewrites' ) ) {
			delete_option( 'mnprcp_flush_rewrites' );
			flush_rewrite_rules( false );
		}
	}

	/**
	 * Map a portal icon to a wp-admin dashicon.
	 *
	 * @param string $icon Portal icon.
	 * @return string
	 */
	private static function dashicon( $icon ) {
		$map = array(
			'calendar'  => 'calendar-alt',
			'music'     => 'format-audio',
			'video'     => 'video-alt3',
			'news'      => 'megaphone',
			'image'     => 'format-gallery',
			'star'      => 'star-filled',
			'quote'     => 'format-quote',
			'list'      => 'list-view',
			'tag'       => 'tag',
			'users'     => 'groups',
			'user'      => 'admin-users',
			'map'       => 'location',
			'clock'     => 'clock',
			'food'      => 'food',
			'cart'      => 'cart',
			'tool'      => 'admin-tools',
			'heart'     => 'heart',
			'home'      => 'admin-home',
			'mail'      => 'email',
			'phone'     => 'phone',
			'ticket'    => 'tickets-alt',
			'trophy'    => 'awards',
			'briefcase' => 'portfolio',
			'brush'     => 'admin-appearance',
			'car'       => 'car',
			'leaf'      => 'palmtree',
			'file'      => 'media-document',
			'grid'      => 'grid-view',
		);
		return isset( $map[ $icon ] ) ? $map[ $icon ] : 'list-view';
	}
}
