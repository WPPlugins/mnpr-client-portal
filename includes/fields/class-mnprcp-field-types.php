<?php
/**
 * Built-in field types and the registry that holds them.
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/types/class-mnprcp-field-text.php';
require_once __DIR__ . '/types/class-mnprcp-field-textarea.php';
require_once __DIR__ . '/types/class-mnprcp-field-rich-text.php';
require_once __DIR__ . '/types/class-mnprcp-field-number.php';
require_once __DIR__ . '/types/class-mnprcp-field-email.php';
require_once __DIR__ . '/types/class-mnprcp-field-url.php';
require_once __DIR__ . '/types/class-mnprcp-field-phone.php';
require_once __DIR__ . '/types/class-mnprcp-field-choice.php';
require_once __DIR__ . '/types/class-mnprcp-field-select.php';
require_once __DIR__ . '/types/class-mnprcp-field-radio.php';
require_once __DIR__ . '/types/class-mnprcp-field-checkbox.php';
require_once __DIR__ . '/types/class-mnprcp-field-toggle.php';
require_once __DIR__ . '/types/class-mnprcp-field-date.php';
require_once __DIR__ . '/types/class-mnprcp-field-time.php';
require_once __DIR__ . '/types/class-mnprcp-field-datetime.php';
require_once __DIR__ . '/types/class-mnprcp-field-file.php';
require_once __DIR__ . '/types/class-mnprcp-field-image.php';
require_once __DIR__ . '/types/class-mnprcp-field-gallery.php';
require_once __DIR__ . '/types/class-mnprcp-field-video.php';
require_once __DIR__ . '/types/class-mnprcp-field-group.php';
require_once __DIR__ . '/types/class-mnprcp-field-repeater.php';

/**
 * Holds every available field type.
 */
class MNPRCP_Field_Types {

	/**
	 * Registered types keyed by name.
	 *
	 * @var MNPRCP_Field_Type[]|null
	 */
	private static $types = null;

	/**
	 * All types.
	 *
	 * @return MNPRCP_Field_Type[]
	 */
	public static function all() {
		if ( null === self::$types ) {
			$builtin = array(
				new MNPRCP_Field_Text(),
				new MNPRCP_Field_Textarea(),
				new MNPRCP_Field_Rich_Text(),
				new MNPRCP_Field_Number(),
				new MNPRCP_Field_Email(),
				new MNPRCP_Field_Url(),
				new MNPRCP_Field_Phone(),
				new MNPRCP_Field_Select(),
				new MNPRCP_Field_Radio(),
				new MNPRCP_Field_Checkbox(),
				new MNPRCP_Field_Toggle(),
				new MNPRCP_Field_Date(),
				new MNPRCP_Field_Time(),
				new MNPRCP_Field_Datetime(),
				new MNPRCP_Field_Image(),
				new MNPRCP_Field_Gallery(),
				new MNPRCP_Field_File(),
				new MNPRCP_Field_Video(),
				new MNPRCP_Field_Group(),
				new MNPRCP_Field_Repeater(),
			);

			/**
			 * Filters the available field types. Add-ons can append their own
			 * MNPRCP_Field_Type instances.
			 *
			 * @param MNPRCP_Field_Type[] $types Field types.
			 */
			$list        = apply_filters( 'mnprcp_field_types', $builtin );
			self::$types = array();
			foreach ( $list as $type ) {
				if ( $type instanceof MNPRCP_Field_Type ) {
					self::$types[ $type->name() ] = $type;
				}
			}
		}
		return self::$types;
	}

	/**
	 * One type, or null.
	 *
	 * @param string $name Type name.
	 * @return MNPRCP_Field_Type|null
	 */
	public static function get( $name ) {
		$all = self::all();
		return isset( $all[ $name ] ) ? $all[ $name ] : null;
	}

	/**
	 * Whether a field's value is stored as an array.
	 *
	 * @param array $field Field definition.
	 * @return bool
	 */
	public static function stores_array( array $field ) {
		$type = self::get( $field['type'] );
		if ( ! $type ) {
			return false;
		}
		if ( 'select' === $field['type'] ) {
			return ! empty( $field['multiple'] );
		}
		return $type->stores_array();
	}
}
