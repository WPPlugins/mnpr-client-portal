<?php
/**
 * The Portal user role and who may use the portal.
 *
 * Portal users get no WordPress editing capabilities at all. The portal does
 * its own permission checks and saves content on their behalf, so they can only
 * ever change what the portal lets them change.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Roles and access.
 */
class MNPRCP_Roles {

	const ROLE = 'mnprcp_client';
	const CAP  = 'mnprcp_portal';

	/**
	 * Create the role and give administrators portal access.
	 */
	public static function install() {
		if ( ! get_role( self::ROLE ) ) {
			add_role(
				self::ROLE,
				__( 'Portal user', 'mnpr-client-portal' ),
				array(
					'read'    => true,
					self::CAP => true,
				)
			);
		}
		$admin = get_role( 'administrator' );
		if ( $admin && ! $admin->has_cap( self::CAP ) ) {
			$admin->add_cap( self::CAP );
		}
	}

	/**
	 * Whether a user may use the portal.
	 *
	 * @param int|null $user_id User ID (defaults to current user).
	 * @return bool
	 */
	public static function can_use_portal( $user_id = null ) {
		$user_id = null === $user_id ? get_current_user_id() : (int) $user_id;
		return $user_id && user_can( $user_id, self::CAP );
	}

	/**
	 * Whether a user only uses the portal (no wp-admin).
	 *
	 * Anyone who can't edit posts in WordPress is a portal-only user.
	 *
	 * @param int|null $user_id User ID.
	 * @return bool
	 */
	public static function is_portal_only( $user_id = null ) {
		$user_id = null === $user_id ? get_current_user_id() : (int) $user_id;
		return self::can_use_portal( $user_id ) && ! user_can( $user_id, 'edit_posts' );
	}

	/**
	 * Whether the current user may manage a section, and which entries.
	 *
	 * @param array $section Section definition.
	 * @return bool
	 */
	public static function can_manage_section( array $section ) {
		if ( ! self::can_use_portal() || ! $section['enabled'] ) {
			return false;
		}
		/**
		 * Filters whether the current user may manage a section in the portal.
		 *
		 * @param bool  $allowed Whether allowed.
		 * @param array $section Section definition.
		 */
		return (bool) apply_filters( 'mnprcp_can_manage_section', true, $section );
	}

	/**
	 * Whether the current user may edit a page's content in the portal.
	 *
	 * @since 1.4.0
	 *
	 * @param array $page Page definition.
	 * @return bool
	 */
	public static function can_manage_page( array $page ) {
		if ( ! self::can_use_portal() || ! $page['enabled'] || ! $page['fields'] ) {
			return false;
		}
		/**
		 * Filters whether the current user may edit a page in the portal.
		 *
		 * @since 1.4.0
		 *
		 * @param bool  $allowed Whether allowed.
		 * @param array $page    Page definition.
		 */
		return (bool) apply_filters( 'mnprcp_can_manage_page', true, $page );
	}

	/**
	 * Whether the current user may edit Business details in the portal.
	 *
	 * @since 1.4.1
	 *
	 * @return bool
	 */
	public static function can_manage_site_details() {
		if ( ! self::can_use_portal() || ! MNPRCP_Config::get()['site_details']['fields'] ) {
			return false;
		}
		/**
		 * Filters whether the current user may edit Business details in the portal.
		 *
		 * @since 1.4.1
		 *
		 * @param bool $allowed Whether allowed.
		 */
		return (bool) apply_filters( 'mnprcp_can_manage_site_details', true );
	}

	/**
	 * Whether the current user only sees their own entries in a section.
	 *
	 * Site administrators always see everything.
	 *
	 * @param array $section Section definition.
	 * @return bool
	 */
	public static function own_only( array $section ) {
		return ! empty( $section['own_only'] ) && ! current_user_can( 'edit_others_posts' );
	}

	/**
	 * Whether the current user may edit a particular post through the portal.
	 *
	 * @param WP_Post $post    Post.
	 * @param array   $section Section definition.
	 * @return bool
	 */
	public static function can_edit_post( $post, array $section ) {
		if ( ! $post || $post->post_type !== $section['post_type'] || 'trash' === $post->post_status ) {
			return false;
		}
		if ( ! self::can_manage_section( $section ) ) {
			return false;
		}
		if ( self::own_only( $section ) && get_current_user_id() !== (int) $post->post_author ) {
			return false;
		}
		return in_array( $post->post_status, array( 'publish', 'draft', 'pending', 'future', 'private' ), true );
	}
}
