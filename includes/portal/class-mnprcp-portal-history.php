<?php
/**
 * The History screen in the portal: earlier versions of a page, a list item
 * or Business details, with View and Restore.
 *
 * @package MNPR_Client_Portal
 * @since   1.5.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Portal history screens.
 */
class MNPRCP_Portal_History {

	/**
	 * A page's history.
	 *
	 * @param array $page Page definition.
	 */
	public static function page( array $page ) {
		self::screen(
			array(
				'type'    => 'page',
				'key'     => $page['key'],
				'label'   => $page['label'],
				'fields'  => $page['fields'],
				'current' => MNPRCP_History::page_snapshot( $page ),
				'back'    => MNPRCP_Portal::url( $page['key'] ),
				'nav'     => 'page-' . $page['key'],
				'restore' => function ( $version ) use ( $page ) {
					return MNPRCP_History::restore_page( $page, $version );
				},
			)
		);
	}

	/**
	 * Business details history.
	 */
	public static function site() {
		$config = MNPRCP_Config::get();
		if ( ! $config['site_details']['fields'] || ! MNPRCP_Roles::can_manage_site_details() ) {
			MNPRCP_Portal_View::render( 'not-found', array( 'title' => __( 'Page not found', 'mnpr-client-portal' ) ), 404 );
		}
		self::screen(
			array(
				'type'    => 'site',
				'key'     => 'site',
				'label'   => $config['site_details']['label'],
				'fields'  => $config['site_details']['fields'],
				'current' => MNPRCP_History::site_snapshot(),
				'back'    => MNPRCP_Portal::url( 'site-details' ),
				'nav'     => 'site-details',
				'restore' => function ( $version ) {
					return MNPRCP_History::restore_site( $version );
				},
			)
		);
	}

	/**
	 * A list item's history.
	 *
	 * @param array $section Section definition.
	 * @param int   $post_id Post ID.
	 */
	public static function post( array $section, $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post || ! MNPRCP_Roles::can_edit_post( $post, $section ) ) {
			MNPRCP_Portal_View::render( 'not-found', array( 'title' => __( 'Page not found', 'mnpr-client-portal' ) ), 404 );
		}
		self::screen(
			array(
				'type'    => 'post',
				'key'     => (string) $post->ID,
				'label'   => '' !== $post->post_title ? $post->post_title : $section['singular'],
				'fields'  => $section['fields'],
				'section' => $section,
				'current' => MNPRCP_History::post_snapshot( $post, $section ),
				'back'    => MNPRCP_Portal::url( $section['key'] . '/' . $post->ID ),
				'nav'     => 'section-' . $section['key'],
				'restore' => function ( $version ) use ( $post, $section ) {
					return MNPRCP_History::restore_post( $post, $section, $version );
				},
			)
		);
	}

	/**
	 * Show the versions, and restore one when asked.
	 *
	 * @param array $s Screen settings.
	 */
	private static function screen( array $s ) {
		$errors = array();
		$nonce  = 'mnprcp_restore_' . $s['type'] . '_' . $s['key'];

		if ( MNPRCP_Portal::is_post() ) {
			$id = isset( $_POST['version'] ) ? absint( $_POST['version'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification -- checked just below.
			if ( ! MNPRCP_Portal::verify_nonce( $nonce ) ) {
				$errors[] = __( 'Your session timed out, so nothing was restored. Please try again.', 'mnpr-client-portal' );
			} else {
				$version = MNPRCP_History::get( $s['type'], $s['key'], $id );
				if ( ! $version ) {
					$errors[] = __( 'That version is no longer kept.', 'mnpr-client-portal' );
				} else {
					$result = call_user_func( $s['restore'], $version );
					if ( ! $result ) {
						wp_safe_redirect( add_query_arg( 'saved', 'restored', $s['back'] ) );
						exit;
					}
					$errors[] = isset( $result['_form'] ) ? implode( ' ', (array) $result['_form'] ) : __( 'That version couldn\'t be restored, because some of its content no longer fits the fields as they are now.', 'mnpr-client-portal' );
				}
			}
		}

		$versions   = MNPRCP_History::versions( $s['type'], $s['key'] );
		$live_found = false;
		foreach ( $versions as $i => $version ) {
			$changed                   = MNPRCP_History::changed( $version['data'], $s['current'] );
			$versions[ $i ]['changed'] = $changed;
			// Only the newest version that matches the current content is tagged "Current version"; older copies of the same content are marked as the same.
			$versions[ $i ]['live'] = ! $changed && ! $live_found;
			$versions[ $i ]['same'] = ! $changed && $live_found;
			if ( ! $changed ) {
				$live_found = true;
			}
		}

		MNPRCP_Portal_View::render(
			'history',
			array(
				/* translators: %s: name of the page, item or "Business details". */
				'title'    => sprintf( __( 'History: %s', 'mnpr-client-portal' ), $s['label'] ),
				'nav'      => $s['nav'],
				'back'     => $s['back'],
				'fields'   => $s['fields'],
				'section'  => isset( $s['section'] ) ? $s['section'] : null,
				'versions' => $versions,
				'errors'   => $errors,
				'nonce'    => $nonce,
				'keep'     => MNPRCP_History::KEEP,
			)
		);
	}

	/**
	 * Labels for the changed fields of a version, for "Differs from now: …".
	 *
	 * @param array $changed Changed names from MNPRCP_History::changed().
	 * @param array $fields  Field definitions.
	 * @return string[]
	 */
	public static function changed_labels( array $changed, array $fields ) {
		$labels = array();
		$core   = array(
			'_title'     => __( 'Title', 'mnpr-client-portal' ),
			'_content'   => __( 'Description', 'mnpr-client-portal' ),
			'_thumbnail' => __( 'Main image', 'mnpr-client-portal' ),
		);
		foreach ( $changed as $name ) {
			if ( isset( $core[ $name ] ) ) {
				$labels[] = $core[ $name ];
				continue;
			}
			foreach ( $fields as $field ) {
				if ( $field['name'] === $name ) {
					$labels[] = $field['label'];
				}
			}
		}
		return $labels;
	}
}
