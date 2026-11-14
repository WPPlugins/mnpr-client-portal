<?php
/**
 * Search-engine data (schema.org JSON-LD) for section entries.
 *
 * Sections set to "Event" output Event data on their single pages, so search
 * engines can show the event in their listings.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Schema output.
 */
class MNPRCP_Schema {

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'wp_head', array( __CLASS__, 'output' ), 30 );
	}

	/**
	 * Print JSON-LD on single entry pages.
	 */
	public static function output() {
		if ( ! is_singular() ) {
			return;
		}
		$post    = get_queried_object();
		$section = $post instanceof WP_Post ? MNPRCP_Config::section_for_post_type( $post->post_type ) : null;
		if ( ! $section || ! $section['enabled'] || 'event' !== $section['schema'] || post_password_required( $post ) ) {
			return;
		}
		$data = self::event( $post, $section );
		if ( ! $data ) {
			return;
		}
		/**
		 * Filters the schema data for an entry.
		 *
		 * @param array   $data    Schema data.
		 * @param WP_Post $post    Post.
		 * @param array   $section Section definition.
		 */
		$data = apply_filters( 'mnprcp_schema', $data, $post, $section );
		// Default wp_json_encode() escaping, plus JSON_HEX_TAG and JSON_HEX_AMP, so no value can close the script tag.
		echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ) . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON encoded with tags and ampersands escaped.
	}

	/**
	 * Build Event data.
	 *
	 * @param WP_Post $post    Post.
	 * @param array   $section Section definition.
	 * @return array|null Null when there's no start date.
	 */
	public static function event( $post, array $section ) {
		$map = $section['schema_map'];
		$get = function ( $prop ) use ( $map, $post, $section ) {
			if ( empty( $map[ $prop ] ) ) {
				return '';
			}
			$field = mnprcp_find_field( $section['fields'], $map[ $prop ] );
			return $field ? MNPRCP_Values::get_post( $post->ID, $field ) : '';
		};

		$start = self::iso( $get( 'start_date' ), $get( 'start_time' ) );
		if ( ! $start ) {
			return null;
		}

		$data = array(
			'@context'            => 'https://schema.org',
			'@type'               => 'Event',
			'name'                => get_the_title( $post ),
			'startDate'           => $start,
			'eventStatus'         => 'https://schema.org/EventScheduled',
			'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
			'url'                 => get_permalink( $post ),
		);

		$end = self::iso( $get( 'end_date' ) ? $get( 'end_date' ) : ( $get( 'end_time' ) ? $get( 'start_date' ) : '' ), $get( 'end_time' ) );
		if ( $end ) {
			$data['endDate'] = $end;
		}

		$location = (string) $get( 'location' );
		$address  = (string) $get( 'address' );
		// Only borrow the site's own address when the event names no venue of
		// its own (it's held at the business's premises). A named venue
		// elsewhere must never be given the business's address.
		if ( '' === $address && '' === $location ) {
			$site_address = mnprcp_get_site_detail( 'address' );
			$address      = is_string( $site_address ) ? $site_address : '';
		}
		$data['location'] = array_filter(
			array(
				'@type'   => 'Place',
				'name'    => '' !== $location ? $location : get_bloginfo( 'name' ),
				'address' => '' !== $address ? preg_replace( '/\s*\n\s*/', ', ', trim( $address ) ) : '',
			)
		);

		$image = get_the_post_thumbnail_url( $post, 'large' );
		if ( $image ) {
			$data['image'] = array( $image );
		}
		$description = has_excerpt( $post ) ? get_the_excerpt( $post ) : wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 40 );
		if ( '' !== trim( $description ) ) {
			$data['description'] = $description;
		}

		$url      = (string) $get( 'url' );
		$price    = (string) $get( 'price' );
		$sold_out = '1' === (string) $get( 'sold_out' );
		if ( '' !== $url || '' !== $price || $sold_out ) {
			$offer  = array(
				'@type'        => 'Offer',
				'availability' => $sold_out ? 'https://schema.org/SoldOut' : 'https://schema.org/InStock',
				'url'          => '' !== $url ? $url : get_permalink( $post ),
			);
			$amount = preg_replace( '/[^0-9.]/', '', $price );
			if ( '' !== $amount && is_numeric( $amount ) ) {
				$offer['price'] = $amount;
				/**
				 * Filters the currency used in event schema prices.
				 *
				 * @param string $currency ISO 4217 code.
				 */
				$offer['priceCurrency'] = apply_filters( 'mnprcp_schema_currency', function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'GBP' );
			}
			$data['offers'] = $offer;
		}
		return $data;
	}

	/**
	 * ISO 8601 date-time in the site's timezone.
	 *
	 * @param string $date Y-m-d or Y-m-d H:i.
	 * @param string $time H:i (optional).
	 * @return string
	 */
	private static function iso( $date, $time = '' ) {
		$date = trim( (string) $date );
		if ( '' === $date ) {
			return '';
		}
		$time     = trim( (string) $time );
		$has_time = '' !== $time || false !== strpos( $date, ' ' );
		$string   = '' !== $time ? substr( $date, 0, 10 ) . ' ' . $time : $date;
		try {
			$dt = new DateTime( $string, wp_timezone() );
		} catch ( Exception $e ) {
			return '';
		}
		return $has_time ? $dt->format( 'c' ) : $dt->format( 'Y-m-d' );
	}
}
