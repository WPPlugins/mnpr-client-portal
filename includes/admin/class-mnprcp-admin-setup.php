<?php
/**
 * Content screen: starters for a new site and the setup builder (pages, lists
 * and Business details, with their fields and how to show them on the site).
 *
 * The builder edits the whole setup in the browser and posts it back as JSON.
 * It is saved through the same validator as imports, so nothing invalid can be
 * stored. If there are problems, the unsaved setup is kept so no work is lost.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Setup screen.
 */
class MNPRCP_Admin_Setup {

	const PAGE = 'mnprcp';

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'admin_post_mnprcp_save_setup', array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_post_mnprcp_apply_preset', array( __CLASS__, 'handle_preset' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	/**
	 * Builder script and its data.
	 *
	 * @param string $hook Screen hook.
	 */
	public static function assets( $hook ) {
		if ( 'toplevel_page_' . self::PAGE !== $hook || MNPRCP_Admin_Content::target() ) {
			return;
		}
		wp_enqueue_script( 'mnprcp-admin-copy', MNPRCP_URL . 'assets/admin-copy.js', array(), MNPRCP_Admin::version( 'admin-copy.js' ), true );
		wp_enqueue_script( 'mnprcp-builder', MNPRCP_URL . 'assets/admin-builder.js', array( 'jquery', 'jquery-ui-sortable' ), MNPRCP_Admin::version( 'admin-builder.js' ), true );

		$draft  = get_transient( self::draft_key() );
		$config = MNPRCP_Config::get();
		if ( is_string( $draft ) ) {
			$decoded = json_decode( $draft, true );
			if ( is_array( $decoded ) ) {
				$config = $decoded;
			}
		}

		$types = array();
		foreach ( MNPRCP_Field_Types::all() as $type ) {
			$types[] = array(
				'name'     => $type->name(),
				'label'    => $type->label(),
				'group'    => $type->group(),
				'settings' => $type->settings(),
			);
		}

		$post_types = array();
		foreach ( get_post_types( array( 'show_ui' => true ), 'objects' ) as $pt ) {
			if ( in_array( $pt->name, array( 'attachment', 'wp_block', 'wp_navigation', 'wp_template', 'wp_template_part' ), true ) ) {
				continue;
			}
			$post_types[] = array(
				'name'  => $pt->name,
				'label' => $pt->labels->name,
			);
		}

		$data = array(
			'config'         => $config,
			'savedKeys'      => self::saved_identity(),
			'types'          => $types,
			'icons'          => MNPRCP_Validator::ICONS,
			'postTypes'      => $post_types,
			'reserved'       => array(
				'sections' => MNPRCP_Validator::RESERVED_SECTION_KEYS,
				'postType' => MNPRCP_Validator::RESERVED_POST_TYPES,
				'fields'   => MNPRCP_Validator::RESERVED_FIELD_NAMES,
			),
			'portalUrl'      => trailingslashit( MNPRCP_Portal::url() ),
			'focus'          => is_string( $draft ) ? (string) get_transient( self::draft_key() . '_focus' ) : '',
			'hasDraft'       => is_string( $draft ),
			// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only: which item and tab to open.
			'select'         => isset( $_GET['select'] ) ? sanitize_text_field( wp_unslash( $_GET['select'] ) ) : '',
			'tab'            => isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '',
			// phpcs:enable
			'longTypes'      => MNPRCP_Validator::LONG_TYPES,
			'homeUrl'        => trailingslashit( home_url() ),
			'toolsUrl'       => admin_url( 'admin.php?page=' . MNPRCP_Admin_Tools::PAGE . '#reference' ),
			'mailDomain'     => MNPRCP_Site_Tools::MAIL_DOMAIN,
			'contentUrl'     => admin_url( 'admin.php?page=' . self::PAGE . '&edit=' ),
			'contentEditing' => true,
			'presetsUrl'     => '#mnprcp-presets',
			'pagePrefix'     => MNPRCP_Values::PAGE_OPTION_PREFIX,
			'wpPages'        => self::website_pages(),
			'formatTypes'    => MNPRCP_Display::FORMAT_TYPES,
			/**
			 * Filters extra tick boxes shown on the Settings tab of pages, lists
			 * and Business details in the setup builder. Each is an array with
			 * prop (the setting's name, kept with mnprcp_validate_page,
			 * mnprcp_validate_section or mnprcp_validate_site_details), label,
			 * help, and kinds (any of "page", "list" and "site").
			 *
			 * @since 1.5.0
			 *
			 * @param array[] $settings Extra settings.
			 */
			'extraSettings'  => array_values( (array) apply_filters( 'mnprcp_builder_extra_settings', array() ) ),
			'strings'        => self::strings(),
		);
		wp_add_inline_script( 'mnprcp-builder', 'window.mnprcpBuilder = ' . wp_json_encode( $data ) . ';', 'before' );
	}

	/**
	 * Published website pages, for choosing where preview opens.
	 *
	 * @since 1.5.0
	 *
	 * @return array[] Each with id and title.
	 */
	private static function website_pages() {
		$out   = array();
		$pages = get_pages(
			array(
				'post_status' => 'publish',
				'sort_column' => 'menu_order,post_title',
				'number'      => 500,
			)
		);
		foreach ( (array) $pages as $page ) {
			$depth = count( get_post_ancestors( $page ) );
			$out[] = array(
				'id'    => (int) $page->ID,
				'title' => str_repeat( '— ', $depth ) . ( '' !== $page->post_title ? $page->post_title : __( '(no title)', 'mnpr-client-portal' ) ),
			);
		}
		return $out;
	}

	/**
	 * Post types and field names already saved, so the builder can warn before
	 * changing something existing content depends on.
	 *
	 * @return array
	 */
	private static function saved_identity() {
		$out = array(
			'postTypes' => array(),
			'fields'    => array(),
			'pages'     => array(),
		);
		foreach ( MNPRCP_Config::get()['sections'] as $s ) {
			$out['postTypes'][]               = $s['post_type'];
			$out['fields'][ $s['post_type'] ] = wp_list_pluck( $s['fields'], 'name' );
		}
		$out['pages'] = wp_list_pluck( MNPRCP_Config::get()['pages'], 'key' );
		return $out;
	}

	/**
	 * Text used by the builder.
	 *
	 * @return array
	 */
	private static function strings() {
		return array(
			'sections'             => __( 'Sections', 'mnpr-client-portal' ),
			'addSection'           => __( 'Add section', 'mnpr-client-portal' ),
			'newSection'           => __( 'New section', 'mnpr-client-portal' ),
			'siteDetails'          => __( 'Business details', 'mnpr-client-portal' ),
			'siteDetailsHelp'      => __( 'Facts used all over the site, such as contact details, opening hours, logo and social links. Each one can be shown anywhere: pages, headers, footers and templates.', 'mnpr-client-portal' ),
			'siteName'             => __( 'Name', 'mnpr-client-portal' ),
			'siteNameHelp'         => __( 'Shown in the portal menu.', 'mnpr-client-portal' ),
			'contentNav'           => __( 'Content in the portal', 'mnpr-client-portal' ),
			'pagesHeading'         => __( 'Pages', 'mnpr-client-portal' ),
			'listsHeading'         => __( 'Lists', 'mnpr-client-portal' ),
			'everywhereHeading'    => __( 'Everywhere on the site', 'mnpr-client-portal' ),
			'noPages'              => __( 'None yet', 'mnpr-client-portal' ),
			'noLists'              => __( 'None yet', 'mnpr-client-portal' ),
			'add'                  => __( 'Add', 'mnpr-client-portal' ),
			'newPage'              => __( 'New page', 'mnpr-client-portal' ),
			'kindPage'             => __( 'Page · appears once on the site', 'mnpr-client-portal' ),
			'kindList'             => __( 'List · many items of the same kind', 'mnpr-client-portal' ),
			'kindSite'             => __( 'Used all over the site', 'mnpr-client-portal' ),
			/* translators: %d: number of fields. */
			'nFields'              => __( '%d fields', 'mnpr-client-portal' ),
			'oneField'             => __( '1 field', 'mnpr-client-portal' ),
			'tabFields'            => __( 'Fields', 'mnpr-client-portal' ),
			'tabContent'           => __( 'Content', 'mnpr-client-portal' ),
			'tabWeb'               => __( 'On your website', 'mnpr-client-portal' ),
			'tabSettings'          => __( 'Settings', 'mnpr-client-portal' ),
			'copyShortcode'        => __( 'Copy shortcode', 'mnpr-client-portal' ),
			/* translators: %s: field label. */
			'moreFor'              => __( 'More options for %s', 'mnpr-client-portal' ),
			'done'                 => __( 'Done', 'mnpr-client-portal' ),
			'noFieldsYet'          => __( 'No fields yet. Add the first one below.', 'mnpr-client-portal' ),
			'nextPage'             => __( 'Next: save, then add the content yourself or leave it for your client in the portal.', 'mnpr-client-portal' ),
			'nextList'             => __( 'Next: save, then add the first items yourself or leave them for your client in the portal.', 'mnpr-client-portal' ),
			'contentSaveFirst'     => __( 'Save your changes first, then you can fill in the content.', 'mnpr-client-portal' ),
			'contentPage'          => __( 'Paste in your client\'s copy here, or leave it for them to fill in from the portal. Anything saved shows on the site straight away.', 'mnpr-client-portal' ),
			'contentList'          => __( 'Items in a list are added and edited in the portal, the same way your client does it.', 'mnpr-client-portal' ),
			'fillIn'               => __( 'Fill in the content', 'mnpr-client-portal' ),
			'openInPortal'         => __( 'Open in the portal', 'mnpr-client-portal' ),
			/* translators: %s: list name, e.g. "Events". */
			'openList'             => __( 'Open %s in the portal', 'mnpr-client-portal' ),
			'webLists'             => __( 'Show the list', 'mnpr-client-portal' ),
			'webFields'            => __( 'Show one field', 'mnpr-client-portal' ),
			'webEmails'            => __( 'Contact form emails', 'mnpr-client-portal' ),
			'webEmailsHelp'        => __( 'To send a form\'s emails to an address your client keeps up to date here, use this as the recipient in your form plugin. It\'s swapped for the saved address when the email is sent, or the site\'s admin email if it\'s empty.', 'mnpr-client-portal' ),
			'webRecipient'         => __( 'Recipient', 'mnpr-client-portal' ),
			'webMore'              => __( 'All shortcode options and theme functions are in Tools.', 'mnpr-client-portal' ),
			'webMoreLink'          => __( 'Open the reference', 'mnpr-client-portal' ),
			'usePageShortcodeNote' => __( 'Works on any page, post or template.', 'mnpr-client-portal' ),
			'usePageOption'        => __( 'Saved as this site option. Use it where your page builder can read site options; otherwise use the shortcode.', 'mnpr-client-portal' ),
			'pageName'             => __( 'Page name', 'mnpr-client-portal' ),
			'pageNameHelp'         => __( 'Your client sees this in the portal menu.', 'mnpr-client-portal' ),
			'pageEnabled'          => __( 'Page switched on', 'mnpr-client-portal' ),
			'pageEnabledHelp'      => __( 'Switching a page off hides it from the portal and its shortcodes show nothing. Its content is kept.', 'mnpr-client-portal' ),
			'displayLegend'        => __( 'How it shows on the website', 'mnpr-client-portal' ),
			'emptyText'            => __( 'If empty, show', 'mnpr-client-portal' ),
			'emptyTextHelp'        => __( 'Shown on the website when this is left blank, for example "Ask for a quote" or "To be announced". Your client doesn\'t see it in their form. Leave blank to show nothing.', 'mnpr-client-portal' ),
			'displayFormat'        => __( 'Display format', 'mnpr-client-portal' ),
			'displayFormatHelp'    => __( 'Wording around the value on the website. Put %value% where the value goes, for example "Doors %value%" or "From £%value%". Your client only types the value.', 'mnpr-client-portal' ),
			'previewPage'          => __( 'Preview opens on', 'mnpr-client-portal' ),
			'previewPageHome'      => __( 'The home page', 'mnpr-client-portal' ),
			'previewPageHelp'      => __( 'When your client previews unpublished changes, this is the page that opens first. It doesn\'t limit where the content can go: its shortcodes and blocks can be used on any number of pages. While previewing, your client can browse the whole website and sees the draft wherever this content appears. Choose the page where it matters most.', 'mnpr-client-portal' ),
			'pageKeyHelp'          => __( 'Used in the portal web address and the shortcodes. Lowercase letters, numbers and underscores. If you change it, update the shortcodes on your site.', 'mnpr-client-portal' ),
			'removePage'           => __( 'Remove page', 'mnpr-client-portal' ),
			'confirmDeletePage'    => __( 'Remove this page? Its content is kept and comes back if you add a page with the same address again.', 'mnpr-client-portal' ),
			'advanced'             => __( 'Advanced', 'mnpr-client-portal' ),
			'addTitle'             => __( 'What would you like to add?', 'mnpr-client-portal' ),
			'addIntro'             => __( 'You can add fields and change any of this afterwards.', 'mnpr-client-portal' ),
			'aPage'                => __( 'A page', 'mnpr-client-portal' ),
			'aPageDesc'            => __( 'Content that appears once, such as the About page text, a home page intro or a photo.', 'mnpr-client-portal' ),
			'aList'                => __( 'A list', 'mnpr-client-portal' ),
			'aListDesc'            => __( 'Many items of the same kind, such as events, news, services or team members.', 'mnpr-client-portal' ),
			'pagePlaceholder'      => __( 'e.g. About page', 'mnpr-client-portal' ),
			'listPlaceholder'      => __( 'e.g. Events', 'mnpr-client-portal' ),
			'addNameHelp'          => __( 'Your client sees this in the portal menu.', 'mnpr-client-portal' ),
			'addPage'              => __( 'Add page', 'mnpr-client-portal' ),
			'addList'              => __( 'Add list', 'mnpr-client-portal' ),
			'presetInstead'        => __( 'Start from a preset instead', 'mnpr-client-portal' ),
			'iconNames'            => array(
				'calendar'  => __( 'Calendar', 'mnpr-client-portal' ),
				'music'     => __( 'Music', 'mnpr-client-portal' ),
				'video'     => __( 'Video', 'mnpr-client-portal' ),
				'news'      => __( 'News', 'mnpr-client-portal' ),
				'image'     => __( 'Image', 'mnpr-client-portal' ),
				'star'      => __( 'Star', 'mnpr-client-portal' ),
				'quote'     => __( 'Quote', 'mnpr-client-portal' ),
				'list'      => __( 'List', 'mnpr-client-portal' ),
				'tag'       => __( 'Tag', 'mnpr-client-portal' ),
				'users'     => __( 'People', 'mnpr-client-portal' ),
				'user'      => __( 'Person', 'mnpr-client-portal' ),
				'map'       => __( 'Map pin', 'mnpr-client-portal' ),
				'clock'     => __( 'Clock', 'mnpr-client-portal' ),
				'food'      => __( 'Food', 'mnpr-client-portal' ),
				'cart'      => __( 'Basket', 'mnpr-client-portal' ),
				'tool'      => __( 'Tool', 'mnpr-client-portal' ),
				'heart'     => __( 'Heart', 'mnpr-client-portal' ),
				'home'      => __( 'Home', 'mnpr-client-portal' ),
				'mail'      => __( 'Envelope', 'mnpr-client-portal' ),
				'phone'     => __( 'Phone', 'mnpr-client-portal' ),
				'ticket'    => __( 'Ticket', 'mnpr-client-portal' ),
				'trophy'    => __( 'Trophy', 'mnpr-client-portal' ),
				'briefcase' => __( 'Briefcase', 'mnpr-client-portal' ),
				'brush'     => __( 'Brush', 'mnpr-client-portal' ),
				'car'       => __( 'Car', 'mnpr-client-portal' ),
				'leaf'      => __( 'Leaf', 'mnpr-client-portal' ),
				'file'      => __( 'Page', 'mnpr-client-portal' ),
				'grid'      => __( 'Grid', 'mnpr-client-portal' ),
			),
			'off'                  => __( 'Off', 'mnpr-client-portal' ),
			'sectionSettings'      => __( 'Section settings', 'mnpr-client-portal' ),
			'name'                 => __( 'List name', 'mnpr-client-portal' ),
			'nameHelp'             => __( 'Shown in the portal menu, e.g. "Events".', 'mnpr-client-portal' ),
			'singular'             => __( 'Name for one item', 'mnpr-client-portal' ),
			'singularHelp'         => __( 'Used on buttons, e.g. "Add event".', 'mnpr-client-portal' ),
			'icon'                 => __( 'Icon', 'mnpr-client-portal' ),
			'key'                  => __( 'Portal address', 'mnpr-client-portal' ),
			'keyHelp'              => __( 'Lowercase letters, numbers and underscores. Used in the portal web address.', 'mnpr-client-portal' ),
			'contentType'          => __( 'Content', 'mnpr-client-portal' ),
			'newType'              => __( 'Create a new content type', 'mnpr-client-portal' ),
			'existingType'         => __( 'Use an existing content type', 'mnpr-client-portal' ),
			'postTypeName'         => __( 'Content type name', 'mnpr-client-portal' ),
			'postTypeHelp'         => __( 'Up to 20 characters: lowercase letters, numbers, dashes and underscores. Content is stored under this name, so avoid changing it later.', 'mnpr-client-portal' ),
			'postTypeLocked'       => __( 'This list already has content stored under this name. Changing it would hide that content (it isn\'t deleted).', 'mnpr-client-portal' ),
			'existingPick'         => __( 'Content type', 'mnpr-client-portal' ),
			'builtIn'              => __( 'Built-in parts of the form', 'mnpr-client-portal' ),
			'supTitle'             => __( 'Title', 'mnpr-client-portal' ),
			'supEditor'            => __( 'Description (formatted text)', 'mnpr-client-portal' ),
			'supThumb'             => __( 'Main image', 'mnpr-client-portal' ),
			'onWebsite'            => __( 'On the website', 'mnpr-client-portal' ),
			'public'               => __( 'Each item has its own page', 'mnpr-client-portal' ),
			'archive'              => __( 'Has a listing page', 'mnpr-client-portal' ),
			'slug'                 => __( 'Website address', 'mnpr-client-portal' ),
			'slugHelp'             => __( 'e.g. "events" gives yoursite.com/events/', 'mnpr-client-portal' ),
			'enabled'              => __( 'List switched on', 'mnpr-client-portal' ),
			'enabledHelp'          => __( 'Switching a list off hides it from the portal and the website. Its content is kept.', 'mnpr-client-portal' ),
			'ownOnly'              => __( 'Portal users only see entries they added', 'mnpr-client-portal' ),
			'fieldOnWebsite'       => __( 'On the website', 'mnpr-client-portal' ),
			'showPage'             => __( 'Show on its page', 'mnpr-client-portal' ),
			'showPageOff'          => __( 'Used when "Show the fields on each item\'s page automatically" is switched on for this list (Settings, Advanced).', 'mnpr-client-portal' ),
			'showList'             => __( 'Show in lists', 'mnpr-client-portal' ),
			'showListHelp'         => __( 'Used by list shortcodes and blocks that don\'t name their own fields. Shortcodes and blocks that name this field always show it.', 'mnpr-client-portal' ),
			'useTitle'             => __( 'Use on your site', 'mnpr-client-portal' ),
			'useMore'              => __( 'More ways to display content', 'mnpr-client-portal' ),
			'copy'                 => __( 'Copy', 'mnpr-client-portal' ),
			'copied'               => __( 'Copied', 'mnpr-client-portal' ),
			'useShortcode'         => __( 'Shortcode', 'mnpr-client-portal' ),
			'useShortcodeNote'     => __( 'Shows it on the item\'s own page or inside a query loop. Elsewhere, add post_id="123".', 'mnpr-client-portal' ),
			'useBuilder'           => __( 'Page builder field', 'mnpr-client-portal' ),
			'useBuilderNote'       => __( 'In Breakdance, Elementor, Bricks and others, choose the custom field (post meta) option and enter this name.', 'mnpr-client-portal' ),
			'usePhp'               => __( 'PHP', 'mnpr-client-portal' ),
			'usePhpNote'           => __( 'Prints it formatted. For the raw value, use mnprcp_get_field().', 'mnpr-client-portal' ),
			'useFieldBlock'        => __( 'In the block editor, you can also use the "Client Portal field" block.', 'mnpr-client-portal' ),
			'useSubField'          => __( 'Shown as part of the field it belongs to.', 'mnpr-client-portal' ),
			'useSiteShortcodeNote' => __( 'Works on any page, post or template.', 'mnpr-client-portal' ),
			'useSiteOption'        => __( 'Saved as this site option. Use it where your page builder can read site options; otherwise use the shortcode.', 'mnpr-client-portal' ),
			'noteMany'             => __( 'This field holds several values, so a page builder can\'t show it directly. Use the shortcode or block instead.', 'mnpr-client-portal' ),
			'noteMedia'            => __( 'Holds the media library ID. Choose your page builder\'s image or file option for custom fields.', 'mnpr-client-portal' ),
			'noteDate'             => __( 'Saved as year-month-day (e.g. 2026-12-19) or 24-hour time. Set the display format in your page builder, or use the shortcode for the site\'s format.', 'mnpr-client-portal' ),
			'noteToggle'           => __( 'Saved as 1 when on and empty when off.', 'mnpr-client-portal' ),
			'useList'              => __( 'List', 'mnpr-client-portal' ),
			'useListNote'          => __( 'Lists the newest items, with the fields ticked "Show in lists".', 'mnpr-client-portal' ),
			'useUpcoming'          => __( 'Upcoming only', 'mnpr-client-portal' ),
			'useUpcomingNote'      => __( 'Sorted by the first date field. Use show="past" for past items.', 'mnpr-client-portal' ),
			'useCards'             => __( 'Cards', 'mnpr-client-portal' ),
			/* translators: %s: example field names, separated by commas. */
			'useListOptions'       => __( 'Other options: fields="%s", image="0", empty="Nothing coming up".', 'mnpr-client-portal' ),
			'useListBlock'         => __( 'In the block editor, you can also use the "Client Portal list" block.', 'mnpr-client-portal' ),
			'useArchive'           => __( 'Listing page:', 'mnpr-client-portal' ),
			'autoDisplay'          => __( 'Show the fields on each item\'s page automatically', 'mnpr-client-portal' ),
			'autoDisplayHelp'      => __( 'Adds the fields below the description on single pages. Switch off if you lay out the page yourself with blocks, shortcodes or a page builder.', 'mnpr-client-portal' ),
			'schema'               => __( 'Search engine data', 'mnpr-client-portal' ),
			'schemaNone'           => __( 'None', 'mnpr-client-portal' ),
			'schemaEvent'          => __( 'Event', 'mnpr-client-portal' ),
			'schemaHelp'           => __( 'Event data helps search engines show dates, venues and tickets in their results. Choose which fields hold each detail.', 'mnpr-client-portal' ),
			'mapStartDate'         => __( 'Start date (required)', 'mnpr-client-portal' ),
			'mapStartTime'         => __( 'Start time', 'mnpr-client-portal' ),
			'mapEndDate'           => __( 'End date', 'mnpr-client-portal' ),
			'mapEndTime'           => __( 'End time', 'mnpr-client-portal' ),
			'mapLocation'          => __( 'Venue name', 'mnpr-client-portal' ),
			'mapAddress'           => __( 'Venue address', 'mnpr-client-portal' ),
			'mapUrl'               => __( 'Ticket or booking link', 'mnpr-client-portal' ),
			'mapPrice'             => __( 'Price', 'mnpr-client-portal' ),
			'mapSoldOut'           => __( 'Sold out', 'mnpr-client-portal' ),
			'deleteSection'        => __( 'Remove list', 'mnpr-client-portal' ),
			'confirmDelete'        => __( 'Remove this list? Its content isn\'t deleted and comes back if you add the list again with the same content type.', 'mnpr-client-portal' ),
			'yesRemove'            => __( 'Yes, remove it', 'mnpr-client-portal' ),
			'cancel'               => __( 'Cancel', 'mnpr-client-portal' ),
			'fields'               => __( 'Fields', 'mnpr-client-portal' ),
			'subFields'            => __( 'Sub-fields', 'mnpr-client-portal' ),
			'addField'             => __( 'Add field', 'mnpr-client-portal' ),
			'noFields'             => __( 'No fields yet.', 'mnpr-client-portal' ),
			'newField'             => __( 'New field', 'mnpr-client-portal' ),
			'label'                => __( 'Label', 'mnpr-client-portal' ),
			'fieldName'            => __( 'Field name', 'mnpr-client-portal' ),
			'fieldNameHelp'        => __( 'Used to store the value and to show it on the website. Lowercase letters, numbers and underscores.', 'mnpr-client-portal' ),
			'fieldNameSaved'       => __( 'Values are already stored under this name. If you change it, existing values won\'t show (they\'re kept).', 'mnpr-client-portal' ),
			'type'                 => __( 'Type', 'mnpr-client-portal' ),
			'required'             => __( 'Required', 'mnpr-client-portal' ),
			'width'                => __( 'Width', 'mnpr-client-portal' ),
			'help'                 => __( 'Help text', 'mnpr-client-portal' ),
			'default'              => __( 'Default value', 'mnpr-client-portal' ),
			'defaultOn'            => __( 'On by default', 'mnpr-client-portal' ),
			'choices'              => __( 'Choices', 'mnpr-client-portal' ),
			'choicesHelp'          => __( 'One per line. To store a different value from the label, write value : Label.', 'mnpr-client-portal' ),
			'remove'               => __( 'Remove', 'mnpr-client-portal' ),
			'duplicate'            => __( 'Duplicate', 'mnpr-client-portal' ),
			'edit'                 => __( 'Edit', 'mnpr-client-portal' ),
			'close'                => __( 'Close', 'mnpr-client-portal' ),
			'dragToReorder'        => __( 'Drag to reorder', 'mnpr-client-portal' ),
			'unsaved'              => __( 'Unsaved changes', 'mnpr-client-portal' ),
			'save'                 => __( 'Save setup', 'mnpr-client-portal' ),
			'nestLimit'            => __( 'Groups and repeaters can only go two levels deep.', 'mnpr-client-portal' ),
			'groups'               => array(
				'basic'     => __( 'Basic', 'mnpr-client-portal' ),
				'choice'    => __( 'Choice', 'mnpr-client-portal' ),
				'datetime'  => __( 'Date and time', 'mnpr-client-portal' ),
				'media'     => __( 'Media', 'mnpr-client-portal' ),
				'structure' => __( 'Structure', 'mnpr-client-portal' ),
			),
			'settingLabels'        => array(
				'maxlength'      => __( 'Maximum characters (0 = no limit)', 'mnpr-client-portal' ),
				'placeholder'    => __( 'Placeholder text', 'mnpr-client-portal' ),
				'rows'           => __( 'Height (lines)', 'mnpr-client-portal' ),
				'min'            => __( 'Minimum', 'mnpr-client-portal' ),
				'max'            => __( 'Maximum', 'mnpr-client-portal' ),
				'step'           => __( 'Step (e.g. 0.01 for pounds and pence)', 'mnpr-client-portal' ),
				'multiple'       => __( 'Allow several choices', 'mnpr-client-portal' ),
				'on_label'       => __( 'Text when on', 'mnpr-client-portal' ),
				'off_label'      => __( 'Text when off', 'mnpr-client-portal' ),
				'mime_types'     => __( 'Allowed file types (e.g. pdf, docx). Leave blank for any.', 'mnpr-client-portal' ),
				'button_label'   => __( 'Add-row button text', 'mnpr-client-portal' ),
				'galleryMin'     => __( 'Minimum images (0 = none)', 'mnpr-client-portal' ),
				'galleryMax'     => __( 'Maximum images (0 = no limit)', 'mnpr-client-portal' ),
				'rowsMin'        => __( 'Minimum rows (0 = none)', 'mnpr-client-portal' ),
				'rowsMax'        => __( 'Maximum rows (0 = no limit)', 'mnpr-client-portal' ),
				'mobile_version' => __( 'Let the client add a mobile version', 'mnpr-client-portal' ),
				'crop_position'  => __( 'Let the client choose the focus point', 'mnpr-client-portal' ),
			),
			'settingHelp'          => array(
				'mobile_version' => __( 'Adds an optional second upload for phones, such as an upright photo for a wide banner. Phones show it instead of the main image; if it\'s left empty, everyone sees the main image.', 'mnpr-client-portal' ),
				'crop_position'  => __( 'The client taps the most important part of the photo, such as a face. Wherever your design crops the image to fit a shape, that part stays in view. It makes no difference where the whole image is shown.', 'mnpr-client-portal' ),
			),
		);
	}

	/**
	 * Key for the unsaved setup kept after a failed save.
	 *
	 * @return string
	 */
	private static function draft_key() {
		return 'mnprcp_setup_draft_' . get_current_user_id();
	}

	/**
	 * Render the screen.
	 */
	public static function render() {
		if ( ! current_user_can( MNPRCP_Admin::CAP ) ) {
			return;
		}
		// Filling in a page's or Business details' content: its own screen.
		if ( MNPRCP_Admin_Content::target() ) {
			MNPRCP_Admin_Content::render();
			return;
		}
		$config   = MNPRCP_Config::get();
		$is_empty = ! $config['sections'] && ! $config['pages'] && ! $config['site_details']['fields'] && false === get_transient( self::draft_key() );
		$draft    = false !== get_transient( self::draft_key() );
		?>
		<div class="wrap mnprcp-wrap mnprcp-ui">
			<div class="mn-head mnprcp-sticky-head">
				<div>
					<h1 class="mn-head-title"><?php esc_html_e( 'Content', 'mnpr-client-portal' ); ?></h1>
					<p class="mn-head-desc"><?php esc_html_e( 'Choose what your client can edit, and copy the shortcodes to show it on the site.', 'mnpr-client-portal' ); ?></p>
				</div>
				<div class="mn-head-actions">
					<a class="mn-btn mn-btn-ghost" href="<?php echo esc_url( MNPRCP_Portal::url() ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open portal', 'mnpr-client-portal' ); ?> <span class="dashicons dashicons-external" aria-hidden="true"></span></a>
					<span class="mn-dirty" data-mnprcp-dirty hidden><?php esc_html_e( 'Unsaved changes', 'mnpr-client-portal' ); ?></span>
					<button type="submit" form="mnprcp-setup-form" class="mn-btn mn-btn-primary" disabled data-mnprcp-save><?php esc_html_e( 'Save changes', 'mnpr-client-portal' ); ?></button>
				</div>
			</div>
			<hr class="wp-header-end">
			<?php MNPRCP_Admin::show_flash(); ?>
			<?php if ( $draft ) : ?>
				<div class="notice notice-warning"><p><?php esc_html_e( 'Your last changes weren\'t saved yet. They\'re shown below so you can fix them and save again.', 'mnpr-client-portal' ); ?></p></div>
			<?php endif; ?>

			<?php if ( ! $is_empty && ! $draft ) : ?>
				<?php MNPRCP_Admin_Pro::notice(); ?>
			<?php endif; ?>

			<?php if ( $is_empty ) : ?>
				<div class="mnprcp-welcome">
					<h2><?php esc_html_e( 'Welcome! How would you like to start?', 'mnpr-client-portal' ); ?></h2>
					<p><?php esc_html_e( 'Choose a starter to get a working portal straight away. You can change everything afterwards.', 'mnpr-client-portal' ); ?></p>
					<?php self::preset_cards( false ); ?>
				</div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="mnprcp-setup-form">
				<input type="hidden" name="action" value="mnprcp_save_setup">
				<?php wp_nonce_field( 'mnprcp_save_setup' ); ?>
				<textarea name="mnprcp_setup" id="mnprcp-setup-json" hidden></textarea>
				<input type="hidden" name="mnprcp_select" id="mnprcp-setup-select" value="">
				<div id="mnprcp-builder" class="mnprcp-builder">
					<p class="mnprcp-loading"><?php esc_html_e( 'Loading…', 'mnpr-client-portal' ); ?></p>
					<noscript><p><?php esc_html_e( 'The setup builder needs JavaScript. You can still import a setup file under Client Portal → Tools.', 'mnpr-client-portal' ); ?></p></noscript>
				</div>
			</form>

			<?php if ( ! $is_empty ) : ?>
				<details class="mnprcp-presets-later" id="mnprcp-presets">
					<summary><?php esc_html_e( 'Start again from a preset', 'mnpr-client-portal' ); ?></summary>
					<p><?php esc_html_e( 'This replaces your current pages, lists and fields. Content that has already been added is kept.', 'mnpr-client-portal' ); ?></p>
					<?php self::preset_cards( true ); ?>
					<?php
					/**
					 * Print something under the presets on the Content screen (Pro adds a link to its Presets screen).
					 *
					 * @since 1.4.0
					 */
					do_action( 'mnprcp_presets_after' );
					?>
				</details>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Starter choices.
	 *
	 * @param bool $replacing Whether this replaces an existing setup.
	 */
	private static function preset_cards( $replacing ) {
		$groups = MNPRCP_Presets::grouped();
		foreach ( $groups as $group_label => $presets ) :
			$last = array_key_last( $groups ) === $group_label;
			?>
			<?php if ( count( $groups ) > 1 ) : ?>
			<h3 class="mnprcp-preset-group"><?php echo esc_html( $group_label ); ?></h3>
		<?php endif; ?>
		<div class="mnprcp-preset-grid">
			<?php foreach ( $presets as $id => $preset ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mnprcp-preset">
					<input type="hidden" name="action" value="mnprcp_apply_preset">
					<input type="hidden" name="preset" value="<?php echo esc_attr( $id ); ?>">
					<?php wp_nonce_field( 'mnprcp_apply_preset' ); ?>
					<h3><?php echo esc_html( $preset['label'] ); ?></h3>
					<p><?php echo esc_html( $preset['description'] ); ?></p>
					<?php if ( $replacing ) : ?>
						<label class="mnprcp-confirm"><input type="checkbox" name="confirm" value="1" required> <?php esc_html_e( 'Yes, replace my current setup', 'mnpr-client-portal' ); ?></label>
					<?php endif; ?>
					<button type="submit" class="button <?php echo $replacing ? '' : 'button-primary'; ?>"><?php esc_html_e( 'Use this preset', 'mnpr-client-portal' ); ?></button>
				</form>
			<?php endforeach; ?>
			<?php if ( ! $replacing && $last ) : ?>
				<div class="mnprcp-preset mnprcp-preset-blank">
					<h3><?php esc_html_e( 'Start from scratch', 'mnpr-client-portal' ); ?></h3>
					<p><?php esc_html_e( 'Build your own pages, lists and fields with the builder below.', 'mnpr-client-portal' ); ?></p>
					<a href="#mnprcp-builder" class="button" data-mnprcp-blank><?php esc_html_e( 'Start building', 'mnpr-client-portal' ); ?></a>
				</div>
			<?php endif; ?>
		</div>
			<?php
		endforeach;
	}

	/**
	 * Save the setup from the builder.
	 */
	public static function handle_save() {
		if ( ! current_user_can( MNPRCP_Admin::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'mnpr-client-portal' ), 403 );
		}
		check_admin_referer( 'mnprcp_save_setup' );

		// The builder sends the setup as JSON. decode_input() decodes it and
		// sanitises every key and value before anything else touches it.
		$config = isset( $_POST['mnprcp_setup'] ) ? MNPRCP_Validator::decode_input( wp_unslash( $_POST['mnprcp_setup'] ) ) : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitised by MNPRCP_Validator::decode_input().

		if ( ! is_array( $config ) ) {
			MNPRCP_Admin::flash( 'error', __( 'Nothing was saved: the setup couldn\'t be read. Please try again.', 'mnpr-client-portal' ) );
		} else {
			$result = MNPRCP_Config::save( $config );
			if ( $result['saved'] ) {
				delete_transient( self::draft_key() );
				delete_transient( self::draft_key() . '_focus' );
				MNPRCP_Admin::flash( 'success', __( 'Changes saved.', 'mnpr-client-portal' ) );
			} else {
				// Keep the sanitised setup so the builder can reopen it for fixing.
				set_transient( self::draft_key(), wp_json_encode( $config ), DAY_IN_SECONDS );
				// Open the builder on the first section with a problem.
				$focus = '';
				foreach ( $result['errors'] as $error ) {
					if ( preg_match( '/^(?:Section|Page) "([^"]+)"/', $error, $m ) ) {
						$focus = $m[1];
						break;
					}
					if ( 0 === strpos( $error, __( 'Business details', 'mnpr-client-portal' ) ) ) {
						$focus = '__site';
						break;
					}
				}
				set_transient( self::draft_key() . '_focus', $focus, DAY_IN_SECONDS );
				MNPRCP_Admin::flash( 'error', __( 'Nothing was saved yet. Please fix the following:', 'mnpr-client-portal' ), $result['errors'] );
			}
		}
		// Reopen the same page, list or Business details, on the same tab.
		$back = array( 'page' => self::PAGE );
		$pick = isset( $_POST['mnprcp_select'] ) ? sanitize_text_field( wp_unslash( $_POST['mnprcp_select'] ) ) : '';
		if ( preg_match( '/^(site|page:[a-z0-9_]+|list:[a-z0-9_]+)\|(fields|content|web|settings)$/', $pick, $m ) ) {
			$back['select'] = $m[1];
			$back['tab']    = 'content' === $m[2] ? 'content' : $m[2];
		}
		wp_safe_redirect( add_query_arg( $back, admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Apply a starter.
	 */
	public static function handle_preset() {
		if ( ! current_user_can( MNPRCP_Admin::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'mnpr-client-portal' ), 403 );
		}
		check_admin_referer( 'mnprcp_apply_preset' );

		$id     = isset( $_POST['preset'] ) ? sanitize_key( wp_unslash( $_POST['preset'] ) ) : '';
		$preset = MNPRCP_Presets::get( $id );
		$config = MNPRCP_Config::get();
		$has    = $config['sections'] || $config['pages'] || $config['site_details']['fields'];

		if ( ! $preset ) {
			MNPRCP_Admin::flash( 'error', __( 'That starter couldn\'t be found.', 'mnpr-client-portal' ) );
		} elseif ( $has && empty( $_POST['confirm'] ) ) {
			MNPRCP_Admin::flash( 'error', __( 'Tick the box to confirm you want to replace your current setup.', 'mnpr-client-portal' ) );
		} else {
			$result = MNPRCP_Config::save( $preset['config'] );
			if ( $result['saved'] ) {
				delete_transient( self::draft_key() );
				MNPRCP_Presets::applied( $id, $preset );
				/* translators: %s: starter name. */
				MNPRCP_Admin::flash( 'success', sprintf( __( '%s applied. Change anything you like below, then save.', 'mnpr-client-portal' ), $preset['label'] ) );
			} else {
				MNPRCP_Admin::flash( 'error', __( 'The starter couldn\'t be applied:', 'mnpr-client-portal' ), $result['errors'] );
			}
		}
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE ) );
		exit;
	}
}
