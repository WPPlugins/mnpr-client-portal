<?php
/**
 * "Showing content on your website": the reference shown on the Tools screen.
 *
 * Before 1.4.0 this was its own "Displaying content" screen. Ready-made
 * snippets for each page, list and Business details now live on the Content
 * screen's "On your website" tab; this keeps the general reference.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Display reference.
 */
class MNPRCP_Admin_Display {

	/**
	 * Old screen slug (before 1.4.0), redirected to the Content screen.
	 */
	const PAGE = 'mnprcp-display';

	/**
	 * A code snippet with a Copy button.
	 *
	 * @param string $code Code to show and copy.
	 * @return string
	 */
	private static function snip( $code ) {
		return '<span class="mnprcp-snip mnprcp-snip-inline"><code>' . esc_html( $code ) . '</code>' .
			'<button type="button" class="mn-btn mn-btn-outline mn-btn-sm mnprcp-copy" data-mnprcp-copy data-done="' . esc_attr__( 'Copied', 'mnpr-client-portal' ) . '"><span data-copy-label>' . esc_html__( 'Copy', 'mnpr-client-portal' ) . '</span></button></span>';
	}

	/**
	 * Print the reference.
	 */
	public static function reference() {
		$config  = MNPRCP_Config::get();
		$content = admin_url( 'admin.php?page=' . MNPRCP_Admin_Setup::PAGE . '&tab=web' );

		// Example names, taken from this site's setup.
		$ex_field = 'venue';
		foreach ( $config['sections'] as $s ) {
			if ( ! empty( $s['fields'] ) ) {
				$ex_field = $s['fields'][0]['name'];
				break;
			}
		}
		$ex_site  = ! empty( $config['site_details']['fields'] ) ? $config['site_details']['fields'][0]['name'] : 'phone';
		$ex_page  = 'about';
		$ex_pagef = 'intro';
		foreach ( $config['pages'] as $p ) {
			if ( ! empty( $p['fields'] ) ) {
				$ex_page  = $p['key'];
				$ex_pagef = $p['fields'][0]['name'];
				break;
			}
		}
		?>
		<section class="mn-card mnprcp-tools-card mnprcp-reference" id="reference">
			<h2 class="mnprcp-card-title"><?php esc_html_e( 'Showing content on your website', 'mnpr-client-portal' ); ?></h2>
			<p class="description">
				<?php
				printf(
					/* translators: %s: link to the Content screen. */
					esc_html__( 'Everything clients add is saved as normal WordPress content. Ready-made snippets for each page and list are on the "On your website" tab in %s.', 'mnpr-client-portal' ),
					'<a href="' . esc_url( $content ) . '">' . esc_html__( 'Content', 'mnpr-client-portal' ) . '</a>'
				);
				?>
			</p>

			<div class="mnprcp-ways">
				<div class="mnprcp-way">
					<h3><span class="dashicons dashicons-visibility" aria-hidden="true"></span> <?php esc_html_e( 'Automatically', 'mnpr-client-portal' ); ?></h3>
					<p><?php esc_html_e( 'Each list can add its fields to every item\'s own page. Choose which fields appear in the field\'s settings.', 'mnpr-client-portal' ); ?></p>
				</div>
				<div class="mnprcp-way">
					<h3><span class="dashicons dashicons-block-default" aria-hidden="true"></span> <?php esc_html_e( 'Blocks', 'mnpr-client-portal' ); ?></h3>
					<p><?php esc_html_e( 'In the block editor, search for "Client Portal". The list block shows a list\'s items; the field block shows one value.', 'mnpr-client-portal' ); ?></p>
				</div>
				<div class="mnprcp-way">
					<h3><span class="dashicons dashicons-shortcode" aria-hidden="true"></span> <?php esc_html_e( 'Shortcodes', 'mnpr-client-portal' ); ?></h3>
					<p><?php esc_html_e( 'Work in any editor, widget or page builder text element.', 'mnpr-client-portal' ); ?></p>
				</div>
				<div class="mnprcp-way">
					<h3><span class="dashicons dashicons-admin-customizer" aria-hidden="true"></span> <?php esc_html_e( 'Page builders', 'mnpr-client-portal' ); ?></h3>
					<p><?php esc_html_e( 'Breakdance, Elementor, Bricks and others can read list fields as custom fields (post meta), and pages and Business details as site options.', 'mnpr-client-portal' ); ?></p>
				</div>
			</div>

			<h3 class="mnprcp-h3"><?php esc_html_e( 'Shortcode options', 'mnpr-client-portal' ); ?></h3>
			<dl class="mnprcp-ref">
				<dt><code>[mnprcp_page]</code></dt>
				<dd>
					<code>page</code> <?php esc_html_e( 'page key (required)', 'mnpr-client-portal' ); ?> ·
					<code>name</code> <?php esc_html_e( 'field name (required)', 'mnpr-client-portal' ); ?> ·
					<code>label</code> 1, 0 ·
					<code>size</code> <?php esc_html_e( 'image size, e.g. medium or large', 'mnpr-client-portal' ); ?> ·
					<code>link</code> 1, 0
				</dd>
				<dt><code>[mnprcp_list]</code></dt>
				<dd>
					<code>section</code> <?php esc_html_e( 'list key (required)', 'mnpr-client-portal' ); ?> ·
					<code>show</code> all, upcoming, past ·
					<code>layout</code> list, cards ·
					<code>limit</code> <?php esc_html_e( 'number of items (default 10)', 'mnpr-client-portal' ); ?> ·
					<code>fields</code> <?php esc_html_e( 'field names, comma-separated (default: those set to show in lists)', 'mnpr-client-portal' ); ?> ·
					<code>image</code> 1, 0 ·
					<code>link</code> 1, 0 ·
					<code>empty</code> <?php esc_html_e( 'text to show when there\'s nothing to list', 'mnpr-client-portal' ); ?>
				</dd>
				<dt><code>[mnprcp_field]</code></dt>
				<dd>
					<code>name</code> <?php esc_html_e( 'field name (required)', 'mnpr-client-portal' ); ?> ·
					<code>post_id</code> <?php esc_html_e( 'item to show (default: the current one)', 'mnpr-client-portal' ); ?> ·
					<code>label</code> 1, 0 ·
					<code>size</code> <?php esc_html_e( 'image size, e.g. medium or large', 'mnpr-client-portal' ); ?> ·
					<code>link</code> 1, 0
				</dd>
				<dt><code>[mnprcp_site]</code></dt>
				<dd>
					<code>name</code> <?php esc_html_e( 'Business details field name (required)', 'mnpr-client-portal' ); ?> ·
					<code>label</code> 1, 0 ·
					<code>size</code> ·
					<code>link</code> 1, 0
				</dd>
			</dl>

			<h3 class="mnprcp-h3"><?php esc_html_e( 'In theme templates (PHP)', 'mnpr-client-portal' ); ?></h3>
			<ul class="mnprcp-display-lists">
				<li><?php echo self::snip( "<?php mnprcp_the_page_field( '" . $ex_page . "', '" . $ex_pagef . "' ); ?>" ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <span class="description"><?php esc_html_e( 'Prints a page field, formatted', 'mnpr-client-portal' ); ?></span></li>
				<li><?php echo self::snip( "<?php mnprcp_the_field( '" . $ex_field . "' ); ?>" ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <span class="description"><?php esc_html_e( 'Prints a field of the current list item, formatted', 'mnpr-client-portal' ); ?></span></li>
				<li><?php echo self::snip( "<?php \$value = mnprcp_get_field( '" . $ex_field . "' ); ?>" ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <span class="description"><?php esc_html_e( 'Gets the raw value, to use in your own code', 'mnpr-client-portal' ); ?></span></li>
				<li><?php echo self::snip( "<?php mnprcp_the_site_detail( '" . $ex_site . "' ); ?>" ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <span class="description"><?php esc_html_e( 'Prints a Business details field, formatted', 'mnpr-client-portal' ); ?></span></li>
			</ul>
			<p class="description"><?php esc_html_e( 'List fields are stored as normal post meta under the field name, so get_post_meta() works too.', 'mnpr-client-portal' ); ?></p>
		</section>
		<?php
	}
}
