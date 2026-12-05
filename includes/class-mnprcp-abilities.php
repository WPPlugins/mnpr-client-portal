<?php
/**
 * AI agent support through the WordPress Abilities API (WordPress 6.9 and later).
 *
 * Registers abilities so AI agents (for example through the MCP Adapter) can
 * set up the portal and add content: see the setup, apply a preset, add,
 * change and remove sections and fields, fill in pages, Business details and entries,
 * and switch Coming soon mode. Every change goes through the same validator
 * and value checks as the admin screens and the portal. Only administrators
 * can use these abilities. Content is never deleted: removing a section or a
 * field keeps what's stored, and entries go to the bin.
 *
 * @package MNPR_Client_Portal
 * @since   1.2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Abilities API integration.
 */
class MNPRCP_Abilities {

	const CATEGORY = 'mnpr-client-portal';
	const PREFIX   = 'mnpr-client-portal/';
	const CAP      = 'manage_options';

	/**
	 * Hook in. Does nothing on WordPress versions without the Abilities API.
	 */
	public static function init() {
		add_action( 'wp_abilities_api_categories_init', array( __CLASS__, 'register_category' ) );
		add_action( 'wp_abilities_api_init', array( __CLASS__, 'register_abilities' ) );
	}

	/**
	 * Register the ability category.
	 */
	public static function register_category() {
		if ( ! function_exists( 'wp_register_ability_category' ) ) {
			return;
		}
		wp_register_ability_category(
			self::CATEGORY,
			array(
				'label'       => __( 'Client Portal', 'mnpr-client-portal' ),
				'description' => __( 'Set up MNPR Client Portal and manage the content clients edit in the portal.', 'mnpr-client-portal' ),
			)
		);
	}

	/**
	 * Register every ability.
	 */
	public static function register_abilities() {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return;
		}

		$abilities = self::definitions();

		/**
		 * Filters the abilities MNPR Client Portal registers. Add-ons can add
		 * their own definitions in the same shape.
		 *
		 * @since 1.2.0
		 *
		 * @param array $abilities Ability definitions keyed by short name.
		 */
		$abilities = (array) apply_filters( 'mnprcp_abilities', $abilities );

		foreach ( $abilities as $name => $def ) {
			$readonly    = ! empty( $def['readonly'] );
			$destructive = ! empty( $def['destructive'] );
			$args        = array(
				'label'               => $def['label'],
				'description'         => $def['description'],
				'category'            => self::CATEGORY,
				'execute_callback'    => self::wrap( $def['execute'] ),
				'permission_callback' => array( __CLASS__, 'can_use' ),
				'meta'                => array(
					'annotations'  => array(
						'readonly'    => $readonly,
						'destructive' => $destructive,
						'idempotent'  => $readonly || ! empty( $def['idempotent'] ),
					),
					'show_in_rest' => true,
					'public'       => true,
					'mcp'          => array(
						'public' => true,
						'type'   => 'tool',
					),
				),
			);
			if ( isset( $def['input'] ) ) {
				$args['input_schema'] = $def['input'];
			}
			if ( isset( $def['output'] ) ) {
				$args['output_schema'] = $def['output'];
			}
			wp_register_ability( false !== strpos( $name, '/' ) ? $name : self::PREFIX . $name, $args );
		}
	}

	/**
	 * Wrap an execute callback so errors without an HTTP status are reported
	 * as 400 (a problem with the request), not 500.
	 *
	 * @param callable $callback Execute callback.
	 * @return Closure
	 */
	private static function wrap( $callback ) {
		return static function ( $input = null ) use ( $callback ) {
			$result = null === $input ? call_user_func( $callback ) : call_user_func( $callback, $input );
			if ( is_wp_error( $result ) ) {
				$data = $result->get_error_data();
				if ( ! is_array( $data ) || ! isset( $data['status'] ) ) {
					$result->add_data( array_merge( is_array( $data ) ? $data : array(), array( 'status' => 400 ) ) );
				}
			}
			return $result;
		};
	}

	/**
	 * Only administrators may use the abilities.
	 *
	 * @return bool
	 */
	public static function can_use() {
		return current_user_can( self::CAP );
	}

	/**
	 * The ability definitions.
	 *
	 * @return array
	 */
	private static function definitions() {
		$confirm = array(
			'type'        => 'boolean',
			'description' => 'Must be true. Confirms the person asked for this change.',
		);
		$section = array(
			'type'        => 'string',
			'description' => 'Section key, as listed by get-setup.',
		);
		$object  = array(
			'type'                 => 'object',
			'additionalProperties' => true,
		);
		$draft   = array(
			'type'        => 'boolean',
			'description' => 'Save the changes as a draft instead of publishing them. Visitors keep seeing what\'s live until the draft is published with publish-draft (or in the portal). A later draft replaces an earlier one. Use this when the person wants to check changes before they go live.',
		);

		return array(
			'get-setup'           => array(
				'label'       => __( 'Get the portal setup', 'mnpr-client-portal' ),
				'description' => 'Returns the whole MNPR Client Portal setup: every page and section with its fields and settings, the Business details fields, the portal appearance and address, and how many entries each section has. Start here before changing anything.',
				'readonly'    => true,
				'execute'     => array( __CLASS__, 'get_setup' ),
			),
			'list-field-types'    => array(
				'label'       => __( 'List field types', 'mnpr-client-portal' ),
				'description' => 'Lists the field types a field can use, with each type\'s extra settings and the value format to send when saving entries, pages or Business details. Also lists the section icons.',
				'readonly'    => true,
				'execute'     => array( __CLASS__, 'list_field_types' ),
			),
			'list-presets'        => array(
				'label'       => __( 'List presets', 'mnpr-client-portal' ),
				'description' => 'Lists the ready-made setups (presets) that can be applied with apply-preset, including any added by add-ons.',
				'readonly'    => true,
				'execute'     => array( __CLASS__, 'list_presets' ),
			),
			'apply-preset'        => array(
				'label'       => __( 'Apply a preset', 'mnpr-client-portal' ),
				'description' => 'Replaces the current setup with a preset from list-presets. Existing content, page content and Business details values are kept; fields the preset doesn\'t have stop showing and come back if added again. Needs confirm: true when the site already has a setup.',
				'input'       => array(
					'type'                 => 'object',
					'properties'           => array(
						'preset'  => array(
							'type'        => 'string',
							'description' => 'Preset ID from list-presets.',
						),
						'confirm' => $confirm,
					),
					'required'             => array( 'preset' ),
					'additionalProperties' => false,
				),
				'idempotent'  => true,
				'execute'     => array( __CLASS__, 'apply_preset' ),
			),
			'export-setup'        => array(
				'label'       => __( 'Export the setup', 'mnpr-client-portal' ),
				'description' => 'Returns the setup in the same format as Client Portal > Tools > Export, for copying to another site with import-setup. Content isn\'t included.',
				'readonly'    => true,
				'execute'     => array( __CLASS__, 'export_setup' ),
			),
			'import-setup'        => array(
				'label'       => __( 'Import a setup', 'mnpr-client-portal' ),
				'description' => 'Replaces the current setup with one from export-setup (or a bare setup with sections, pages and site_details). Set dry_run: true to only check it. Saving needs confirm: true. Existing content is kept.',
				'input'       => array(
					'type'                 => 'object',
					'properties'           => array(
						'setup'   => array(
							'type'                 => 'object',
							'description'          => 'An export from export-setup, or an object with sections, pages and site_details.',
							'additionalProperties' => true,
						),
						'dry_run' => array(
							'type'        => 'boolean',
							'description' => 'Only check the setup; nothing is saved.',
						),
						'confirm' => $confirm,
					),
					'required'             => array( 'setup' ),
					'additionalProperties' => false,
				),
				'idempotent'  => true,
				'execute'     => array( __CLASS__, 'import_setup' ),
			),
			'save-section'        => array(
				'label'       => __( 'Add or change a section', 'mnpr-client-portal' ),
				'description' => 'Adds a section, or changes one when the key already exists. When changing, only the settings you send are changed; sending fields replaces the whole field list (use save-field to change one field). Settings: key (lowercase letters, numbers, underscores), label (plural), singular, icon, source ("new" content type or "existing"), post_type, supports {title, editor, thumbnail}, public, has_archive, slug, enabled, own_only, auto_display, schema ("event" or ""), schema_map, fields. Optional position (0 = first) moves the section.',
				'input'       => array(
					'type'                 => 'object',
					'properties'           => array(
						'section'  => array_merge(
							$object,
							array( 'description' => 'Section settings. key is required.' )
						),
						'position' => array(
							'type'        => 'integer',
							'description' => 'Where to put the section in the menu, starting at 0. Leave out to keep it where it is (new sections go last).',
							'minimum'     => 0,
						),
					),
					'required'             => array( 'section' ),
					'additionalProperties' => false,
				),
				'idempotent'  => true,
				'execute'     => array( __CLASS__, 'save_section' ),
			),
			'remove-section'      => array(
				'label'       => __( 'Remove a section', 'mnpr-client-portal' ),
				'description' => 'Removes a section from the portal. Its entries and their values stay in the database and come back if a section with the same content type is added again. Needs confirm: true.',
				'input'       => array(
					'type'                 => 'object',
					'properties'           => array(
						'section' => $section,
						'confirm' => $confirm,
					),
					'required'             => array( 'section', 'confirm' ),
					'additionalProperties' => false,
				),
				'destructive' => true,
				'idempotent'  => true,
				'execute'     => array( __CLASS__, 'remove_section' ),
			),
			'save-field'          => array(
				'label'       => __( 'Add or change a field', 'mnpr-client-portal' ),
				'description' => 'Adds a field to a section or page (or to Business details with section "site_details"), or replaces the field with the same name. Field settings: name, label, type (see list-field-types), required, instructions, default, width (25, 33, 50, 66, 75 or 100), show_page, show_list, empty_text (shown on the website when the field is empty), format (wording around the value on the website, with %value% where it goes, such as "Doors %value%"; for short text, number, email, web address, phone, choice, switch, date and time fields), sub_fields for groups and repeaters, and the type\'s own settings such as choices. To rename a field, send old_name. Optional position (0 = first).',
				'input'       => array(
					'type'                 => 'object',
					'properties'           => array(
						'section'  => array(
							'type'        => 'string',
							'description' => 'Section or page key, or "site_details" for Business details.',
						),
						'field'    => array_merge(
							$object,
							array( 'description' => 'Field settings. label and type are needed; name is made from the label if left out.' )
						),
						'old_name' => array(
							'type'        => 'string',
							'description' => 'Current name of the field, when renaming it. Values stored under the old name aren\'t moved.',
						),
						'position' => array(
							'type'    => 'integer',
							'minimum' => 0,
						),
					),
					'required'             => array( 'section', 'field' ),
					'additionalProperties' => false,
				),
				'idempotent'  => true,
				'execute'     => array( __CLASS__, 'save_field' ),
			),
			'remove-field'        => array(
				'label'       => __( 'Remove a field', 'mnpr-client-portal' ),
				'description' => 'Removes a field from a section, a page or Business details ("site_details"). Stored values are kept and come back if the field is added again. Needs confirm: true.',
				'input'       => array(
					'type'                 => 'object',
					'properties'           => array(
						'section' => array(
							'type'        => 'string',
							'description' => 'Section or page key, or "site_details" for Business details.',
						),
						'name'    => array(
							'type'        => 'string',
							'description' => 'Field name.',
						),
						'confirm' => $confirm,
					),
					'required'             => array( 'section', 'name', 'confirm' ),
					'additionalProperties' => false,
				),
				'destructive' => true,
				'idempotent'  => true,
				'execute'     => array( __CLASS__, 'remove_field' ),
			),
			'save-page'           => array(
				'label'       => __( 'Add or change a page', 'mnpr-client-portal' ),
				'description' => 'Adds a page (content that appears once, like an About page), or changes one when the key already exists. Only the settings you send are changed; sending fields replaces the whole field list (use save-field with the page key to change one field). Settings: key (lowercase letters, numbers, underscores; unique across pages and sections), label, icon, enabled, fields. Optional position (0 = first).',
				'input'       => array(
					'type'                 => 'object',
					'properties'           => array(
						'page'     => array_merge(
							$object,
							array( 'description' => 'Page settings. key is required.' )
						),
						'position' => array(
							'type'    => 'integer',
							'minimum' => 0,
						),
					),
					'required'             => array( 'page' ),
					'additionalProperties' => false,
				),
				'idempotent'  => true,
				'execute'     => array( __CLASS__, 'save_page' ),
			),
			'remove-page'         => array(
				'label'       => __( 'Remove a page', 'mnpr-client-portal' ),
				'description' => 'Removes a page from the portal. Its saved content is kept and comes back if a page with the same key is added again. Needs confirm: true.',
				'input'       => array(
					'type'                 => 'object',
					'properties'           => array(
						'page'    => array(
							'type'        => 'string',
							'description' => 'Page key, as listed by get-setup.',
						),
						'confirm' => $confirm,
					),
					'required'             => array( 'page', 'confirm' ),
					'additionalProperties' => false,
				),
				'destructive' => true,
				'idempotent'  => true,
				'execute'     => array( __CLASS__, 'remove_page' ),
			),
			'get-page-content'    => array(
				'label'       => __( 'Get a page\'s content', 'mnpr-client-portal' ),
				'description' => 'Returns a page\'s fields and their current (live) values, and its draft (unpublished changes) if it has one.',
				'input'       => array(
					'type'                 => 'object',
					'properties'           => array(
						'page' => array(
							'type'        => 'string',
							'description' => 'Page key, as listed by get-setup.',
						),
					),
					'required'             => array( 'page' ),
					'additionalProperties' => false,
				),
				'readonly'    => true,
				'execute'     => array( __CLASS__, 'get_page_content' ),
			),
			'update-page-content' => array(
				'label'       => __( 'Update a page\'s content', 'mnpr-client-portal' ),
				'description' => 'Changes a page\'s values. Send only the fields to change, keyed by field name; others are left alone. Values use the formats from list-field-types. Nothing is saved if any value is invalid. Changes go live straight away unless as_draft is true. With as_draft, changes are added to the page\'s draft if it has one.',
				'input'       => array(
					'type'                 => 'object',
					'properties'           => array(
						'page'     => array(
							'type'        => 'string',
							'description' => 'Page key, as listed by get-setup.',
						),
						'values'   => array_merge(
							$object,
							array( 'description' => 'Values keyed by field name.' )
						),
						'as_draft' => $draft,
					),
					'required'             => array( 'page', 'values' ),
					'additionalProperties' => false,
				),
				'idempotent'  => true,
				'execute'     => array( __CLASS__, 'update_page_content' ),
			),
			'get-site-details'    => array(
				'label'       => __( 'Get Business details', 'mnpr-client-portal' ),
				'description' => 'Returns the Business details (formerly Site details) fields and their current (live) values (business name, phone, address, opening hours, logo and so on), and the draft (unpublished changes) if there is one.',
				'readonly'    => true,
				'execute'     => array( __CLASS__, 'get_site_details' ),
			),
			'update-site-details' => array(
				'label'       => __( 'Update Business details', 'mnpr-client-portal' ),
				'description' => 'Changes Business details (formerly Site details) values. Send only the fields to change, keyed by field name; others are left alone. Values use the formats from list-field-types. Nothing is saved if any value is invalid. Changes go live straight away unless as_draft is true. With as_draft, changes are added to the draft if there is one.',
				'input'       => array(
					'type'                 => 'object',
					'properties'           => array(
						'values'   => array_merge(
							$object,
							array( 'description' => 'Values keyed by field name.' )
						),
						'as_draft' => $draft,
					),
					'required'             => array( 'values' ),
					'additionalProperties' => false,
				),
				'idempotent'  => true,
				'execute'     => array( __CLASS__, 'update_site_details' ),
			),
			'list-entries'        => array(
				'label'       => __( 'List entries in a section', 'mnpr-client-portal' ),
				'description' => 'Lists a section\'s entries (newest first), with their IDs, titles, status and field values. Supports search and paging.',
				'input'       => array(
					'type'                 => 'object',
					'properties'           => array(
						'section'  => $section,
						'search'   => array( 'type' => 'string' ),
						'status'   => array(
							'type' => 'string',
							'enum' => array( 'any', 'publish', 'draft' ),
						),
						'page'     => array(
							'type'    => 'integer',
							'minimum' => 1,
						),
						'per_page' => array(
							'type'    => 'integer',
							'minimum' => 1,
							'maximum' => 100,
						),
					),
					'required'             => array( 'section' ),
					'additionalProperties' => false,
				),
				'readonly'    => true,
				'execute'     => array( __CLASS__, 'list_entries' ),
			),
			'get-entry'           => array(
				'label'       => __( 'Get an entry', 'mnpr-client-portal' ),
				'description' => 'Returns one entry: title, content, status, main image, address on the website and every field value (what\'s live), plus its draft (unpublished changes) if it has one.',
				'input'       => array(
					'type'                 => 'object',
					'properties'           => array(
						'id' => array(
							'type'    => 'integer',
							'minimum' => 1,
						),
					),
					'required'             => array( 'id' ),
					'additionalProperties' => false,
				),
				'readonly'    => true,
				'execute'     => array( __CLASS__, 'get_entry' ),
			),
			'save-entry'          => array(
				'label'       => __( 'Add or change an entry', 'mnpr-client-portal' ),
				'description' => 'Adds an entry to a section, or changes one when id is given. When changing, only what you send is changed. title is needed for new entries in sections with titles. content is used when the section has a description; thumbnail (media ID) when it has a main image. status is "publish" (default for new) or "draft" (hidden from the website). values are keyed by field name, in the formats from list-field-types. Nothing is saved if any value is invalid. as_draft (only for an existing entry that\'s live) saves the changes as unpublished changes instead, so the live entry stays as it is; status is ignored then.',
				'input'       => array(
					'type'                 => 'object',
					'properties'           => array(
						'section'   => $section,
						'id'        => array(
							'type'        => 'integer',
							'minimum'     => 1,
							'description' => 'Entry ID, to change an existing entry.',
						),
						'title'     => array( 'type' => 'string' ),
						'content'   => array( 'type' => 'string' ),
						'thumbnail' => array(
							'type'        => 'integer',
							'minimum'     => 0,
							'description' => 'Media ID of the main image, or 0 to remove it.',
						),
						'status'    => array(
							'type' => 'string',
							'enum' => array( 'publish', 'draft' ),
						),
						'values'    => array_merge(
							$object,
							array( 'description' => 'Field values keyed by field name.' )
						),
						'as_draft'  => $draft,
					),
					'required'             => array( 'section' ),
					'additionalProperties' => false,
				),
				'execute'     => array( __CLASS__, 'save_entry' ),
			),
			'trash-entry'         => array(
				'label'       => __( 'Move an entry to the bin', 'mnpr-client-portal' ),
				'description' => 'Moves an entry to the bin, as the portal\'s Delete button does. It can be restored from the bin in wp-admin. Needs confirm: true.',
				'input'       => array(
					'type'                 => 'object',
					'properties'           => array(
						'id'      => array(
							'type'    => 'integer',
							'minimum' => 1,
						),
						'confirm' => $confirm,
					),
					'required'             => array( 'id', 'confirm' ),
					'additionalProperties' => false,
				),
				'destructive' => true,
				'idempotent'  => true,
				'execute'     => array( __CLASS__, 'trash_entry' ),
			),
			'publish-draft'       => array(
				'label'       => __( 'Publish a draft', 'mnpr-client-portal' ),
				'description' => 'Publishes the unpublished changes (draft) of a page, the Business details or an entry, so they go live. What was live is kept in the version history. Give type "page" with page, type "site_details", or type "entry" with id.',
				'input'       => array(
					'type'                 => 'object',
					'properties'           => array(
						'type' => array(
							'type' => 'string',
							'enum' => array( 'page', 'site_details', 'entry' ),
						),
						'page' => array(
							'type'        => 'string',
							'description' => 'Page key, for type "page".',
						),
						'id'   => array(
							'type'        => 'integer',
							'minimum'     => 1,
							'description' => 'Entry ID, for type "entry".',
						),
					),
					'required'             => array( 'type' ),
					'additionalProperties' => false,
				),
				'execute'     => array( __CLASS__, 'publish_draft' ),
			),
			'discard-draft'       => array(
				'label'       => __( 'Discard a draft', 'mnpr-client-portal' ),
				'description' => 'Throws away the unpublished changes (draft) of a page, the Business details or an entry. What\'s live stays as it is. The draft can\'t be got back. Give type "page" with page, type "site_details", or type "entry" with id. Needs confirm: true.',
				'input'       => array(
					'type'                 => 'object',
					'properties'           => array(
						'type'    => array(
							'type' => 'string',
							'enum' => array( 'page', 'site_details', 'entry' ),
						),
						'page'    => array(
							'type'        => 'string',
							'description' => 'Page key, for type "page".',
						),
						'id'      => array(
							'type'        => 'integer',
							'minimum'     => 1,
							'description' => 'Entry ID, for type "entry".',
						),
						'confirm' => $confirm,
					),
					'required'             => array( 'type', 'confirm' ),
					'additionalProperties' => false,
				),
				'destructive' => true,
				'idempotent'  => true,
				'execute'     => array( __CLASS__, 'discard_draft' ),
			),
			'add-media-from-url'  => array(
				'label'       => __( 'Add media from a web address', 'mnpr-client-portal' ),
				'description' => 'Downloads an image or file from a public web address into the Media Library and returns its media ID, for image, gallery and file fields, entry main images and the portal logo.',
				'input'       => array(
					'type'                 => 'object',
					'properties'           => array(
						'url'   => array(
							'type'   => 'string',
							'format' => 'uri',
						),
						'title' => array( 'type' => 'string' ),
						'alt'   => array(
							'type'        => 'string',
							'description' => 'Alternative text for images.',
						),
					),
					'required'             => array( 'url' ),
					'additionalProperties' => false,
				),
				'execute'     => array( __CLASS__, 'add_media_from_url' ),
			),
			'update-appearance'   => array(
				'label'       => __( 'Update the portal appearance', 'mnpr-client-portal' ),
				'description' => 'Changes how the portal looks: portal_name, accent (hex colour such as #0f766e), logo (media ID, 0 for none), login_text (message on the login page) and slug (the portal address, e.g. "portal" for /portal/). Send only what to change.',
				'input'       => array(
					'type'                 => 'object',
					'properties'           => array(
						'portal_name' => array( 'type' => 'string' ),
						'accent'      => array( 'type' => 'string' ),
						'logo'        => array(
							'type'    => 'integer',
							'minimum' => 0,
						),
						'login_text'  => array( 'type' => 'string' ),
						'slug'        => array( 'type' => 'string' ),
					),
					'additionalProperties' => false,
					'default'              => array(),
				),
				'idempotent'  => true,
				'execute'     => array( __CLASS__, 'update_appearance' ),
			),
			'get-coming-soon'     => array(
				'label'       => __( 'Get Coming soon mode', 'mnpr-client-portal' ),
				'description' => 'Returns the Coming soon mode settings: whether it\'s on, the mode, what visitors see, and the private preview link.',
				'readonly'    => true,
				'execute'     => array( __CLASS__, 'get_coming_soon' ),
			),
			'update-coming-soon'  => array(
				'label'       => __( 'Update Coming soon mode', 'mnpr-client-portal' ),
				'description' => 'Turns Coming soon mode on or off and changes its settings. Send only what to change: enabled, mode ("soon" or "maintenance"), page (ID of a published page to show instead of the holding page, 0 for the holding page), name, logo (media ID), message, background (hex colour), image (media ID), portal_link. Logged-in editors and the portal are never blocked.',
				'input'       => array(
					'type'                 => 'object',
					'properties'           => array(
						'enabled'     => array( 'type' => 'boolean' ),
						'mode'        => array(
							'type' => 'string',
							'enum' => array( 'soon', 'maintenance' ),
						),
						'page'        => array(
							'type'    => 'integer',
							'minimum' => 0,
						),
						'name'        => array( 'type' => 'string' ),
						'logo'        => array(
							'type'    => 'integer',
							'minimum' => 0,
						),
						'message'     => array( 'type' => 'string' ),
						'background'  => array( 'type' => 'string' ),
						'image'       => array(
							'type'    => 'integer',
							'minimum' => 0,
						),
						'portal_link' => array( 'type' => 'boolean' ),
					),
					'additionalProperties' => false,
					'default'              => array(),
				),
				'idempotent'  => true,
				'execute'     => array( __CLASS__, 'update_coming_soon' ),
			),
		);
	}

	/*
	 * ---------------------------------------------------------------------
	 * Setup.
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Get the setup.
	 *
	 * @return array
	 */
	public static function get_setup() {
		$config   = MNPRCP_Config::stored();
		$sections = array();
		foreach ( $config['sections'] as $section ) {
			$section['entries'] = self::count_entries( $section );
			$section['portal']  = MNPRCP_Portal::url( $section['key'] );
			$sections[]         = $section;
		}
		$pages = array();
		foreach ( $config['pages'] as $page ) {
			$page['portal']     = MNPRCP_Portal::url( $page['key'] );
			$page['last_saved'] = MNPRCP_Values::page_saved_time( $page );
			$pages[]            = $page;
		}
		$settings = MNPRCP_Settings::all();

		return array(
			'plugin_version' => MNPRCP_VERSION,
			'portal_url'     => MNPRCP_Portal::url(),
			'appearance'     => array(
				'portal_name' => $settings['portal_name'],
				'accent'      => $settings['accent'],
				'logo'        => $settings['logo'],
				'login_text'  => $settings['login_text'],
				'slug'        => $settings['slug'],
			),
			'is_blank'       => self::is_blank( $config ),
			'pages'          => $pages,
			'sections'       => $sections,
			'site_details'   => $config['site_details'],
			'coming_soon_on' => MNPRCP_Coming_Soon::is_on(),
		);
	}

	/**
	 * List field types.
	 *
	 * @return array
	 */
	public static function list_field_types() {
		$formats = array(
			'text'      => 'String.',
			'textarea'  => 'String; line breaks kept.',
			'rich_text' => 'HTML string (basic formatting tags only).',
			'number'    => 'Number, within the field\'s min and max.',
			'email'     => 'Email address.',
			'url'       => 'Full web address including https://.',
			'phone'     => 'Phone number as text.',
			'select'    => 'One choice value, or an array of values when multiple is true.',
			'radio'     => 'One choice value.',
			'checkbox'  => 'Array of choice values.',
			'toggle'    => 'true or false.',
			'date'      => 'Y-m-d, e.g. 2026-12-05.',
			'time'      => 'H:i (24-hour), e.g. 19:30.',
			'datetime'  => 'Y-m-d H:i, e.g. 2026-12-05 19:30.',
			'image'     => 'Media ID of an image (see add-media-from-url).',
			'gallery'   => 'Array of image media IDs.',
			'file'      => 'Media ID of a file.',
			'video'     => 'Video web address (YouTube, Vimeo and so on).',
			'group'     => 'Object keyed by sub-field name.',
			'repeater'  => 'Array of rows, each an object keyed by sub-field name.',
		);
		$types   = array();
		foreach ( MNPRCP_Field_Types::all() as $name => $type ) {
			$types[] = array(
				'type'         => $name,
				'label'        => $type->label(),
				'group'        => $type->group(),
				'settings'     => (object) $type->settings(),
				'value_format' => isset( $formats[ $name ] ) ? $formats[ $name ] : 'See the add-on\'s documentation.',
			);
		}
		return array(
			'field_types' => $types,
			'notes'       => array(
				'Choices (select, radio, checkbox) can be a list of strings, a list of {value, label} objects, or a value => label object.',
				'Groups and repeaters need sub_fields, and can be nested two levels deep.',
				'Field names: start with a letter; lowercase letters, numbers and underscores; 64 characters at most. Reserved at the top level: ' . implode( ', ', MNPRCP_Validator::RESERVED_FIELD_NAMES ) . '.',
				'Widths: 25, 33, 50, 66, 75 or 100 (percent of the form row).',
				'Event search-engine data: set schema to "event" and schema_map to field names for start_date (date or datetime, required), start_time, end_date, end_time, location, address, url, price, sold_out (toggle).',
			),
			'icons'       => MNPRCP_Validator::ICONS,
		);
	}

	/**
	 * List presets.
	 *
	 * @return array
	 */
	public static function list_presets() {
		$out = array();
		foreach ( MNPRCP_Presets::grouped() as $group => $presets ) {
			foreach ( $presets as $id => $preset ) {
				$config = isset( $preset['config'] ) && is_array( $preset['config'] ) ? $preset['config'] : array();
				$out[]  = array(
					'id'          => (string) $id,
					'label'       => $preset['label'],
					'description' => isset( $preset['description'] ) ? $preset['description'] : '',
					'group'       => $group,
					'sections'    => isset( $config['sections'] ) ? wp_list_pluck( $config['sections'], 'label' ) : array(),
				);
			}
		}
		return array( 'presets' => $out );
	}

	/**
	 * Apply a preset.
	 *
	 * @param array $input Input.
	 * @return array|WP_Error
	 */
	public static function apply_preset( $input ) {
		$preset = MNPRCP_Presets::get( (string) $input['preset'] );
		if ( ! $preset ) {
			return new WP_Error( 'mnprcp_unknown_preset', 'There\'s no preset with that ID. Use list-presets to see the IDs.' );
		}
		if ( ! self::is_blank( MNPRCP_Config::stored() ) && empty( $input['confirm'] ) ) {
			return self::needs_confirm( 'This replaces the current setup (content is kept).' );
		}
		$result = self::save_config( $preset['config'] );
		if ( ! is_wp_error( $result ) ) {
			MNPRCP_Presets::applied( (string) $input['preset'], $preset );
		}
		return $result;
	}

	/**
	 * Export the setup.
	 *
	 * @return array
	 */
	public static function export_setup() {
		return MNPRCP_IO::export( MNPRCP_Config::stored() );
	}

	/**
	 * Import a setup.
	 *
	 * @param array $input Input.
	 * @return array|WP_Error
	 */
	public static function import_setup( $input ) {
		$json   = wp_json_encode( $input['setup'] );
		$parsed = MNPRCP_IO::parse( $json );
		if ( ! $parsed['ok'] ) {
			return self::invalid( $parsed['errors'] );
		}
		if ( ! empty( $input['dry_run'] ) ) {
			return array(
				'ok'       => true,
				'saved'    => false,
				'message'  => 'The setup is valid. Nothing was saved.',
				'sections' => wp_list_pluck( $parsed['config']['sections'], 'label', 'key' ),
			);
		}
		if ( empty( $input['confirm'] ) ) {
			return self::needs_confirm( 'Importing replaces the current setup (content is kept).' );
		}
		return self::save_config( $parsed['config'] );
	}

	/**
	 * Add or change a section.
	 *
	 * @param array $input Input.
	 * @return array|WP_Error
	 */
	public static function save_section( $input ) {
		$raw = MNPRCP_Validator::clean_input( (array) $input['section'] );
		$key = isset( $raw['key'] ) ? (string) $raw['key'] : '';
		if ( '' === $key ) {
			return new WP_Error( 'mnprcp_missing_key', 'The section needs a key, e.g. "events" (lowercase letters, numbers and underscores).' );
		}

		$config = MNPRCP_Config::stored();
		$index  = self::section_index( $config, $key );
		if ( null === $index ) {
			$config['sections'][] = $raw;
			$index                = count( $config['sections'] ) - 1;
			$created              = true;
		} else {
			$existing                     = $config['sections'][ $index ];
			$config['sections'][ $index ] = array_merge( $existing, $raw );
			if ( isset( $raw['supports'] ) && is_array( $raw['supports'] ) ) {
				$config['sections'][ $index ]['supports'] = array_merge( $existing['supports'], $raw['supports'] );
			}
			$created = false;
		}

		if ( isset( $input['position'] ) ) {
			$config['sections'] = self::move( $config['sections'], $index, (int) $input['position'] );
		}

		$result = self::save_config( $config );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		$result['created'] = $created;
		$result['section'] = MNPRCP_Config::section_from( MNPRCP_Config::stored(), $key );
		unset( $result['setup'] );
		return $result;
	}

	/**
	 * Remove a section.
	 *
	 * @param array $input Input.
	 * @return array|WP_Error
	 */
	public static function remove_section( $input ) {
		if ( empty( $input['confirm'] ) ) {
			return self::needs_confirm( 'Removing a section takes it out of the portal (its content is kept).' );
		}
		$config = MNPRCP_Config::stored();
		$index  = self::section_index( $config, (string) $input['section'] );
		if ( null === $index ) {
			return self::unknown_section();
		}
		$removed = $config['sections'][ $index ];
		array_splice( $config['sections'], $index, 1 );

		$result = self::save_config( $config );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return array(
			'ok'      => true,
			'removed' => $removed['key'],
			'message' => sprintf( 'Removed "%1$s". Its entries are still stored under the content type "%2$s".', $removed['label'], $removed['post_type'] ),
		);
	}

	/**
	 * Add or change a field.
	 *
	 * @param array $input Input.
	 * @return array|WP_Error
	 */
	public static function save_field( $input ) {
		$field = MNPRCP_Validator::clean_input( (array) $input['field'] );
		if ( empty( $field['name'] ) && ! empty( $field['label'] ) ) {
			$field['name'] = MNPRCP_Validator::make_key( $field['label'] );
		}
		$name   = isset( $field['name'] ) ? (string) $field['name'] : '';
		$find   = ! empty( $input['old_name'] ) ? sanitize_key( (string) $input['old_name'] ) : $name;
		$config = MNPRCP_Config::stored();

		$list = self::field_list( $config, (string) $input['section'] );
		if ( is_wp_error( $list ) ) {
			return $list;
		}
		$fields  = $list;
		$index   = self::field_index( $fields, $find );
		$created = null === $index;
		if ( ! empty( $input['old_name'] ) && $created ) {
			return new WP_Error( 'mnprcp_unknown_field', 'There\'s no field with that old_name in this section.' );
		}
		if ( $created ) {
			$fields[] = $field;
			$index    = count( $fields ) - 1;
		} else {
			$fields[ $index ] = $field;
		}
		if ( isset( $input['position'] ) ) {
			$fields = self::move( $fields, $index, (int) $input['position'] );
		}

		$config = self::put_field_list( $config, (string) $input['section'], $fields );
		$result = self::save_config( $config );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$saved = self::field_list( MNPRCP_Config::stored(), (string) $input['section'] );
		$found = is_wp_error( $saved ) ? null : self::field_index( $saved, $name );
		return array(
			'ok'      => true,
			'created' => $created,
			'field'   => null === $found ? null : $saved[ $found ],
			'message' => $created ? 'Field added.' : 'Field saved.',
		);
	}

	/**
	 * Remove a field.
	 *
	 * @param array $input Input.
	 * @return array|WP_Error
	 */
	public static function remove_field( $input ) {
		if ( empty( $input['confirm'] ) ) {
			return self::needs_confirm( 'Removing a field hides it everywhere (stored values are kept).' );
		}
		$config = MNPRCP_Config::stored();
		$fields = self::field_list( $config, (string) $input['section'] );
		if ( is_wp_error( $fields ) ) {
			return $fields;
		}
		$index = self::field_index( $fields, (string) $input['name'] );
		if ( null === $index ) {
			return new WP_Error( 'mnprcp_unknown_field', 'There\'s no field with that name here.' );
		}
		array_splice( $fields, $index, 1 );
		$config = self::put_field_list( $config, (string) $input['section'], $fields );

		$result = self::save_config( $config );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return array(
			'ok'      => true,
			'removed' => (string) $input['name'],
			'message' => 'Field removed. Its stored values are kept.',
		);
	}

	/*
	 * ---------------------------------------------------------------------
	 * Pages.
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Add or change a page.
	 *
	 * @since 1.4.0
	 *
	 * @param array $input Input.
	 * @return array|WP_Error
	 */
	public static function save_page( $input ) {
		$raw = MNPRCP_Validator::clean_input( (array) $input['page'] );
		$key = isset( $raw['key'] ) ? (string) $raw['key'] : '';
		if ( '' === $key ) {
			return new WP_Error( 'mnprcp_missing_key', 'The page needs a key, e.g. "about" (lowercase letters, numbers and underscores).' );
		}

		$config = MNPRCP_Config::stored();
		$index  = self::page_index( $config, $key );
		if ( null === $index ) {
			$config['pages'][] = $raw;
			$index             = count( $config['pages'] ) - 1;
			$created           = true;
		} else {
			$config['pages'][ $index ] = array_merge( $config['pages'][ $index ], $raw );
			$created                   = false;
		}
		if ( isset( $input['position'] ) ) {
			$config['pages'] = self::move( $config['pages'], $index, (int) $input['position'] );
		}

		$result = self::save_config( $config );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		$saved             = MNPRCP_Config::stored();
		$found             = self::page_index( $saved, $key );
		$result['created'] = $created;
		$result['page']    = null === $found ? null : $saved['pages'][ $found ];
		unset( $result['setup'] );
		return $result;
	}

	/**
	 * Remove a page.
	 *
	 * @since 1.4.0
	 *
	 * @param array $input Input.
	 * @return array|WP_Error
	 */
	public static function remove_page( $input ) {
		if ( empty( $input['confirm'] ) ) {
			return self::needs_confirm( 'Removing a page takes it out of the portal (its content is kept).' );
		}
		$config = MNPRCP_Config::stored();
		$index  = self::page_index( $config, (string) $input['page'] );
		if ( null === $index ) {
			return self::unknown_page();
		}
		$removed = $config['pages'][ $index ];
		array_splice( $config['pages'], $index, 1 );

		$result = self::save_config( $config );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return array(
			'ok'      => true,
			'removed' => $removed['key'],
			'message' => sprintf( 'Removed "%s". Its content is kept and comes back if a page with the same key is added again.', $removed['label'] ),
		);
	}

	/**
	 * Get a page's content.
	 *
	 * @since 1.4.0
	 *
	 * @param array $input Input.
	 * @return array|WP_Error
	 */
	public static function get_page_content( $input ) {
		$config = MNPRCP_Config::stored();
		$index  = self::page_index( $config, (string) $input['page'] );
		if ( null === $index ) {
			return self::unknown_page();
		}
		$page   = $config['pages'][ $index ];
		$values = array();
		foreach ( $page['fields'] as $field ) {
			$values[ $field['name'] ] = MNPRCP_Values::get_page( $page, $field );
		}
		return array(
			'key'        => $page['key'],
			'label'      => $page['label'],
			'enabled'    => $page['enabled'],
			'fields'     => $page['fields'],
			'values'     => (object) $values,
			'last_saved' => MNPRCP_Values::page_saved_time( $page ),
			'draft'      => self::draft_out( 'page', $page['key'], $page['fields'] ),
			'portal'     => MNPRCP_Portal::url( $page['key'] ),
		);
	}

	/**
	 * Update a page's content.
	 *
	 * @since 1.4.0
	 *
	 * @param array $input Input.
	 * @return array|WP_Error
	 */
	public static function update_page_content( $input ) {
		$config = MNPRCP_Config::stored();
		$index  = self::page_index( $config, (string) $input['page'] );
		if ( null === $index ) {
			return self::unknown_page();
		}
		$page   = $config['pages'][ $index ];
		$fields = $page['fields'];
		if ( ! $fields ) {
			return new WP_Error( 'mnprcp_no_fields', 'This page has no fields yet. Add some with save-field and the page key.' );
		}
		$given   = (array) $input['values'];
		$unknown = array_diff( array_keys( $given ), wp_list_pluck( $fields, 'name' ) );
		if ( $unknown ) {
			return new WP_Error( 'mnprcp_unknown_fields', 'Unknown fields on this page: ' . implode( ', ', $unknown ) . '.' );
		}

		$values = array();
		foreach ( $fields as $field ) {
			$values[ $field['name'] ] = MNPRCP_Values::get_page( $page, $field );
		}
		MNPRCP_Values::allow_media_in( $fields, $values );

		if ( ! empty( $input['as_draft'] ) ) {
			return self::save_values_draft( 'page', $page['key'], $fields, $values, $given );
		}

		$values = array_merge( $values, self::input_values( $fields, $given ) );

		$errors = MNPRCP_Values::save_page( $page, $values );
		if ( $errors ) {
			return self::invalid_values( $errors );
		}
		$out = self::get_page_content( $input );
		return self::with_draft_note(
			array(
				'ok'      => true,
				'message' => 'Page saved. The changes are live.',
				'values'  => $out['values'],
			),
			'page',
			$page['key']
		);
	}

	/*
	 * ---------------------------------------------------------------------
	 * Business details (stored as site_details).
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Get Business details.
	 *
	 * @return array
	 */
	public static function get_site_details() {
		$details = MNPRCP_Config::stored()['site_details'];
		$values  = array();
		foreach ( $details['fields'] as $field ) {
			$values[ $field['name'] ] = MNPRCP_Values::get_site( $field );
		}
		return array(
			'label'  => $details['label'],
			'fields' => $details['fields'],
			'values' => (object) $values,
			'draft'  => self::draft_out( 'site', 'site', $details['fields'] ),
			'portal' => MNPRCP_Portal::url( 'site-details' ),
		);
	}

	/**
	 * Update Business details.
	 *
	 * @param array $input Input.
	 * @return array|WP_Error
	 */
	public static function update_site_details( $input ) {
		$fields = MNPRCP_Config::stored()['site_details']['fields'];
		if ( ! $fields ) {
			return new WP_Error( 'mnprcp_no_site_details', 'This setup has no Business details fields. Add some with save-field and section "site_details".' );
		}
		$given   = (array) $input['values'];
		$unknown = array_diff( array_keys( $given ), wp_list_pluck( $fields, 'name' ) );
		if ( $unknown ) {
			return new WP_Error( 'mnprcp_unknown_fields', 'Unknown Business details fields: ' . implode( ', ', $unknown ) . '.' );
		}

		$values = array();
		foreach ( $fields as $field ) {
			$values[ $field['name'] ] = MNPRCP_Values::get_site( $field );
		}
		MNPRCP_Values::allow_media_in( $fields, $values );

		if ( ! empty( $input['as_draft'] ) ) {
			return self::save_values_draft( 'site', 'site', $fields, $values, $given );
		}

		$values = array_merge( $values, self::input_values( $fields, $given ) );

		$errors = MNPRCP_Values::save_site( $values );
		if ( $errors ) {
			return self::invalid_values( $errors );
		}
		$out = self::get_site_details();
		return self::with_draft_note(
			array(
				'ok'      => true,
				'message' => 'Business details saved. The changes are live.',
				'values'  => $out['values'],
			),
			'site',
			'site'
		);
	}

	/*
	 * ---------------------------------------------------------------------
	 * Entries.
	 * ---------------------------------------------------------------------
	 */

	/**
	 * List entries.
	 *
	 * @param array $input Input.
	 * @return array|WP_Error
	 */
	public static function list_entries( $input ) {
		$section = MNPRCP_Config::section_from( MNPRCP_Config::stored(), (string) $input['section'] );
		if ( ! $section ) {
			return self::unknown_section();
		}
		if ( ! post_type_exists( $section['post_type'] ) ) {
			return self::not_ready();
		}
		$status   = isset( $input['status'] ) && 'any' !== $input['status'] ? array( $input['status'] ) : MNPRCP_Portal_Content::STATUSES;
		$per_page = isset( $input['per_page'] ) ? min( 100, max( 1, (int) $input['per_page'] ) ) : 20;
		$query    = new WP_Query(
			array(
				'post_type'           => $section['post_type'],
				'post_status'         => $status,
				'posts_per_page'      => $per_page,
				'paged'               => isset( $input['page'] ) ? max( 1, (int) $input['page'] ) : 1,
				's'                   => isset( $input['search'] ) ? sanitize_text_field( (string) $input['search'] ) : '',
				'ignore_sticky_posts' => true,
			)
		);
		$entries  = array();
		foreach ( $query->posts as $post ) {
			$entries[] = self::entry( $post, $section, false );
		}
		return array(
			'section' => $section['key'],
			'total'   => (int) $query->found_posts,
			'pages'   => (int) $query->max_num_pages,
			'entries' => $entries,
		);
	}

	/**
	 * Get an entry.
	 *
	 * @param array $input Input.
	 * @return array|WP_Error
	 */
	public static function get_entry( $input ) {
		$found = self::find_entry( (int) $input['id'] );
		if ( is_wp_error( $found ) ) {
			return $found;
		}
		return self::entry( $found['post'], $found['section'], true );
	}

	/**
	 * Add or change an entry.
	 *
	 * @param array $input Input.
	 * @return array|WP_Error
	 */
	public static function save_entry( $input ) {
		$section = MNPRCP_Config::section_from( MNPRCP_Config::stored(), (string) $input['section'] );
		if ( ! $section ) {
			return self::unknown_section();
		}
		if ( ! post_type_exists( $section['post_type'] ) ) {
			return self::not_ready();
		}

		$post = null;
		if ( ! empty( $input['id'] ) ) {
			$post = get_post( (int) $input['id'] );
			if ( ! $post || $post->post_type !== $section['post_type'] || 'trash' === $post->post_status ) {
				return new WP_Error( 'mnprcp_unknown_entry', 'There\'s no entry with that ID in this section.' );
			}
		}

		$fields = $section['fields'];
		$given  = isset( $input['values'] ) ? (array) $input['values'] : array();
		$names  = wp_list_pluck( $fields, 'name' );
		$extra  = array_diff( array_keys( $given ), $names );
		if ( $extra ) {
			return new WP_Error( 'mnprcp_unknown_fields', 'This section has no fields named: ' . implode( ', ', $extra ) . '. Use get-setup to see its fields.' );
		}

		// Drafts are for entries that are live on the website.
		$as_draft = ! empty( $input['as_draft'] );
		if ( $as_draft && ( ! $post || 'publish' !== $post->post_status ) ) {
			return new WP_Error( 'mnprcp_draft_not_live', 'as_draft is only for an existing entry that\'s live on the website. This one isn\'t live yet, so save it normally (with status "draft" to keep it hidden).' );
		}

		// Start from what's stored (or the defaults), then apply the changes.
		$values = array();
		foreach ( $fields as $field ) {
			$values[ $field['name'] ] = $post ? MNPRCP_Values::get_post( $post->ID, $field ) : MNPRCP_Values::fallback( $field );
		}
		if ( $post ) {
			MNPRCP_Values::allow_media_in( $fields, $values );
			MNPRCP_Values::allow_media( get_post_thumbnail_id( $post ) );
		}

		// A new draft builds on the entry's existing draft, if it has one.
		$base     = array(
			'title'     => $post ? $post->post_title : '',
			'content'   => $post ? $post->post_content : '',
			'thumbnail' => $post ? (int) get_post_thumbnail_id( $post ) : 0,
		);
		$existing = $as_draft ? MNPRCP_Drafts::get( 'post', $post->ID ) : null;
		if ( $existing ) {
			$values = MNPRCP_History::values_for( $fields, $existing['data'] );
			MNPRCP_Values::allow_media_in( $fields, $values );
			foreach ( array( 'title', 'content', 'thumbnail' ) as $part ) {
				if ( array_key_exists( $part, $existing['data'] ) ) {
					$base[ $part ] = 'thumbnail' === $part ? (int) $existing['data'][ $part ] : (string) $existing['data'][ $part ];
				}
			}
			if ( $base['thumbnail'] ) {
				MNPRCP_Values::allow_media( $base['thumbnail'] );
			}
		}
		$values = array_merge( $values, self::input_values( $fields, $given ) );

		$core = array(
			'title'     => isset( $input['title'] ) ? sanitize_text_field( (string) $input['title'] ) : $base['title'],
			'content'   => isset( $input['content'] ) ? wp_kses_post( (string) $input['content'] ) : $base['content'],
			'thumbnail' => isset( $input['thumbnail'] ) ? absint( $input['thumbnail'] ) : $base['thumbnail'],
			'status'    => isset( $input['status'] ) ? ( 'draft' === $input['status'] ? 'draft' : 'publish' ) : ( $post && ! in_array( $post->post_status, array( 'publish', 'future' ), true ) ? 'draft' : 'publish' ),
		);

		$prepared = MNPRCP_Values::prepare( $fields, $values );
		$errors   = $prepared['errors'];
		if ( $section['supports']['title'] && '' === trim( $core['title'] ) ) {
			$errors['title'] = array( __( 'This field is required.', 'mnpr-client-portal' ) );
		}
		if ( $core['thumbnail'] && ( ! $section['supports']['thumbnail'] || ! wp_attachment_is_image( $core['thumbnail'] ) || ! MNPRCP_Values::may_use_media( $core['thumbnail'] ) ) ) {
			$errors['thumbnail'] = array( $section['supports']['thumbnail'] ? __( 'Upload an image file.', 'mnpr-client-portal' ) : 'This section has no main image.' );
		}

		/** This filter is documented in includes/portal/class-mnprcp-portal-content.php */
		$errors = (array) apply_filters( 'mnprcp_validate_entry', $errors, $prepared['values'], $section, $post ? (int) $post->ID : 0, $core );
		if ( $errors ) {
			return self::invalid_values( $errors );
		}

		if ( $as_draft ) {
			$snapshot = array(
				'title'  => $section['supports']['title'] ? $core['title'] : MNPRCP_Portal_Content::auto_title( $section, $prepared['values'] ),
				'values' => $prepared['values'],
			);
			if ( $section['supports']['editor'] ) {
				$snapshot['content'] = $core['content'];
			}
			if ( $section['supports']['thumbnail'] ) {
				$snapshot['thumbnail'] = (int) $core['thumbnail'];
			}
			MNPRCP_Drafts::save( 'post', $post->ID, $snapshot );
			$entry            = self::entry( $post, $section, true );
			$entry['ok']      = true;
			$entry['created'] = false;
			$entry['message'] = 'Saved as a draft. The live entry hasn\'t changed. Publish it with publish-draft, or the person can preview and publish it from the portal (address in "portal").';
			return $entry;
		}

		$data = array(
			'post_type'   => $section['post_type'],
			'post_title'  => $section['supports']['title'] ? $core['title'] : MNPRCP_Portal_Content::auto_title( $section, $prepared['values'] ),
			'post_status' => $core['status'],
		);
		if ( $section['supports']['editor'] ) {
			$data['post_content'] = $core['content'];
		}
		if ( $post ) {
			$data['ID'] = $post->ID;
			if ( 'future' === $post->post_status && 'publish' === $core['status'] ) {
				$data['post_status'] = 'future';
			}
			MNPRCP_History::baseline_post( $post, $section );
			$result = wp_update_post( wp_slash( $data ), true );
		} else {
			$data['post_author'] = get_current_user_id();
			$result              = wp_insert_post( wp_slash( $data ), true );
		}
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$saved_id = (int) $result;
		MNPRCP_Values::save_post( $saved_id, $section, $prepared['values'] );
		if ( $section['supports']['thumbnail'] ) {
			if ( $core['thumbnail'] ) {
				set_post_thumbnail( $saved_id, $core['thumbnail'] );
			} else {
				delete_post_thumbnail( $saved_id );
			}
		}

		/** This action is documented in includes/portal/class-mnprcp-portal-content.php */
		do_action( 'mnprcp_portal_saved', $saved_id, $section, ! $post );

		$entry            = self::entry( get_post( $saved_id ), $section, true );
		$entry['ok']      = true;
		$entry['created'] = ! $post;
		return $post ? self::with_draft_note( $entry, 'post', $post->ID ) : $entry;
	}

	/**
	 * Move an entry to the bin.
	 *
	 * @param array $input Input.
	 * @return array|WP_Error
	 */
	public static function trash_entry( $input ) {
		if ( empty( $input['confirm'] ) ) {
			return self::needs_confirm( 'This moves the entry to the bin.' );
		}
		$found = self::find_entry( (int) $input['id'] );
		if ( is_wp_error( $found ) ) {
			return $found;
		}
		if ( ! wp_trash_post( $found['post']->ID ) ) {
			return new WP_Error( 'mnprcp_trash_failed', 'WordPress couldn\'t move that entry to the bin.' );
		}

		/** This action is documented in includes/portal/class-mnprcp-portal-content.php */
		do_action( 'mnprcp_portal_deleted', $found['post']->ID, $found['section'] );

		return array(
			'ok'      => true,
			'id'      => $found['post']->ID,
			'message' => 'Moved to the bin. It can be restored from the bin in wp-admin.',
		);
	}

	/*
	 * ---------------------------------------------------------------------
	 * Drafts (since 1.5.0).
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Which item a draft ability means.
	 *
	 * @param array $input Input with type, and page or id.
	 * @return array|WP_Error array( type, key ) in the drafts' terms.
	 */
	private static function draft_item( $input ) {
		$type = isset( $input['type'] ) ? (string) $input['type'] : '';
		if ( 'site_details' === $type ) {
			return array( 'site', 'site' );
		}
		if ( 'page' === $type ) {
			$config = MNPRCP_Config::stored();
			$index  = isset( $input['page'] ) ? self::page_index( $config, (string) $input['page'] ) : null;
			return null === $index ? self::unknown_page() : array( 'page', $config['pages'][ $index ]['key'] );
		}
		if ( 'entry' === $type ) {
			$found = self::find_entry( isset( $input['id'] ) ? (int) $input['id'] : 0 );
			return is_wp_error( $found ) ? $found : array( 'post', (string) $found['post']->ID );
		}
		return new WP_Error( 'mnprcp_unknown_type', 'type must be "page", "site_details" or "entry".' );
	}

	/**
	 * Publish a draft.
	 *
	 * @param array $input Input.
	 * @return array|WP_Error
	 */
	public static function publish_draft( $input ) {
		$item = self::draft_item( $input );
		if ( is_wp_error( $item ) ) {
			return $item;
		}
		if ( ! MNPRCP_Drafts::get( $item[0], $item[1] ) ) {
			return new WP_Error( 'mnprcp_no_draft', 'There\'s no draft to publish for that. Nothing was changed.', array( 'status' => 404 ) );
		}
		$errors = MNPRCP_Drafts::publish( $item[0], $item[1] );
		if ( $errors ) {
			return self::invalid_values( $errors );
		}
		return array(
			'ok'      => true,
			'message' => 'Draft published. The changes are live, and what was live before is kept in the version history.',
		);
	}

	/**
	 * Discard a draft.
	 *
	 * @param array $input Input.
	 * @return array|WP_Error
	 */
	public static function discard_draft( $input ) {
		if ( empty( $input['confirm'] ) ) {
			return self::needs_confirm( 'This throws away the unpublished changes, and they can\'t be got back.' );
		}
		$item = self::draft_item( $input );
		if ( is_wp_error( $item ) ) {
			return $item;
		}
		$had = (bool) MNPRCP_Drafts::get( $item[0], $item[1] );
		MNPRCP_Drafts::discard( $item[0], $item[1] );
		return array(
			'ok'      => true,
			'message' => $had ? 'Draft discarded. What\'s live hasn\'t changed.' : 'There was no draft. Nothing was changed.',
		);
	}

	/**
	 * Save page or Business details changes as a draft, building on any
	 * existing draft.
	 *
	 * @param string $type   "page" or "site".
	 * @param string $key    Page key or "site".
	 * @param array  $fields Field definitions.
	 * @param array  $live   Live values.
	 * @param array  $given  Changes sent.
	 * @return array|WP_Error
	 */
	private static function save_values_draft( $type, $key, array $fields, array $live, array $given ) {
		$values   = $live;
		$existing = MNPRCP_Drafts::get( $type, $key );
		if ( $existing ) {
			$values = MNPRCP_History::values_for( $fields, $existing['data'] );
			MNPRCP_Values::allow_media_in( $fields, $values );
		}
		$values = array_merge( $values, self::input_values( $fields, $given ) );

		MNPRCP_Rich_Text::start( array( $live, $values ) );
		try {
			$prepared = MNPRCP_Values::prepare( $fields, $values );
		} finally {
			MNPRCP_Rich_Text::stop();
		}
		if ( $prepared['errors'] ) {
			return self::invalid_values( $prepared['errors'] );
		}
		MNPRCP_Drafts::save( $type, $key, array( 'values' => $prepared['values'] ) );
		return array(
			'ok'      => true,
			'message' => 'Saved as a draft. What\'s live hasn\'t changed. Publish it with publish-draft, or the person can preview and publish it from the portal (address in "portal").',
			'draft'   => (object) $prepared['values'],
			'portal'  => 'page' === $type ? MNPRCP_Portal::url( $key ) : MNPRCP_Portal::url( 'site-details' ),
		);
	}

	/**
	 * A draft as returned to agents.
	 *
	 * @param string $type   "page", "site" or "post".
	 * @param string $key    Page key, "site" or post ID.
	 * @param array  $fields Field definitions.
	 * @return array|null
	 */
	private static function draft_out( $type, $key, array $fields ) {
		$draft = MNPRCP_Drafts::get( $type, $key );
		if ( ! $draft ) {
			return null;
		}
		$out = array(
			'saved'  => gmdate( 'c', $draft['created'] ),
			'by'     => MNPRCP_History::who( $draft ),
			'values' => (object) MNPRCP_History::values_for( $fields, $draft['data'] ),
		);
		foreach ( array( 'title', 'content', 'thumbnail' ) as $part ) {
			if ( array_key_exists( $part, $draft['data'] ) ) {
				$out[ $part ] = $draft['data'][ $part ];
			}
		}
		return $out;
	}

	/**
	 * Mention a waiting draft after changing what's live directly.
	 *
	 * @param array  $result Result so far.
	 * @param string $type   "page", "site" or "post".
	 * @param string $key    Page key, "site" or post ID.
	 * @return array
	 */
	private static function with_draft_note( array $result, $type, $key ) {
		if ( MNPRCP_Drafts::get( $type, $key ) ) {
			$result['draft_note'] = 'There are also unpublished changes (a draft) waiting. They weren\'t changed. Publishing that draft later would replace what you just saved, so check with the person: publish-draft, discard-draft, or save these changes with as_draft too.';
		}
		return $result;
	}

	/*
	 * ---------------------------------------------------------------------
	 * Media, appearance and Coming soon.
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Add media from a web address.
	 *
	 * @param array $input Input.
	 * @return array|WP_Error
	 */
	public static function add_media_from_url( $input ) {
		$url = esc_url_raw( (string) $input['url'] );
		if ( ! wp_http_validate_url( $url ) ) {
			return new WP_Error( 'mnprcp_bad_url', 'Use a full public web address starting with http:// or https://.' );
		}
		if ( ! current_user_can( 'upload_files' ) ) {
			return new WP_Error( 'mnprcp_no_uploads', 'This account can\'t upload files.' );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$tmp = download_url( $url, 60 );
		if ( is_wp_error( $tmp ) ) {
			return $tmp;
		}
		$path = (string) wp_parse_url( $url, PHP_URL_PATH );
		$name = sanitize_file_name( wp_basename( $path ) );
		if ( '' === $name || false === strpos( $name, '.' ) ) {
			$name = 'download';
		}
		$file  = array(
			'name'     => $name,
			'tmp_name' => $tmp,
		);
		$check = wp_check_filetype_and_ext( $tmp, $name );
		if ( empty( $check['ext'] ) && ! empty( $check['proper_filename'] ) ) {
			$file['name'] = $check['proper_filename'];
		} elseif ( empty( $check['ext'] ) ) {
			// Name the file from its real type when the address has no usable extension.
			$mime = function_exists( 'mime_content_type' ) ? (string) mime_content_type( $tmp ) : '';
			$exts = array_search( $mime, wp_get_mime_types(), true );
			if ( $exts ) {
				$file['name'] = $name . '.' . strtok( $exts, '|' );
			}
		}

		$id = media_handle_sideload( $file, 0, isset( $input['title'] ) ? sanitize_text_field( (string) $input['title'] ) : null );
		if ( is_wp_error( $id ) ) {
			wp_delete_file( $tmp );
			return $id;
		}
		if ( ! empty( $input['alt'] ) && wp_attachment_is_image( $id ) ) {
			update_post_meta( $id, '_wp_attachment_image_alt', sanitize_text_field( (string) $input['alt'] ) );
		}
		return array(
			'ok'       => true,
			'id'       => (int) $id,
			'url'      => wp_get_attachment_url( $id ),
			'is_image' => wp_attachment_is_image( $id ),
		);
	}

	/**
	 * Update the portal appearance.
	 *
	 * @param array $input Input.
	 * @return array|WP_Error
	 */
	public static function update_appearance( $input ) {
		$result = MNPRCP_Settings::update( (array) $input );
		return array(
			'ok'         => true,
			'appearance' => $result['settings'],
			'portal_url' => MNPRCP_Portal::url(),
			'notes'      => $result['errors'],
		);
	}

	/**
	 * Get Coming soon settings.
	 *
	 * @return array
	 */
	public static function get_coming_soon() {
		$s = MNPRCP_Coming_Soon::get();
		unset( $s['key'] );
		$s['preview_url'] = MNPRCP_Coming_Soon::preview_url();
		return $s;
	}

	/**
	 * Update Coming soon settings.
	 *
	 * @param array $input Input.
	 * @return array|WP_Error
	 */
	public static function update_coming_soon( $input ) {
		$current = MNPRCP_Coming_Soon::get();
		$raw     = array_merge( $current, MNPRCP_Validator::clean_input( (array) $input ) );
		$raw     = array_merge( $raw, array( 'show' => ! empty( $raw['page'] ) ? 'page' : 'simple' ) );
		$new     = MNPRCP_Coming_Soon::sanitize( $raw, $current );
		update_option( MNPRCP_Coming_Soon::OPTION, $new );
		MNPRCP_Site_Tools::purge();

		$notes = array();
		if ( ! empty( $input['page'] ) && ! $new['page'] ) {
			$notes[] = 'That page isn\'t a published page, so the holding page is used.';
		}
		$out          = self::get_coming_soon();
		$out['ok']    = true;
		$out['notes'] = $notes;
		return $out;
	}

	/*
	 * ---------------------------------------------------------------------
	 * Helpers.
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Validate and save a whole setup.
	 *
	 * @param array $config Setup.
	 * @return array|WP_Error
	 */
	private static function save_config( array $config ) {
		$saved = MNPRCP_Config::save( $config );
		if ( ! $saved['saved'] ) {
			return self::invalid( $saved['errors'] );
		}
		// Register any new content types now, so later calls in this request can use them.
		MNPRCP_Sections::register();
		return array(
			'ok'      => true,
			'message' => 'Setup saved.',
			'setup'   => array(
				'pages'        => wp_list_pluck( $saved['config']['pages'], 'label', 'key' ),
				'sections'     => wp_list_pluck( $saved['config']['sections'], 'label', 'key' ),
				'site_details' => wp_list_pluck( $saved['config']['site_details']['fields'], 'label', 'name' ),
			),
		);
	}

	/**
	 * Whether a setup has nothing in it yet.
	 *
	 * @param array $config Setup.
	 * @return bool
	 */
	private static function is_blank( array $config ) {
		return empty( $config['sections'] ) && empty( $config['pages'] ) && empty( $config['site_details']['fields'] );
	}

	/**
	 * Position of a section in a setup.
	 *
	 * @param array  $config Setup.
	 * @param string $key    Section key.
	 * @return int|null
	 */
	private static function section_index( array $config, $key ) {
		foreach ( $config['sections'] as $i => $section ) {
			if ( isset( $section['key'] ) && $section['key'] === $key ) {
				return (int) $i;
			}
		}
		return null;
	}

	/**
	 * Position of a field in a list.
	 *
	 * @param array  $fields Fields.
	 * @param string $name   Field name.
	 * @return int|null
	 */
	private static function field_index( array $fields, $name ) {
		foreach ( $fields as $i => $field ) {
			if ( isset( $field['name'] ) && $field['name'] === $name ) {
				return (int) $i;
			}
		}
		return null;
	}

	/**
	 * The field list of a section, a page or Business details.
	 *
	 * @param array  $config Setup.
	 * @param string $owner  Section or page key, or "site_details".
	 * @return array|WP_Error
	 */
	private static function field_list( array $config, $owner ) {
		if ( 'site_details' === $owner ) {
			return $config['site_details']['fields'];
		}
		$index = self::section_index( $config, $owner );
		if ( null !== $index ) {
			return $config['sections'][ $index ]['fields'];
		}
		$index = self::page_index( $config, $owner );
		return null === $index ? self::unknown_section() : $config['pages'][ $index ]['fields'];
	}

	/**
	 * Put a field list back into a setup.
	 *
	 * @param array  $config Setup.
	 * @param string $owner  Section or page key, or "site_details".
	 * @param array  $fields Fields.
	 * @return array
	 */
	private static function put_field_list( array $config, $owner, array $fields ) {
		if ( 'site_details' === $owner ) {
			$config['site_details']['fields'] = array_values( $fields );
		} elseif ( null !== self::section_index( $config, $owner ) ) {
			$config['sections'][ self::section_index( $config, $owner ) ]['fields'] = array_values( $fields );
		} else {
			$config['pages'][ self::page_index( $config, $owner ) ]['fields'] = array_values( $fields );
		}
		return $config;
	}

	/**
	 * Position of a page in a setup.
	 *
	 * @param array  $config Setup.
	 * @param string $key    Page key.
	 * @return int|null
	 */
	private static function page_index( array $config, $key ) {
		foreach ( $config['pages'] as $i => $page ) {
			if ( isset( $page['key'] ) && $page['key'] === $key ) {
				return (int) $i;
			}
		}
		return null;
	}

	/**
	 * Move an item in a list.
	 *
	 * @param array $items Items.
	 * @param int   $from  Current position.
	 * @param int   $to    New position.
	 * @return array
	 */
	private static function move( array $items, $from, $to ) {
		$items = array_values( $items );
		$item  = array_splice( $items, $from, 1 );
		array_splice( $items, max( 0, min( $to, count( $items ) ) ), 0, $item );
		return $items;
	}

	/**
	 * Values sent by an agent, keyed by field name. Toggles accept true/false.
	 *
	 * @param array $fields Fields.
	 * @param array $given  Values sent.
	 * @return array
	 */
	private static function input_values( array $fields, array $given ) {
		$types = wp_list_pluck( $fields, 'type', 'name' );
		foreach ( $given as $name => $value ) {
			if ( isset( $types[ $name ] ) && 'toggle' === $types[ $name ] && is_bool( $value ) ) {
				$given[ $name ] = $value ? '1' : '0';
			}
		}
		return $given;
	}

	/**
	 * Find an entry and the section it belongs to.
	 *
	 * @param int $id Post ID.
	 * @return array|WP_Error
	 */
	private static function find_entry( $id ) {
		$post    = get_post( $id );
		$section = $post ? MNPRCP_Config::section_for_post_type_from( MNPRCP_Config::stored(), $post->post_type ) : null;
		if ( ! $post || ! $section || 'trash' === $post->post_status || ! in_array( $post->post_status, MNPRCP_Portal_Content::STATUSES, true ) ) {
			return new WP_Error( 'mnprcp_unknown_entry', 'There\'s no portal entry with that ID.' );
		}
		return array(
			'post'    => $post,
			'section' => $section,
		);
	}

	/**
	 * An entry as returned to agents.
	 *
	 * @param WP_Post $post    Post.
	 * @param array   $section Section.
	 * @param bool    $full    Include content.
	 * @return array
	 */
	private static function entry( $post, array $section, $full ) {
		$values = array();
		foreach ( $section['fields'] as $field ) {
			$values[ $field['name'] ] = MNPRCP_Values::get_post( $post->ID, $field );
		}
		$entry = array(
			'id'        => (int) $post->ID,
			'section'   => $section['key'],
			'title'     => $post->post_title,
			'status'    => $post->post_status,
			'date'      => $post->post_date,
			'thumbnail' => (int) get_post_thumbnail_id( $post ),
			'link'      => $section['public'] && 'publish' === $post->post_status ? get_permalink( $post ) : '',
			'values'    => (object) $values,
		);
		if ( $full ) {
			$entry['content'] = $post->post_content;
			$entry['portal']  = MNPRCP_Portal::url( $section['key'] . '/' . $post->ID );
			$entry['draft']   = self::draft_out( 'post', $post->ID, $section['fields'] );
		}
		return $entry;
	}

	/**
	 * Number of entries in a section.
	 *
	 * @param array $section Section.
	 * @return int
	 */
	private static function count_entries( array $section ) {
		if ( ! post_type_exists( $section['post_type'] ) ) {
			return 0;
		}
		$counts = wp_count_posts( $section['post_type'] );
		$total  = 0;
		foreach ( MNPRCP_Portal_Content::STATUSES as $status ) {
			$total += isset( $counts->$status ) ? (int) $counts->$status : 0;
		}
		return $total;
	}

	/**
	 * Error: the setup didn't pass the checks.
	 *
	 * @param string[] $errors Messages.
	 * @return WP_Error
	 */
	private static function invalid( array $errors ) {
		return new WP_Error(
			'mnprcp_invalid_setup',
			'Nothing was saved: ' . implode( ' ', $errors ),
			array(
				'status' => 400,
				'errors' => array_values( $errors ),
			)
		);
	}

	/**
	 * Error: some values didn't pass the checks.
	 *
	 * @param array $errors Messages keyed by field name.
	 * @return WP_Error
	 */
	private static function invalid_values( array $errors ) {
		$lines = array();
		foreach ( $errors as $name => $messages ) {
			$lines[] = $name . ': ' . implode( ' ', (array) $messages );
		}
		return new WP_Error(
			'mnprcp_invalid_values',
			'Nothing was saved. ' . implode( ' ', $lines ),
			array(
				'status' => 400,
				'errors' => $errors,
			)
		);
	}

	/**
	 * Error: confirm wasn't given.
	 *
	 * @param string $what What the change does.
	 * @return WP_Error
	 */
	private static function needs_confirm( $what ) {
		return new WP_Error( 'mnprcp_needs_confirm', $what . ' Check with the person, then send confirm: true.', array( 'status' => 400 ) );
	}

	/**
	 * Error: unknown section.
	 *
	 * @return WP_Error
	 */
	private static function unknown_section() {
		return new WP_Error( 'mnprcp_unknown_section', 'There\'s no section or page with that key. Use get-setup to see the keys.', array( 'status' => 404 ) );
	}

	/**
	 * Error: unknown page.
	 *
	 * @return WP_Error
	 */
	private static function unknown_page() {
		return new WP_Error( 'mnprcp_unknown_page', 'There\'s no page with that key. Use get-setup to see the page keys.', array( 'status' => 404 ) );
	}

	/**
	 * Error: the content type isn't registered yet.
	 *
	 * @return WP_Error
	 */
	private static function not_ready() {
		return new WP_Error( 'mnprcp_not_ready', 'This section\'s content type isn\'t available yet. Check the section is set up correctly, then try again.', array( 'status' => 409 ) );
	}
}
