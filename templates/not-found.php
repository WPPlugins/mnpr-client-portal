<?php
/**
 * Portal page not found.
 *
 * @package MNPR_Client_Portal
 * @var array $d Template data.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="mp-empty">
	<h1><?php esc_html_e( 'Page not found', 'mnpr-client-portal' ); ?></h1>
	<p><?php esc_html_e( 'That page doesn\'t exist, or you don\'t have access to it.', 'mnpr-client-portal' ); ?></p>
	<a class="mp-btn mp-btn-primary" href="<?php echo esc_url( MNPRCP_Portal::url() ); ?>"><?php esc_html_e( 'Go to the dashboard', 'mnpr-client-portal' ); ?></a>
</div>
