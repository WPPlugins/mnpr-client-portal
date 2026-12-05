<?php
/**
 * Template functions for themes and developers.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get a portal field value for a post.
 *
 * @param string   $name    Field name.
 * @param int|null $post_id Post ID (defaults to the current post).
 * @return mixed Stored value, the field's default, or null if the field doesn't exist.
 */
function mnprcp_get_field( $name, $post_id = null ) {
	$post_id = $post_id ? (int) $post_id : get_the_ID();
	if ( ! $post_id ) {
		return null;
	}
	$section = MNPRCP_Config::section_for_post_type( get_post_type( $post_id ) );
	$field   = $section ? mnprcp_find_field( $section['fields'], $name ) : null;
	return $field ? MNPRCP_Values::get_post( $post_id, $field ) : null;
}

/**
 * Get a Site details value.
 *
 * @param string $name Field name.
 * @return mixed Stored value, the field's default, or null if the field doesn't exist.
 */
function mnprcp_get_site_detail( $name ) {
	$field = mnprcp_find_field( MNPRCP_Config::get()['site_details']['fields'], $name );
	return $field ? MNPRCP_Values::get_site( $field ) : null;
}

/**
 * Get a page's value, e.g. mnprcp_get_page_field( 'about', 'intro' ).
 *
 * @since 1.4.0
 *
 * @param string $page Page key.
 * @param string $name Field name.
 * @return mixed Stored value, the field's default, or null if the page or field doesn't exist.
 */
function mnprcp_get_page_field( $page, $name ) {
	$page  = MNPRCP_Config::page( (string) $page );
	$field = $page ? mnprcp_find_field( $page['fields'], $name ) : null;
	return $field ? MNPRCP_Values::get_page( $page, $field ) : null;
}

/**
 * Print a page's value, formatted for the website.
 *
 * @since 1.4.0
 *
 * @param string $page Page key.
 * @param string $name Field name.
 * @param array  $args Display options.
 */
function mnprcp_the_page_field( $page, $name, array $args = array() ) {
	$page  = MNPRCP_Config::page( (string) $page );
	$field = $page ? mnprcp_find_field( $page['fields'], $name ) : null;
	if ( $field ) {
		$get = static function ( $f ) use ( $page ) {
			return MNPRCP_Values::get_page( $page, $f );
		};
		echo MNPRCP_Display::format( $field, MNPRCP_Values::get_page( $page, $field ), array_merge( MNPRCP_Values::image_extras( $field, $get ), $args ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the formatter.
	}
}

/**
 * Print a field of the current (or given) post, formatted for the website:
 * dates in the site's format, images as images, links as links and so on.
 *
 * @param string   $name    Field name.
 * @param int|null $post_id Post ID (defaults to the current post).
 * @param array    $args    Display options, e.g. array( 'size' => 'medium' ).
 */
function mnprcp_the_field( $name, $post_id = null, array $args = array() ) {
	$post_id = $post_id ? (int) $post_id : get_the_ID();
	$section = $post_id ? MNPRCP_Config::section_for_post_type( get_post_type( $post_id ) ) : null;
	$field   = $section ? mnprcp_find_field( $section['fields'], $name ) : null;
	if ( $field ) {
		$get = static function ( $f ) use ( $post_id ) {
			return MNPRCP_Values::get_post( $post_id, $f );
		};
		echo MNPRCP_Display::format( $field, MNPRCP_Values::get_post( $post_id, $field ), array_merge( MNPRCP_Values::image_extras( $field, $get ), $args ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the formatter.
	}
}

/**
 * Print a Site details value, formatted for the website.
 *
 * @param string $name Field name.
 * @param array  $args Display options.
 */
function mnprcp_the_site_detail( $name, array $args = array() ) {
	$field = mnprcp_find_field( MNPRCP_Config::get()['site_details']['fields'], $name );
	if ( $field ) {
		echo MNPRCP_Display::format( $field, MNPRCP_Values::get_site( $field ), array_merge( MNPRCP_Values::image_extras( $field, array( 'MNPRCP_Values', 'get_site' ) ), $args ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the formatter.
	}
}

/**
 * All sections in the current setup.
 *
 * @param bool $enabled_only Only return sections that are switched on.
 * @return array
 */
function mnprcp_get_sections( $enabled_only = true ) {
	$sections = MNPRCP_Config::get()['sections'];
	if ( $enabled_only ) {
		$sections = array_values(
			array_filter(
				$sections,
				function ( $s ) {
					return $s['enabled'];
				}
			)
		);
	}
	return $sections;
}

/**
 * Find a field definition by name in a list.
 *
 * @param array  $fields Field definitions.
 * @param string $name   Field name.
 * @return array|null
 */
function mnprcp_find_field( array $fields, $name ) {
	foreach ( $fields as $field ) {
		if ( $field['name'] === $name ) {
			return $field;
		}
	}
	return null;
}
