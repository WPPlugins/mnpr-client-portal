<?php
/**
 * Ready-made starting setups.
 *
 * The free plugin includes two general starters. Add-ons can add more through
 * the mnprcp_presets filter. Applying a preset just fills in the normal setup,
 * which can then be edited freely.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Presets.
 */
class MNPRCP_Presets {

	/**
	 * All presets, keyed by ID.
	 *
	 * @return array Each: label, description, config.
	 */
	public static function all() {
		$presets = array(
			'small-business' => array(
				'label'       => __( 'Small Business Starter', 'mnpr-client-portal' ),
				'description' => __( 'News, services with prices, testimonials, and contact details with opening hours.', 'mnpr-client-portal' ),
				'config'      => self::small_business(),
			),
			'events-news'    => array(
				'label'       => __( 'Events & News', 'mnpr-client-portal' ),
				'description' => __( 'Events with dates and booking links, news, photo galleries and contact details. Good for clubs, venues and community groups.', 'mnpr-client-portal' ),
				'config'      => self::events_news(),
			),
		);

		/**
		 * Filters the available presets.
		 *
		 * @param array $presets Presets keyed by ID (label, description, config, and
		 *                       since 1.1.0 an optional group label).
		 */
		return apply_filters( 'mnprcp_presets', $presets );
	}

	/**
	 * Tell add-ons a preset has just been applied (its setup is already saved).
	 *
	 * @since 1.4.1
	 *
	 * @param string $id     Preset ID.
	 * @param array  $preset Preset (label, description, config).
	 */
	public static function applied( $id, array $preset ) {
		/**
		 * Fires after a preset has been applied and its setup saved, from the
		 * Content screen or by an AI agent. Add-ons can set up anything else
		 * the preset needs.
		 *
		 * @since 1.4.1
		 *
		 * @param string $id     Preset ID.
		 * @param array  $preset Preset (label, description, config).
		 */
		do_action( 'mnprcp_preset_applied', $id, $preset );
	}

	/**
	 * Presets grouped for display, starters first.
	 *
	 * Add-ons can set a 'group' label on their presets (e.g. "Industry presets");
	 * presets without one are listed as starters.
	 *
	 * @since 1.1.0
	 *
	 * @return array Group label => presets keyed by ID.
	 */
	public static function grouped() {
		$starters = __( 'Starters', 'mnpr-client-portal' );
		$groups   = array( $starters => array() );
		foreach ( self::all() as $id => $preset ) {
			$group = isset( $preset['group'] ) && '' !== trim( (string) $preset['group'] ) ? (string) $preset['group'] : $starters;
			if ( ! isset( $groups[ $group ] ) ) {
				$groups[ $group ] = array();
			}
			$groups[ $group ][ $id ] = $preset;
		}
		return array_filter( $groups );
	}

	/**
	 * One preset, or null.
	 *
	 * @param string $id Preset ID.
	 * @return array|null
	 */
	public static function get( $id ) {
		$all = self::all();
		return isset( $all[ $id ] ) ? $all[ $id ] : null;
	}

	/**
	 * Site details shared by both starters.
	 *
	 * @param bool $hours Include opening hours.
	 * @return array
	 */
	private static function site_details( $hours ) {
		$fields = array(
			array(
				'label'    => __( 'Contact email', 'mnpr-client-portal' ),
				'name'     => 'contact_email',
				'type'     => 'email',
				'required' => true,
				'width'    => 50,
			),
			array(
				'label' => __( 'Phone', 'mnpr-client-portal' ),
				'name'  => 'phone',
				'type'  => 'phone',
				'width' => 50,
			),
			array(
				'label' => __( 'Address', 'mnpr-client-portal' ),
				'name'  => 'address',
				'type'  => 'textarea',
				'rows'  => 3,
			),
		);
		if ( $hours ) {
			$fields[] = array(
				'label'        => __( 'Opening hours', 'mnpr-client-portal' ),
				'name'         => 'opening_hours',
				'type'         => 'repeater',
				'button_label' => __( 'Add a day', 'mnpr-client-portal' ),
				'sub_fields'   => array(
					array(
						'label' => __( 'Day', 'mnpr-client-portal' ),
						'name'  => 'day',
						'type'  => 'text',
						'width' => 50,
					),
					array(
						'label' => __( 'Hours', 'mnpr-client-portal' ),
						'name'  => 'hours',
						'type'  => 'text',
						'width' => 50,
					),
				),
			);
		}
		$fields[] = array(
			'label' => __( 'Logo', 'mnpr-client-portal' ),
			'name'  => 'logo',
			'type'  => 'image',
		);
		$fields[] = array(
			'label'      => __( 'Social media', 'mnpr-client-portal' ),
			'name'       => 'social',
			'type'       => 'group',
			'sub_fields' => array(
				array(
					'label' => 'Facebook',
					'name'  => 'facebook',
					'type'  => 'url',
					'width' => 50,
				),
				array(
					'label' => 'Instagram',
					'name'  => 'instagram',
					'type'  => 'url',
					'width' => 50,
				),
				array(
					'label' => 'X',
					'name'  => 'x',
					'type'  => 'url',
					'width' => 50,
				),
				array(
					'label' => 'TikTok',
					'name'  => 'tiktok',
					'type'  => 'url',
					'width' => 50,
				),
				array(
					'label' => 'YouTube',
					'name'  => 'youtube',
					'type'  => 'url',
					'width' => 50,
				),
				array(
					'label' => 'LinkedIn',
					'name'  => 'linkedin',
					'type'  => 'url',
					'width' => 50,
				),
			),
		);
		return array(
			'label'  => __( 'Site details', 'mnpr-client-portal' ),
			'fields' => $fields,
		);
	}

	/**
	 * News section using normal WordPress posts.
	 *
	 * @return array
	 */
	private static function news_section() {
		return array(
			'label'     => __( 'News', 'mnpr-client-portal' ),
			'singular'  => __( 'News post', 'mnpr-client-portal' ),
			'key'       => 'news',
			'icon'      => 'news',
			'source'    => 'existing',
			'post_type' => 'post',
			'supports'  => array(
				'title'     => true,
				'editor'    => true,
				'thumbnail' => true,
			),
			'fields'    => array(),
		);
	}

	/**
	 * Small Business Starter.
	 *
	 * @return array
	 */
	private static function small_business() {
		return array(
			'schema'       => MNPRCP_Config::SCHEMA_VERSION,
			'sections'     => array(
				self::news_section(),
				array(
					'label'        => __( 'Services', 'mnpr-client-portal' ),
					'singular'     => __( 'Service', 'mnpr-client-portal' ),
					'key'          => 'services',
					'icon'         => 'briefcase',
					'post_type'    => 'mnprcp_service',
					'slug'         => 'services',
					'auto_display' => true,
					'supports'     => array(
						'title'     => true,
						'editor'    => true,
						'thumbnail' => true,
					),
					'fields'       => array(
						array(
							'label' => __( 'Price', 'mnpr-client-portal' ),
							'name'  => 'price',
							'type'  => 'number',
							'min'   => 0,
							'step'  => '0.01',
							'width' => 50,
						),
						array(
							'label'        => __( 'Price note', 'mnpr-client-portal' ),
							'name'         => 'price_note',
							'type'         => 'text',
							'instructions' => __( 'For example "from" or "per hour".', 'mnpr-client-portal' ),
							'width'        => 50,
						),
					),
				),
				array(
					'label'       => __( 'Testimonials', 'mnpr-client-portal' ),
					'singular'    => __( 'Testimonial', 'mnpr-client-portal' ),
					'key'         => 'testimonials',
					'icon'        => 'quote',
					'post_type'   => 'mnprcp_testimonial',
					'public'      => false,
					'has_archive' => false,
					'supports'    => array(
						'title'     => false,
						'editor'    => false,
						'thumbnail' => false,
					),
					'fields'      => array(
						array(
							'label'     => __( 'Quote', 'mnpr-client-portal' ),
							'name'      => 'quote',
							'type'      => 'textarea',
							'required'  => true,
							'show_list' => true,
						),
						array(
							'label'    => __( 'Name', 'mnpr-client-portal' ),
							'name'     => 'person',
							'type'     => 'text',
							'required' => true,
							'width'    => 50,
						),
						array(
							'label'        => __( 'Company or town', 'mnpr-client-portal' ),
							'name'         => 'person_detail',
							'type'         => 'text',
							'instructions' => __( 'Optional.', 'mnpr-client-portal' ),
							'width'        => 50,
						),
					),
				),
			),
			'site_details' => self::site_details( true ),
		);
	}

	/**
	 * Events & News.
	 *
	 * @return array
	 */
	private static function events_news() {
		return array(
			'schema'       => MNPRCP_Config::SCHEMA_VERSION,
			'sections'     => array(
				array(
					'label'        => __( 'Events', 'mnpr-client-portal' ),
					'singular'     => __( 'Event', 'mnpr-client-portal' ),
					'key'          => 'events',
					'icon'         => 'calendar',
					'post_type'    => 'mnprcp_event',
					'slug'         => 'events',
					'auto_display' => true,
					'schema'       => 'event',
					'schema_map'   => array(
						'start_date' => 'event_date',
						'start_time' => 'start_time',
						'end_time'   => 'end_time',
						'location'   => 'venue',
						'url'        => 'booking_link',
						'price'      => 'price',
						'sold_out'   => 'sold_out',
					),
					'supports'     => array(
						'title'     => true,
						'editor'    => true,
						'thumbnail' => true,
					),
					'fields'       => array(
						array(
							'label'    => __( 'Date', 'mnpr-client-portal' ),
							'name'     => 'event_date',
							'type'     => 'date',
							'required' => true,
							'width'    => 50,
						),
						array(
							'label' => __( 'Start time', 'mnpr-client-portal' ),
							'name'  => 'start_time',
							'type'  => 'time',
							'width' => 25,
						),
						array(
							'label'     => __( 'End time', 'mnpr-client-portal' ),
							'name'      => 'end_time',
							'type'      => 'time',
							'width'     => 25,
							'show_list' => false,
						),
						array(
							'label' => __( 'Venue', 'mnpr-client-portal' ),
							'name'  => 'venue',
							'type'  => 'text',
							'width' => 50,
						),
						array(
							'label' => __( 'Price', 'mnpr-client-portal' ),
							'name'  => 'price',
							'type'  => 'text',
							'width' => 50,
						),
						array(
							'label' => __( 'Booking or ticket link', 'mnpr-client-portal' ),
							'name'  => 'booking_link',
							'type'  => 'url',
						),
						array(
							'label' => __( 'Sold out', 'mnpr-client-portal' ),
							'name'  => 'sold_out',
							'type'  => 'toggle',
						),
					),
				),
				self::news_section(),
				array(
					'label'        => __( 'Galleries', 'mnpr-client-portal' ),
					'singular'     => __( 'Gallery', 'mnpr-client-portal' ),
					'key'          => 'galleries',
					'icon'         => 'image',
					'post_type'    => 'mnprcp_gallery',
					'slug'         => 'galleries',
					'auto_display' => true,
					'supports'     => array(
						'title'     => true,
						'editor'    => false,
						'thumbnail' => false,
					),
					'fields'       => array(
						array(
							'label'    => __( 'Photos', 'mnpr-client-portal' ),
							'name'     => 'photos',
							'type'     => 'gallery',
							'required' => true,
						),
						array(
							'label' => __( 'Date', 'mnpr-client-portal' ),
							'name'  => 'gallery_date',
							'type'  => 'date',
							'width' => 50,
						),
					),
				),
			),
			'site_details' => self::site_details( false ),
		);
	}
}
