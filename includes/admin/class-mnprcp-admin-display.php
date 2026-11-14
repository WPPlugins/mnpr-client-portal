<?php
/**
 * "Displaying content" screen: every way to show portal content on the website,
 * with copy-ready snippets for this site's own sections and fields.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Displaying content screen.
 */
class MNPRCP_Admin_Display {

	const PAGE = 'mnprcp-display';

	/**
	 * A code snippet with a Copy button.
	 *
	 * @param string $code Code to show and copy.
	 * @return string
	 */
	private static function snip( $code ) {
		return '<span class="mnprcp-snip mnprcp-snip-inline"><code>' . esc_html( $code ) . '</code>' .
			'<button type="button" class="button button-small mnprcp-copy" data-mnprcp-copy data-done="' . esc_attr__( 'Copied', 'mnpr-client-portal' ) . '">' . esc_html__( 'Copy', 'mnpr-client-portal' ) . '</button></span>';
	}

	/**
	 * Whether a field holds several values (so page builders can't show it directly).
	 *
	 * @param array $field Field.
	 * @return bool
	 */
	private static function holds_many( array $field ) {
		return in_array( $field['type'], array( 'gallery', 'group', 'repeater', 'checkbox' ), true ) || ( 'select' === $field['type'] && ! empty( $field['multiple'] ) );
	}

	/**
	 * Tick or dash for the "on the website" columns.
	 *
	 * @param bool $on Shown.
	 * @return string
	 */
	private static function tick( $on ) {
		return $on
			? '<span class="dashicons dashicons-yes" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__( 'Yes', 'mnpr-client-portal' ) . '</span>'
			: '<span aria-hidden="true">&mdash;</span><span class="screen-reader-text">' . esc_html__( 'No', 'mnpr-client-portal' ) . '</span>';
	}

	/**
	 * Render the page.
	 */
	public static function render() {
		if ( ! current_user_can( MNPRCP_Admin::CAP ) ) {
			return;
		}
		$config    = MNPRCP_Config::get();
		$sections  = array_values(
			array_filter(
				$config['sections'],
				function ( $s ) {
					return $s['enabled'];
				}
			)
		);
		$setup_url = admin_url( 'admin.php?page=' . MNPRCP_Admin_Setup::PAGE );

		// Example names for the PHP section, taken from this site's setup.
		$ex_field = 'venue';
		foreach ( $sections as $s ) {
			if ( ! empty( $s['fields'] ) ) {
				$ex_field = $s['fields'][0]['name'];
				break;
			}
		}
		$ex_site = ! empty( $config['site_details']['fields'] ) ? $config['site_details']['fields'][0]['name'] : 'phone';
		?>
		<div class="wrap mnprcp-wrap mnprcp-display">
			<?php MNPRCP_Admin::header( __( 'Displaying content', 'mnpr-client-portal' ) ); ?>

			<p class="mnprcp-lead"><?php esc_html_e( 'Everything clients add in the portal is saved as normal WordPress content, so you can show it on your website in whichever way suits how the site is built.', 'mnpr-client-portal' ); ?></p>

			<div class="mnprcp-ways">
				<div class="mnprcp-way">
					<h2><span class="dashicons dashicons-visibility" aria-hidden="true"></span> <?php esc_html_e( 'Automatically', 'mnpr-client-portal' ); ?></h2>
					<p><?php esc_html_e( 'Each section can add its fields to every item\'s own page. Choose which fields appear with "Show on its page" in Sections & fields.', 'mnpr-client-portal' ); ?></p>
				</div>
				<div class="mnprcp-way">
					<h2><span class="dashicons dashicons-block-default" aria-hidden="true"></span> <?php esc_html_e( 'Blocks', 'mnpr-client-portal' ); ?></h2>
					<p><?php esc_html_e( 'In the block editor, search for "Client Portal". The list block shows a section\'s items; the field block shows one value. Both are set with drop-downs.', 'mnpr-client-portal' ); ?></p>
				</div>
				<div class="mnprcp-way">
					<h2><span class="dashicons dashicons-shortcode" aria-hidden="true"></span> <?php esc_html_e( 'Shortcodes', 'mnpr-client-portal' ); ?></h2>
					<p><?php esc_html_e( 'Work in any editor, widget or page builder text element. Ready-made ones for your sections are below.', 'mnpr-client-portal' ); ?></p>
				</div>
				<div class="mnprcp-way">
					<h2><span class="dashicons dashicons-admin-customizer" aria-hidden="true"></span> <?php esc_html_e( 'Page builders', 'mnpr-client-portal' ); ?></h2>
					<p><?php esc_html_e( 'Breakdance, Elementor, Bricks and others can read fields directly: choose their custom field (post meta) option and enter the field name shown below.', 'mnpr-client-portal' ); ?></p>
				</div>
			</div>

			<?php if ( ! $sections && empty( $config['site_details']['fields'] ) ) : ?>
				<div class="notice notice-info inline"><p>
					<?php
					printf(
						/* translators: %s: link to Sections & fields. */
						esc_html__( 'Nothing set up yet. Add sections and fields in %s, then come back here for ready-made shortcodes.', 'mnpr-client-portal' ),
						'<a href="' . esc_url( $setup_url ) . '">' . esc_html__( 'Sections & fields', 'mnpr-client-portal' ) . '</a>'
					);
					?>
				</p></div>
			<?php endif; ?>

			<?php foreach ( $sections as $section ) : ?>
				<?php
				$has_date = false;
				foreach ( $section['fields'] as $f ) {
					if ( in_array( $f['type'], array( 'date', 'datetime' ), true ) ) {
						$has_date = true;
						break;
					}
				}
				$show_page = MNPRCP_Display::shown_names( $section, 'page' );
				$show_list = MNPRCP_Display::shown_names( $section, 'list' );
				?>
				<section class="mnprcp-card mnprcp-display-section">
					<h2><?php echo esc_html( $section['label'] ); ?></h2>

					<p class="mnprcp-display-meta">
						<?php
						echo esc_html(
							$section['auto_display']
								? __( 'Fields are added to each item\'s page automatically.', 'mnpr-client-portal' )
								: __( 'Fields aren\'t added automatically. Use blocks, shortcodes or a page builder.', 'mnpr-client-portal' )
						);
						?>
						<?php if ( 'existing' !== $section['source'] && $section['public'] && $section['has_archive'] && '' !== $section['slug'] ) : ?>
							<?php esc_html_e( 'Listing page:', 'mnpr-client-portal' ); ?>
							<a href="<?php echo esc_url( home_url( '/' . $section['slug'] . '/' ) ); ?>"><?php echo esc_html( home_url( '/' . $section['slug'] . '/' ) ); ?></a>
						<?php endif; ?>
					</p>

					<h3><?php esc_html_e( 'Lists', 'mnpr-client-portal' ); ?></h3>
					<ul class="mnprcp-display-lists">
						<li><?php echo self::snip( '[mnprcp_list section="' . $section['key'] . '"]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in snip(). ?> <span class="description"><?php esc_html_e( 'Newest first', 'mnpr-client-portal' ); ?></span></li>
						<?php if ( $has_date ) : ?>
							<li><?php echo self::snip( '[mnprcp_list section="' . $section['key'] . '" show="upcoming"]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <span class="description"><?php esc_html_e( 'Upcoming only, soonest first', 'mnpr-client-portal' ); ?></span></li>
						<?php endif; ?>
						<li><?php echo self::snip( '[mnprcp_list section="' . $section['key'] . '" layout="cards" limit="6"]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <span class="description"><?php esc_html_e( 'Cards, six at most', 'mnpr-client-portal' ); ?></span></li>
					</ul>

					<?php if ( $section['fields'] ) : ?>
						<h3><?php esc_html_e( 'Fields', 'mnpr-client-portal' ); ?></h3>
						<table class="widefat striped mnprcp-display-table">
							<thead>
								<tr>
									<th scope="col"><?php esc_html_e( 'Field', 'mnpr-client-portal' ); ?></th>
									<th scope="col"><?php esc_html_e( 'Shortcode', 'mnpr-client-portal' ); ?></th>
									<th scope="col"><?php esc_html_e( 'Page builder field', 'mnpr-client-portal' ); ?></th>
									<th scope="col" class="mnprcp-col-tick"><?php esc_html_e( 'On its page', 'mnpr-client-portal' ); ?></th>
									<th scope="col" class="mnprcp-col-tick"><?php esc_html_e( 'In lists', 'mnpr-client-portal' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $section['fields'] as $f ) : ?>
									<?php $type = MNPRCP_Field_Types::get( $f['type'] ); ?>
									<tr>
										<td><strong><?php echo esc_html( $f['label'] ); ?></strong><br><span class="description"><?php echo esc_html( $type ? $type->label() : $f['type'] ); ?></span></td>
										<td><?php echo self::snip( '[mnprcp_field name="' . $f['name'] . '"]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
										<td>
											<?php if ( self::holds_many( $f ) ) : ?>
												<span class="description"><?php esc_html_e( 'Holds several values. Use the shortcode or block.', 'mnpr-client-portal' ); ?></span>
											<?php else : ?>
												<?php echo self::snip( $f['name'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
											<?php endif; ?>
										</td>
										<td class="mnprcp-col-tick"><?php echo self::tick( $section['auto_display'] && in_array( $f['name'], $show_page, true ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
										<td class="mnprcp-col-tick"><?php echo self::tick( in_array( $f['name'], $show_list, true ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
						<p class="description">
							<?php esc_html_e( 'Field shortcodes show the value of the item being viewed (or the current item in a query loop). To show one from a particular item elsewhere, add post_id="123".', 'mnpr-client-portal' ); ?>
							<a href="<?php echo esc_url( $setup_url ); ?>"><?php esc_html_e( 'Change which fields appear', 'mnpr-client-portal' ); ?></a>
						</p>
					<?php endif; ?>
				</section>
			<?php endforeach; ?>

			<?php if ( ! empty( $config['site_details']['fields'] ) ) : ?>
				<section class="mnprcp-card mnprcp-display-section">
					<h2><?php echo esc_html( $config['site_details']['label'] ); ?></h2>
					<p class="mnprcp-display-meta"><?php esc_html_e( 'Site-wide details work anywhere: pages, posts, headers, footers and templates.', 'mnpr-client-portal' ); ?></p>
					<table class="widefat striped mnprcp-display-table">
						<thead>
							<tr>
								<th scope="col"><?php esc_html_e( 'Detail', 'mnpr-client-portal' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Shortcode', 'mnpr-client-portal' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Site option', 'mnpr-client-portal' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $config['site_details']['fields'] as $f ) : ?>
								<tr>
									<td><strong><?php echo esc_html( $f['label'] ); ?></strong></td>
									<td><?php echo self::snip( '[mnprcp_site name="' . $f['name'] . '"]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
									<td><?php echo self::snip( 'mnprcp_site_' . $f['name'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
					<p class="description"><?php esc_html_e( 'Use the site option name where your page builder can read site options; otherwise use the shortcode.', 'mnpr-client-portal' ); ?></p>
					<?php
					$mnprcp_email_fields = array_filter(
						$config['site_details']['fields'],
						function ( $f ) {
							return isset( $f['type'] ) && 'email' === $f['type'];
						}
					);
					?>
					<?php if ( $mnprcp_email_fields ) : ?>
						<h3><?php esc_html_e( 'Contact form emails', 'mnpr-client-portal' ); ?></h3>
						<p class="description"><?php esc_html_e( 'To send a form\'s emails to an address your client keeps up to date here, use this as the recipient in your form plugin. It\'s swapped for the saved address when the email is sent, or the site\'s admin email if it\'s empty.', 'mnpr-client-portal' ); ?></p>
						<table class="widefat striped mnprcp-display-table">
							<tbody>
								<?php foreach ( $mnprcp_email_fields as $f ) : ?>
									<tr>
										<td><strong><?php echo esc_html( $f['label'] ); ?></strong></td>
										<td><?php echo self::snip( 'portal-' . $f['name'] . '@' . MNPRCP_Site_Tools::MAIL_DOMAIN ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					<?php endif; ?>
				</section>
			<?php endif; ?>

			<section class="mnprcp-card mnprcp-display-section">
				<h2><?php esc_html_e( 'Shortcode options', 'mnpr-client-portal' ); ?></h2>
				<dl class="mnprcp-ref">
					<dt><code>[mnprcp_list]</code></dt>
					<dd>
						<code>section</code> <?php esc_html_e( 'section name (required)', 'mnpr-client-portal' ); ?> ·
						<code>show</code> all, upcoming, past ·
						<code>layout</code> list, cards ·
						<code>limit</code> <?php esc_html_e( 'number of items (default 10)', 'mnpr-client-portal' ); ?> ·
						<code>fields</code> <?php esc_html_e( 'field names, comma-separated (default: those ticked "Show in lists")', 'mnpr-client-portal' ); ?> ·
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
						<code>name</code> <?php esc_html_e( 'detail name (required)', 'mnpr-client-portal' ); ?> ·
						<code>label</code> 1, 0 ·
						<code>size</code> ·
						<code>link</code> 1, 0
					</dd>
				</dl>
			</section>

			<section class="mnprcp-card mnprcp-display-section">
				<h2><?php esc_html_e( 'In theme templates (PHP)', 'mnpr-client-portal' ); ?></h2>
				<ul class="mnprcp-display-lists">
					<li><?php echo self::snip( "<?php mnprcp_the_field( '" . $ex_field . "' ); ?>" ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <span class="description"><?php esc_html_e( 'Prints a field of the current item, formatted', 'mnpr-client-portal' ); ?></span></li>
					<li><?php echo self::snip( "<?php \$value = mnprcp_get_field( '" . $ex_field . "' ); ?>" ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <span class="description"><?php esc_html_e( 'Gets the raw value, to use in your own code', 'mnpr-client-portal' ); ?></span></li>
					<li><?php echo self::snip( "<?php mnprcp_the_site_detail( '" . $ex_site . "' ); ?>" ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <span class="description"><?php esc_html_e( 'Prints a site detail, formatted', 'mnpr-client-portal' ); ?></span></li>
				</ul>
				<p class="description"><?php esc_html_e( 'Values are stored as normal post meta under the field name, so get_post_meta() works too.', 'mnpr-client-portal' ); ?></p>
			</section>
		</div>
		<?php
	}
}
