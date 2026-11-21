<?php
/**
 * Rich text cleaning for content saved through the portal.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keeps portal content to what the editor toolbar can create.
 *
 * The portal is for updating content, not design, so formatted text saved
 * through it may only hold paragraphs, line breaks, bold, italic, lists and
 * links. Anything a developer has already used on the item being edited (a
 * heading added in wp-admin, or a class on a paragraph, for example) is kept,
 * so saving in the portal never undoes their work. Only the tags and attributes
 * already there are kept, so nothing new can be added.
 *
 * Outside a portal save (wp-admin, the REST API, other code) nothing changes:
 * the usual wp_kses_post() rules apply.
 *
 * @since 1.3.0
 */
class MNPRCP_Rich_Text {

	/**
	 * Tags the editor toolbar can create, with their allowed attributes.
	 *
	 * @var array
	 */
	const BASIC = array(
		'p'      => array(),
		'br'     => array(),
		'strong' => array(),
		'b'      => array(),
		'em'     => array(),
		'i'      => array(),
		'ul'     => array(),
		'ol'     => array(),
		'li'     => array(),
		'a'      => array(
			'href'   => true,
			'target' => true,
			'rel'    => true,
		),
	);

	/**
	 * Whether a portal save is in progress.
	 *
	 * @var bool
	 */
	private static $active = false;

	/**
	 * Tags already used on the item being saved, with the attribute names each one uses.
	 *
	 * @var array<string, string[]>
	 */
	private static $kept = array();

	/**
	 * Start a portal save.
	 *
	 * @param mixed $existing The item's current values (strings or nested arrays), used to work out which extra tags to keep.
	 */
	public static function start( $existing = array() ) {
		self::$active = true;
		self::$kept   = array();
		self::collect( $existing );
	}

	/**
	 * End a portal save.
	 */
	public static function stop() {
		self::$active = false;
		self::$kept   = array();
	}

	/**
	 * Clean formatted text.
	 *
	 * @param string $html HTML.
	 * @return string
	 */
	public static function clean( $html ) {
		$html = (string) $html;
		if ( ! self::$active ) {
			return wp_kses_post( $html );
		}
		return wp_kses( $html, self::allowed_html() );
	}

	/**
	 * Tags allowed during a portal save.
	 *
	 * @return array
	 */
	public static function allowed_html() {
		$allowed = self::BASIC;
		$post    = wp_kses_allowed_html( 'post' );
		foreach ( self::$kept as $tag => $attrs ) {
			if ( ! isset( $post[ $tag ] ) ) {
				continue; // Never more than WordPress itself allows.
			}
			if ( ! isset( $allowed[ $tag ] ) ) {
				$allowed[ $tag ] = array();
			}
			foreach ( $attrs as $attr ) {
				if ( isset( $post[ $tag ][ $attr ] ) || ( 0 === strpos( $attr, 'data-' ) && isset( $post[ $tag ]['data-*'] ) ) ) {
					$allowed[ $tag ][ $attr ] = true;
				}
			}
		}

		/**
		 * Filters the tags allowed in formatted text saved through the portal.
		 *
		 * @since 1.3.0
		 *
		 * @param array $allowed Allowed tags and attributes, in wp_kses() format.
		 * @param array $kept    Tags (and their attribute names) kept because the item already used them.
		 */
		return (array) apply_filters( 'mnprcp_rich_text_allowed_html', $allowed, self::$kept );
	}

	/**
	 * Note the tags used in a value.
	 *
	 * @param mixed $value String or nested array.
	 */
	private static function collect( $value ) {
		if ( is_array( $value ) ) {
			foreach ( $value as $item ) {
				self::collect( $item );
			}
			return;
		}
		if ( ! is_string( $value ) || false === strpos( $value, '<' ) ) {
			return;
		}
		if ( ! preg_match_all( '/<([a-z][a-z0-9]*)\b([^>]*)>/i', $value, $matches, PREG_SET_ORDER ) ) {
			return;
		}
		foreach ( $matches as $match ) {
			$tag = strtolower( $match[1] );
			if ( ! isset( self::$kept[ $tag ] ) ) {
				self::$kept[ $tag ] = array();
			}
			// Attribute names only: drop quoted values first so text inside them isn't mistaken for a name.
			$attr_text = preg_replace( '/"[^"]*"|\'[^\']*\'/', '', $match[2] );
			if ( preg_match_all( '/([a-z_:][-a-z0-9_:.]*)\s*=/i', $attr_text, $attrs ) ) {
				foreach ( $attrs[1] as $attr ) {
					$attr = strtolower( $attr );
					if ( ! in_array( $attr, self::$kept[ $tag ], true ) ) {
						self::$kept[ $tag ][] = $attr;
					}
				}
			}
		}
	}
}
