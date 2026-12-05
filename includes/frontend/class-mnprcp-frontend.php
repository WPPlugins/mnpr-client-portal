<?php
/**
 * Website output: shortcodes, entry lists and automatic display on single pages.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Front-end output.
 */
class MNPRCP_Frontend {

	/**
	 * Hook in.
	 */
	public static function init() {
		add_shortcode( 'mnprcp_field', array( __CLASS__, 'shortcode_field' ) );
		add_shortcode( 'mnprcp_site', array( __CLASS__, 'shortcode_site' ) );
		add_shortcode( 'mnprcp_page', array( __CLASS__, 'shortcode_page' ) );
		add_shortcode( 'mnprcp_list', array( __CLASS__, 'shortcode_list' ) );
		add_filter( 'the_content', array( __CLASS__, 'auto_display' ), 20 );
	}

	/**
	 * Truthy shortcode attribute.
	 *
	 * @param mixed $v Value.
	 * @return bool
	 */
	private static function yes( $v ) {
		return in_array( strtolower( (string) $v ), array( '1', 'true', 'yes', 'on' ), true );
	}

	/**
	 * [mnprcp_field name="venue" post_id="" label="0" size="large" link="1" plain="0"]
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode_field( $atts ) {
		$atts    = self::name_alias( $atts );
		$atts    = shortcode_atts(
			array(
				'name'    => '',
				'post_id' => 0,
				'label'   => '0',
				'size'    => 'large',
				'link'    => '1',
				'plain'   => '0',
			),
			$atts,
			'mnprcp_field'
		);
		$post_id = $atts['post_id'] ? absint( $atts['post_id'] ) : get_the_ID();
		if ( ! $post_id || '' === $atts['name'] ) {
			return '';
		}
		$section = MNPRCP_Config::section_for_post_type( get_post_type( $post_id ) );
		$field   = $section ? mnprcp_find_field( $section['fields'], sanitize_key( $atts['name'] ) ) : null;
		if ( ! $field ) {
			return '';
		}
		// Only published items, unless the viewer can edit this one (e.g. while previewing it).
		if ( 'publish' !== get_post_status( $post_id ) && ! current_user_can( 'edit_post', $post_id ) ) {
			return '';
		}
		// Respect password protection.
		if ( post_password_required( $post_id ) ) {
			return '';
		}
		$get = static function ( $f ) use ( $post_id ) {
			return MNPRCP_Values::get_post( $post_id, $f );
		};
		return self::wrap( $field, MNPRCP_Values::get_post( $post_id, $field ), $atts, MNPRCP_Values::image_extras( $field, $get ) );
	}

	/**
	 * Lets field="x" stand in for name="x" in the field and site shortcodes.
	 *
	 * @param array|string $atts Attributes.
	 * @return array
	 */
	private static function name_alias( $atts ) {
		$atts = is_array( $atts ) ? $atts : array();
		if ( empty( $atts['name'] ) && ! empty( $atts['field'] ) ) {
			$atts['name'] = $atts['field'];
		}
		return $atts;
	}

	/**
	 * [mnprcp_site name="phone" label="0" size="medium" link="1" plain="0"]
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode_site( $atts ) {
		$atts  = self::name_alias( $atts );
		$atts  = shortcode_atts(
			array(
				'name'  => '',
				'label' => '0',
				'size'  => 'medium',
				'link'  => '1',
				'plain' => '0',
			),
			$atts,
			'mnprcp_site'
		);
		$field = mnprcp_find_field( MNPRCP_Config::get()['site_details']['fields'], sanitize_key( $atts['name'] ) );
		if ( ! $field ) {
			return '';
		}
		return self::wrap( $field, MNPRCP_Values::get_site( $field ), $atts, MNPRCP_Values::image_extras( $field, array( 'MNPRCP_Values', 'get_site' ) ) );
	}

	/**
	 * [mnprcp_page page="about" name="intro"]: one value from a page.
	 *
	 * @since 1.4.0
	 *
	 * @param array|string $atts Attributes.
	 * @return string
	 */
	public static function shortcode_page( $atts ) {
		$atts  = self::name_alias( $atts );
		$atts  = shortcode_atts(
			array(
				'page'  => '',
				'name'  => '',
				'label' => '0',
				'size'  => 'large',
				'link'  => '1',
				'plain' => '0',
			),
			$atts,
			'mnprcp_page'
		);
		$page  = MNPRCP_Config::page( sanitize_key( $atts['page'] ) );
		$field = $page && $page['enabled'] ? mnprcp_find_field( $page['fields'], sanitize_key( $atts['name'] ) ) : null;
		if ( ! $field ) {
			return '';
		}
		$get = static function ( $f ) use ( $page ) {
			return MNPRCP_Values::get_page( $page, $f );
		};
		return self::wrap( $field, MNPRCP_Values::get_page( $page, $field ), $atts, MNPRCP_Values::image_extras( $field, $get ) );
	}

	/**
	 * Wrap one formatted value, with an optional label.
	 *
	 * @param array $field  Field definition.
	 * @param mixed $value  Value.
	 * @param array $atts   Attributes (label, size, link, plain).
	 * @param array $extras For images: mobile version and focus point (since 1.5.0).
	 * @return string
	 */
	private static function wrap( array $field, $value, array $atts, array $extras = array() ) {
		$html = MNPRCP_Display::format(
			$field,
			$value,
			array_merge(
				$extras,
				array(
					'size'  => sanitize_key( $atts['size'] ),
					'link'  => self::yes( $atts['link'] ),
					'plain' => isset( $atts['plain'] ) && self::yes( $atts['plain'] ),
				)
			)
		);
		if ( '' === $html ) {
			return '';
		}
		MNPRCP_Display::enqueue_style();
		$tag   = in_array( $field['type'], array( 'text', 'number', 'email', 'url', 'phone', 'select', 'radio', 'checkbox', 'toggle', 'date', 'time', 'datetime' ), true ) ? 'span' : 'div';
		$label = self::yes( $atts['label'] ) ? '<span class="mnprcp-label">' . esc_html( $field['label'] ) . ':</span> ' : '';
		return '<' . $tag . ' class="mnprcp-value mnprcp-f-' . esc_attr( $field['name'] ) . '">' . $label . $html . '</' . $tag . '>';
	}

	/**
	 * [mnprcp_list section="events" show="upcoming" limit="10" fields="event_date,venue" layout="list" image="1" order="" empty=""]
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode_list( $atts ) {
		return self::render_list( (array) $atts );
	}

	/**
	 * Render a list of a section's entries (shared by the shortcode and the block).
	 *
	 * @param array $atts Options.
	 * @return string
	 */
	public static function render_list( array $atts ) {
		$atts = shortcode_atts(
			array(
				'section' => '',
				'show'    => 'all',
				'limit'   => 10,
				'fields'  => '',
				'layout'  => 'list',
				'image'   => '1',
				'order'   => '',
				'link'    => '1',
				'empty'   => '',
				'class'   => '',
			),
			$atts,
			'mnprcp_list'
		);

		$section = MNPRCP_Config::section( sanitize_key( $atts['section'] ) );
		if ( ! $section || ! $section['enabled'] ) {
			return current_user_can( 'edit_posts' ) ? '<p class="mnprcp-notice">' . esc_html__( 'Client Portal list: choose a section that exists and is switched on.', 'mnpr-client-portal' ) . '</p>' : '';
		}

		$show  = in_array( $atts['show'], array( 'upcoming', 'past', 'all' ), true ) ? $atts['show'] : 'all';
		$limit = max( 1, min( 100, absint( $atts['limit'] ) ) );
		$order = in_array( strtoupper( $atts['order'] ), array( 'ASC', 'DESC' ), true ) ? strtoupper( $atts['order'] ) : ( 'upcoming' === $show ? 'ASC' : 'DESC' );

		$args = array(
			'post_type'           => $section['post_type'],
			'post_status'         => 'publish',
			'has_password'        => false,
			'posts_per_page'      => $limit,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		);

		$date_field = MNPRCP_Portal_Content::first_field_of( $section, array( 'date', 'datetime' ) );
		if ( $date_field ) {
			// Sorting and filtering by the item's date needs a meta query; the list is small and capped by "limit".
			$args['meta_key'] = $date_field['name']; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			$args['orderby']  = array(
				'meta_value' => $order, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'date'       => $order,
			);
			if ( 'all' !== $show ) {
				$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array(
						'key'     => $date_field['name'],
						'value'   => current_time( 'Y-m-d' ),
						'compare' => 'upcoming' === $show ? '>=' : '<',
						'type'    => 'CHAR',
					),
				);
			}
		} else {
			$args['orderby'] = array(
				'menu_order' => 'ASC',
				'date'       => $order,
			);
		}

		/**
		 * Filters the query used by the list shortcode and block.
		 *
		 * @param array $args    WP_Query arguments.
		 * @param array $section Section definition.
		 * @param array $atts    List options.
		 */
		$query = new WP_Query( apply_filters( 'mnprcp_frontend_list_args', $args, $section, $atts ) );

		MNPRCP_Display::enqueue_style();

		if ( ! $query->have_posts() ) {
			$empty = '' !== $atts['empty'] ? $atts['empty'] : sprintf(
				/* translators: %s: plural item name. */
				__( 'No %s to show at the moment.', 'mnpr-client-portal' ),
				strtolower( $section['label'] )
			);
			return '<div class="mnprcp-listing mnprcp-empty"><p>' . esc_html( $empty ) . '</p></div>';
		}

		$names = array_filter( array_map( 'sanitize_key', array_map( 'trim', explode( ',', (string) $atts['fields'] ) ) ) );
		if ( ! $names ) {
			$names = MNPRCP_Display::shown_names( $section, 'list' );
		}

		$layout  = in_array( $atts['layout'], array( 'list', 'cards' ), true ) ? $atts['layout'] : 'list';
		$link    = self::yes( $atts['link'] ) && $section['public'];
		$classes = 'mnprcp-listing mnprcp-layout-' . $layout . ' mnprcp-section-' . $section['key'] . ( '' !== $atts['class'] ? ' ' . $atts['class'] : '' );

		$html = '<div class="' . esc_attr( $classes ) . '"><ul class="mnprcp-items">';
		foreach ( $query->posts as $post ) {
			$url   = $link ? get_permalink( $post ) : '';
			$thumb = self::yes( $atts['image'] ) && has_post_thumbnail( $post ) ? get_the_post_thumbnail(
				$post,
				'cards' === $layout ? 'medium_large' : 'thumbnail',
				array(
					'class'   => 'mnprcp-item-image',
					'loading' => 'lazy',
				)
			) : '';
			$title = '' !== $post->post_title ? $post->post_title : '';

			$html .= '<li class="mnprcp-item">';
			if ( $thumb ) {
				$html .= $url ? '<a href="' . esc_url( $url ) . '" class="mnprcp-item-media" tabindex="-1" aria-hidden="true">' . $thumb . '</a>' : '<span class="mnprcp-item-media">' . $thumb . '</span>';
			}
			$html .= '<div class="mnprcp-item-body">';
			if ( '' !== $title && $section['supports']['title'] ) {
				$html .= '<h3 class="mnprcp-item-title">' . ( $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $title ) . '</a>' : esc_html( $title ) ) . '</h3>';
			}
			$html .= MNPRCP_Display::post_fields( $post->ID, $section, $names, array( 'size' => 'medium' ) );
			$html .= '</div></li>';
		}
		$html .= '</ul></div>';
		return $html;
	}

	/**
	 * Show a section's fields under the content on its single pages, if switched on.
	 *
	 * @param string $content Post content.
	 * @return string
	 */
	public static function auto_display( $content ) {
		// Only the main entry on its own page. Block themes render content outside
		// "the loop", so compare with the page's own post instead of in_the_loop().
		if ( ! is_singular() || is_admin() || get_the_ID() !== get_queried_object_id() || doing_filter( 'get_the_excerpt' ) || post_password_required() ) {
			return $content;
		}
		$section = MNPRCP_Config::section_for_post_type( get_post_type() );
		if ( ! $section || empty( $section['auto_display'] ) || ! $section['enabled'] ) {
			return $content;
		}
		$fields = MNPRCP_Display::post_fields( get_the_ID(), $section, MNPRCP_Display::shown_names( $section, 'page' ) );
		if ( '' === $fields ) {
			return $content;
		}
		MNPRCP_Display::enqueue_style();
		return $content . '<div class="mnprcp-auto">' . $fields . '</div>';
	}
}
