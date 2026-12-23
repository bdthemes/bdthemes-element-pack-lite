<?php
namespace ElementPack\Includes;

/**
 * Class WPML_ElementPack_Business_Hours
 *
 * The "Business Days & Times" list. The dynamic list has its own class
 * (WPML_ElementPack_Business_Hours_Dynamic): WPML writes a translated item back to
 * the one repeater get_items_field() names, so a class must name exactly one.
 */

if (!defined('ABSPATH')) exit; // Exit if accessed directly


class WPML_ElementPack_Business_Hours extends WPML_Module_With_Items {

	/**
	 * @return string
	 */
	public function get_items_field() {
		return 'business_days_times';
	}

	/**
	 * @return array
	 */
	public function get_fields() {
		return array( 'enter_day', 'enter_time' );
	}

	/**
	 * @param string $field
	 * @return string
	 */
	protected function get_title( $field ) {
		switch( $field ) {
			case 'enter_day':
				return esc_html__( 'Enter Day', 'bdthemes-element-pack-lite' );

			case 'enter_time':
				return esc_html__( 'Enter Time', 'bdthemes-element-pack-lite' );

			default:
				return '';
		}
	}

	/**
	 * @param string $field
	 * @return string
	 */
	protected function get_editor_type( $field ) {
		switch( $field ) {
			case 'enter_day':
			case 'enter_time':
				return 'LINE';

			default:
				return '';
		}
	}

}
