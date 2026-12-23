<?php
namespace ElementPack\Includes;


if (!defined('ABSPATH')) exit; // Exit if accessed directly
/**
 * Class WPML_Jet_Elements_Custom_Gallery
 */
class WPML_ElementPack_Custom_Gallery extends WPML_Module_With_Items {

	/**
	 * @return string
	 */
	public function get_items_field() {
		return 'gallery';
	}

	/**
	 * @return array
	 */
	public function get_fields() {
		return array( 'image_title', 'image_text', 'image_link_video' => array( 'url' ), 'image_link_youtube' => array( 'url' ), 'image_link_google_map' => array( 'url' ), 'image_link_website' => array( 'url' ) );
	}

	/**
	 * @param string $field
	 * @return string
	 */
	protected function get_title( $field ) {
		switch( $field ) {
			case 'image_title':
				return esc_html__( 'Title', 'bdthemes-element-pack-lite' );

			case 'image_text':
				return esc_html__( 'Content', 'bdthemes-element-pack-lite' );

			case 'image_link_video':
				return esc_html__( 'Video Source', 'bdthemes-element-pack-lite' );

			case 'image_link_youtube':
				return esc_html__( 'YouTube Source', 'bdthemes-element-pack-lite' );

			case 'image_link_google_map':
				return esc_html__( 'Google Map Embed URL', 'bdthemes-element-pack-lite' );

			case 'image_link_website':
				return esc_html__( 'Custom Link', 'bdthemes-element-pack-lite' );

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
			case 'image_title':
				return 'LINE';

			case 'image_text':
				return 'AREA';

			case 'image_link_video':
				return 'LINK';

			case 'image_link_youtube':
				return 'LINK';

			case 'image_link_google_map':
				return 'LINK';

			case 'image_link_website':
				return 'LINK';

			default:
				return '';
		}
	}

}
