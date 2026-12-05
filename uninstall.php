<?php
/**
 * Runs when the plugin is deleted.
 *
 * List content (posts and their values) is always kept. The setup, Business details, page content,
 * version history, temporary data and the Portal user role are only removed if the site owner
 * chose that in Client Portal → Tools.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Remove the plugin's settings from the current site, if the owner asked for that.
 */
function mnprcp_uninstall_site() {
	if ( ! get_option( 'mnprcp_delete_data_on_uninstall' ) ) {
		return;
	}

	global $wpdb;
	$patterns = array(
		$wpdb->esc_like( 'mnprcp_' ) . '%',
		$wpdb->esc_like( '_transient_mnprcp_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_mnprcp_' ) . '%',
	);
	foreach ( $patterns as $pattern ) {
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $pattern ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	// Version history and drafts.
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}mnprcp_versions" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange

	// Portal users keep their accounts but lose the portal role (and with it, any access).
	remove_role( 'mnprcp_client' );
	foreach ( wp_roles()->role_objects as $role ) {
		if ( $role->has_cap( 'mnprcp_portal' ) ) {
			$role->remove_cap( 'mnprcp_portal' );
		}
	}

	// The "Pro" notice's dismissed flag.
	delete_metadata( 'user', 0, 'mnprcp_pro_notice_dismissed', '', true );
}

if ( is_multisite() ) {
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $mnprcp_site_id ) {
		switch_to_blog( $mnprcp_site_id );
		mnprcp_uninstall_site();
		restore_current_blog();
	}
} else {
	mnprcp_uninstall_site();
}
wp_cache_flush();
