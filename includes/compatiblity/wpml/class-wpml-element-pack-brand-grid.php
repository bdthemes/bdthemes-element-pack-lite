<?php

namespace ElementPack\Includes;

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

class WPML_ElementPack_Brand_Grid extends WPML_Module_With_Items {

	public function get_items_field() {
		return 'brand_items';
	}

	public function get_fields() {
		return array( 'brand_name', 'link' => ['url'], 'website_link_text' );
	}

	protected function get_title( $field ) {
		switch ( $field ) {
			case 'brand_name':
				return esc_html__( 'Brand Name', 'bdthemes-element-pack-lite' );

			case 'link':
				return esc_html__( 'Brand Link', 'bdthemes-element-pack-lite' );

			case 'website_link_text':
				return esc_html__( 'Website Link Text', 'bdthemes-element-pack-lite' );

			default:
				return '';
		}
	}

	protected function get_editor_type( $field ) {
		switch ( $field ) {
			case 'brand_name':
				return 'LINE';
				
			case 'link':
				return 'LINK';

			case 'website_link_text':
				return 'LINE';

			default:
				return '';
		}
	}
} 