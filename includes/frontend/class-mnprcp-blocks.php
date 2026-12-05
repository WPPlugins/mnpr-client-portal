<?php
/**
 * Blocks for the block editor: a list of entries and a single field.
 *
 * Both are rendered on the server with the same code as the shortcodes, so
 * what you see in the editor is what the website shows.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Blocks.
 */
class MNPRCP_Blocks {

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 20 );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'editor_data' ) );
	}

	/**
	 * Register the blocks.
	 */
	public static function register() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}
		wp_register_script(
			'mnprcp-blocks',
			MNPRCP_URL . 'assets/blocks.js',
			array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ),
			MNPRCP_Plugin::asset_version( 'blocks.js' ),
			true
		);
		wp_set_script_translations( 'mnprcp-blocks', 'mnpr-client-portal', MNPRCP_DIR . 'languages' );
		wp_register_style( 'mnprcp-frontend', MNPRCP_URL . 'assets/frontend.css', array(), MNPRCP_Plugin::asset_version( 'frontend.css' ) );

		register_block_type(
			'mnprcp/list',
			array(
				'api_version'     => 3,
				'title'           => __( 'Client Portal list', 'mnpr-client-portal' ),
				'category'        => 'widgets',
				'icon'            => 'list-view',
				'editor_script'   => 'mnprcp-blocks',
				'style'           => 'mnprcp-frontend',
				'attributes'      => array(
					'section' => array(
						'type'    => 'string',
						'default' => '',
					),
					'show'    => array(
						'type'    => 'string',
						'default' => 'all',
					),
					'limit'   => array(
						'type'    => 'number',
						'default' => 10,
					),
					'fields'  => array(
						'type'    => 'array',
						'items'   => array( 'type' => 'string' ),
						'default' => array(),
					),
					'layout'  => array(
						'type'    => 'string',
						'default' => 'list',
					),
					'image'   => array(
						'type'    => 'boolean',
						'default' => true,
					),
					'empty'   => array(
						'type'    => 'string',
						'default' => '',
					),
				),
				'supports'        => array(
					'align' => array( 'wide', 'full' ),
					'html'  => false,
				),
				'render_callback' => array( __CLASS__, 'render_list' ),
			)
		);

		register_block_type(
			'mnprcp/field',
			array(
				'api_version'     => 3,
				'title'           => __( 'Client Portal field', 'mnpr-client-portal' ),
				'category'        => 'widgets',
				'icon'            => 'editor-textcolor',
				'editor_script'   => 'mnprcp-blocks',
				'style'           => 'mnprcp-frontend',
				'uses_context'    => array( 'postId', 'postType' ),
				'attributes'      => array(
					'source' => array(
						'type'    => 'string',
						'default' => 'post',
					),
					'name'   => array(
						'type'    => 'string',
						'default' => '',
					),
					'page'   => array(
						'type'    => 'string',
						'default' => '',
					),
					'label'  => array(
						'type'    => 'boolean',
						'default' => false,
					),
					'plain'  => array(
						'type'    => 'boolean',
						'default' => false,
					),
					'size'   => array(
						'type'    => 'string',
						'default' => 'large',
					),
					'postId' => array(
						'type'    => 'number',
						'default' => 0,
					),
				),
				'supports'        => array( 'html' => false ),
				'render_callback' => array( __CLASS__, 'render_field' ),
			)
		);
	}

	/**
	 * Render the list block.
	 *
	 * @param array $attrs Block attributes.
	 * @return string
	 */
	public static function render_list( $attrs ) {
		return MNPRCP_Frontend::render_list(
			array(
				'section' => isset( $attrs['section'] ) ? $attrs['section'] : '',
				'show'    => isset( $attrs['show'] ) ? $attrs['show'] : 'all',
				'limit'   => isset( $attrs['limit'] ) ? $attrs['limit'] : 10,
				'fields'  => isset( $attrs['fields'] ) && is_array( $attrs['fields'] ) ? implode( ',', $attrs['fields'] ) : '',
				'layout'  => isset( $attrs['layout'] ) ? $attrs['layout'] : 'list',
				'image'   => ! empty( $attrs['image'] ) ? '1' : '0',
				'empty'   => isset( $attrs['empty'] ) ? $attrs['empty'] : '',
			)
		);
	}

	/**
	 * Render the field block.
	 *
	 * @param array    $attrs   Block attributes.
	 * @param string   $content Inner content (unused).
	 * @param WP_Block $block   Block instance (for the post in context).
	 * @return string
	 */
	public static function render_field( $attrs, $content = '', $block = null ) {
		$atts   = array(
			'name'  => isset( $attrs['name'] ) ? $attrs['name'] : '',
			'label' => ! empty( $attrs['label'] ) ? '1' : '0',
			'size'  => isset( $attrs['size'] ) ? $attrs['size'] : 'large',
			'plain' => ! empty( $attrs['plain'] ) ? '1' : '0',
		);
		$source = isset( $attrs['source'] ) ? $attrs['source'] : 'post';
		if ( 'site' === $source || 'page' === $source ) {
			if ( 'page' === $source ) {
				$atts['page'] = isset( $attrs['page'] ) ? $attrs['page'] : '';
				$html         = MNPRCP_Frontend::shortcode_page( $atts );
			} else {
				$html = MNPRCP_Frontend::shortcode_site( $atts );
			}
			if ( '' === $html && defined( 'REST_REQUEST' ) && REST_REQUEST ) {
				return '<p class="mnprcp-notice">' . esc_html__( 'This field is empty at the moment. It shows here once it has a value.', 'mnpr-client-portal' ) . '</p>';
			}
			return $html;
		}
		$post_id = 0;
		if ( $block instanceof WP_Block && ! empty( $block->context['postId'] ) ) {
			$post_id = (int) $block->context['postId'];
		} elseif ( ! empty( $attrs['postId'] ) ) {
			$post_id = (int) $attrs['postId'];
		}
		if ( $post_id ) {
			$atts['post_id'] = $post_id;
		}
		$html = MNPRCP_Frontend::shortcode_field( $atts );
		if ( '' === $html && defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return '<p class="mnprcp-notice">' . esc_html__( 'This field is empty here. It shows on pages of the chosen section that have a value.', 'mnpr-client-portal' ) . '</p>';
		}
		return $html;
	}

	/**
	 * Sections and fields for the block settings.
	 */
	public static function editor_data() {
		$config   = MNPRCP_Config::get();
		$sections = array();
		foreach ( $config['sections'] as $s ) {
			if ( ! $s['enabled'] ) {
				continue;
			}
			$sections[] = array(
				'key'      => $s['key'],
				'label'    => $s['label'],
				'postType' => $s['post_type'],
				'fields'   => array_map(
					function ( $f ) {
						return array(
							'name'  => $f['name'],
							'label' => $f['label'],
							'type'  => $f['type'],
						);
					},
					$s['fields']
				),
			);
		}
		$site = array_map(
			function ( $f ) {
				return array(
					'name'  => $f['name'],
					'label' => $f['label'],
					'type'  => $f['type'],
				);
			},
			$config['site_details']['fields']
		);
		// Pages (since 1.5.0), so the field block can show a page's content too.
		$pages = array();
		foreach ( $config['pages'] as $page ) {
			if ( empty( $page['enabled'] ) ) {
				continue;
			}
			$pages[] = array(
				'key'    => $page['key'],
				'label'  => $page['label'],
				'fields' => array_map(
					function ( $f ) {
						return array(
							'name'  => $f['name'],
							'label' => $f['label'],
							'type'  => $f['type'],
						);
					},
					$page['fields']
				),
			);
		}
		wp_add_inline_script(
			'mnprcp-blocks',
			'window.mnprcpBlocks = ' . wp_json_encode(
				array(
					'sections' => $sections,
					'site'     => $site,
					'pages'    => $pages,
				)
			) . ';',
			'before'
		);
	}
}
