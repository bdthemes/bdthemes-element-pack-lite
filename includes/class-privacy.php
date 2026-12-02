<?php

namespace ElementPack\Includes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Suggested privacy policy text, shown to the site owner in Tools → Privacy → Policy Guide.
 *
 * Two widgets keep a small amount of state in the visitor's browser, and neither does
 * anything until a page actually uses that widget. A site that uses them has something
 * to disclose, and WordPress has a standard place to put it.
 *
 * Keep this list in step with the code. The cookies below are written by the
 * cookie consent and countdown parts of assets/js/ep-scripts.js.
 */
final class Privacy {

	public static function init() {
		add_action( 'admin_init', [ __CLASS__, 'add_suggested_policy_text' ] );
	}

	public static function add_suggested_policy_text() {
		wp_add_privacy_policy_content( BDTEP_TITLE, self::get_suggested_text() );
	}

	/**
	 * @return string HTML for the Policy Guide.
	 */
	private static function get_suggested_text() {
		$content = '<p class="privacy-policy-tutorial">'
			. esc_html__( 'Element Pack stores something in a visitor\'s browser only when a page actually uses the widget that needs it. Keep the entries below that apply to your site and remove the rest.', 'bdthemes-element-pack-lite' )
			. '</p>';

		$content .= '<strong class="privacy-policy-tutorial">' . esc_html__( 'Suggested text:', 'bdthemes-element-pack-lite' ) . '</strong>';

		$content .= '<p>'
			. esc_html__( 'Parts of the pages on this site are built with Element Pack. Some of those parts remember a little information in your browser so that they behave the way you expect on your next visit. None of it is used for advertising, and none of it is shared with anyone else.', 'bdthemes-element-pack-lite' )
			. '</p>';

		$content .= '<ul>'
			. '<li><code>element_pack_cookie_widget_gtag</code> — '
			. esc_html__( 'Remembers that you dismissed the cookie notice, so it is not shown again and analytics consent stays denied. Stored for 7 days.', 'bdthemes-element-pack-lite' )
			. '</li>'
			. '<li><code>bdtCountdownLoopTime</code> — '
			. esc_html__( 'Remembers when a repeating countdown you have already seen is due to finish, so it does not start again on every page view. Stored for as long as that countdown is set to repeat.', 'bdthemes-element-pack-lite' )
			. '</li>'
			. '</ul>';

		return $content;
	}
}
