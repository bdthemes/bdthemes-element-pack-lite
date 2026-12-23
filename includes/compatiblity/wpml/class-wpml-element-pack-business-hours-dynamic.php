<?php
namespace ElementPack\Includes;

/**
 * Class WPML_ElementPack_Business_Hours_Dynamic
 *
 * The dynamic "Business Days & Times" list. Only the texts a visitor reads are
 * translated: the start and end times are not, because the widget parses them to
 * tell whether the business is open now.
 */

if (!defined('ABSPATH')) exit; // Exit if accessed directly


class WPML_ElementPack_Business_Hours_Dynamic extends WPML_Module_With_Items {

	/**
	 * @return string
	 */
	public function get_items_field() {
		return 'dynamic_days_times';
	}

	/**
	 * @return array
	 */
	public function get_fields() {
		return array( 'dynamic_enter_day_level', 'dynamic_close_text' );
	}

	/**
	 * @param string $field
	 * @return string
	 */
	protected function get_title( $field ) {
		switch( $field ) {
			case 'dynamic_enter_day_level':
				return esc_html__( 'Day Level', 'bdthemes-element-pack-lite' );

			case 'dynamic_close_text':
				return esc_html__( 'Close Level', 'bdthemes-element-pack-lite' );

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
			case 'dynamic_enter_day_level':
			case 'dynamic_close_text':
				return 'LINE';

			default:
				return '';
		}
	}

}
