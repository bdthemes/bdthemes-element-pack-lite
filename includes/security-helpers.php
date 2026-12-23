<?php
/**
 * Small, dependency-free helpers that guard widget-controlled input.
 *
 * Kept out of helper.php (which defines the plugin constants on load) so the unit
 * suite can load them directly.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

if ( ! function_exists( 'element_pack_can_render_template' ) ) {
	/**
	 * Whether the current viewer may see the Elementor template/post $id rendered inline.
	 *
	 * Template IDs come from widget settings and shortcode attributes, which any
	 * Elementor user can set to any number. Elementor's renderer only skips
	 * password-protected posts, so without this check a Contributor could render
	 * someone else's private page or draft. Published content is fine for everyone;
	 * anything else needs read access for the person viewing the page.
	 *
	 * @param int|string $id Post ID.
	 * @return bool
	 */
	function element_pack_can_render_template( $id ) {
		$id = absint( $id );

		if ( ! $id || ! get_post( $id ) ) {
			return false;
		}

		if ( 'publish' === get_post_status( $id ) && ! post_password_required( $id ) ) {
			return true;
		}

		return (bool) apply_filters( 'element_pack/template/can_render', current_user_can( 'read_post', $id ), $id );
	}
}

if ( ! function_exists( 'element_pack_render_template' ) ) {
	/**
	 * Render an Elementor template/post by ID, if the viewer may see it.
	 *
	 * Drop-in for `Plugin::$instance->frontend->get_builder_content_for_display()` wherever
	 * the ID comes from a widget setting or a shortcode attribute.
	 *
	 * @param int|string $id       Post ID.
	 * @param bool       $with_css Whether to print the template's CSS inline.
	 * @return string
	 */
	function element_pack_render_template( $id, $with_css = true ) {
		$id = absint( $id );

		/*
		 * On a multilingual site the stored ID points at the template picked in the
		 * language the page was built in, so resolve it to the current language first.
		 * `wpml_object_id` is the filter WPML itself uses for this, and the `true`
		 * argument keeps the original template when it has no translation. The
		 * `has_filter()` guard keeps the extra lookup off sites without a multilingual
		 * plugin, and the resolved ID is what the access check below runs on, so a
		 * translation that is draft, private or password protected is still refused.
		 */
		if ( $id && has_filter( 'wpml_object_id' ) ) {
			$post_type = get_post_type( $id );

			if ( $post_type ) {
				$translated_id = apply_filters( 'wpml_object_id', $id, $post_type, true );
				$translated_id = is_numeric( $translated_id ) ? (int) $translated_id : 0;

				if ( $translated_id > 0 ) {
					$id = $translated_id;
				}
			}
		}

		if ( ! element_pack_can_render_template( $id ) ) {
			return '';
		}

		return \Elementor\Plugin::instance()->frontend->get_builder_content_for_display( $id, $with_css );
	}
}

if ( ! function_exists( 'element_pack_divider_svg' ) ) {
	/**
	 * Read one of the bundled divider SVGs (assets/images/divider/<name>.svg).
	 *
	 * The name comes from a widget's separator-type setting. Elementor does not check a
	 * SELECT value against its options when a document is saved, so the name is caller
	 * controlled: only a bare file name is accepted, the resolved path must stay inside
	 * the divider folder, and the file is read, never included as PHP.
	 *
	 * @param string $name Divider name, e.g. 'wave'.
	 * @return string SVG markup, or '' when the name is not a bundled divider.
	 */
	function element_pack_divider_svg( $name ) {
		if ( ! is_string( $name ) || '' === $name || preg_match( '/[^a-zA-Z0-9_-]/', $name ) ) {
			return '';
		}

		$base = realpath( BDTEP_ASSETS_PATH . 'images/divider' );
		$path = realpath( BDTEP_ASSETS_PATH . 'images/divider/' . $name . '.svg' );

		if ( false === $base || false === $path || 0 !== strpos( $path, $base . DIRECTORY_SEPARATOR ) || ! is_file( $path ) ) {
			return '';
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local bundled asset.
		$svg = file_get_contents( $path );

		return is_string( $svg ) ? $svg : '';
	}
}

if ( ! function_exists( 'element_pack_escape_shortcode_brackets' ) ) {
	/**
	 * Turn the square brackets in visitor-supplied text into HTML entities.
	 *
	 * Elementor output is part of the_content, and core runs do_shortcode() on it
	 * afterwards, including inside quoted attribute values. Text taken from the
	 * request (the search term, a URL parameter) that is printed into that output
	 * must therefore not keep a literal [ or ], or a visitor can run any registered
	 * shortcode, e.g. ?s=[gallery include=123]. The entities display as the same
	 * characters, and esc_attr()/esc_html() leave them as they are.
	 *
	 * The references are hexadecimal on purpose. Every do_shortcode() pass ends by
	 * turning &#91; and &#93; back into brackets, and Elementor's element cache
	 * renders widgets inside such a pass, so decimal ones would run in the next.
	 * For the same reason brackets that arrive already written as references are
	 * converted too: decimal or hexadecimal, zero-padded, in either case, or without
	 * the semicolon (kses adds it).
	 *
	 * @param string $text Text from the request.
	 * @return string
	 */
	function element_pack_escape_shortcode_brackets( $text ) {
		return (string) preg_replace(
			[
				'/\[|&#(?:0*+91(?![0-9])|[xX]0*+5[bB](?![0-9a-fA-F]));?/',
				'/\]|&#(?:0*+93(?![0-9])|[xX]0*+5[dD](?![0-9a-fA-F]));?/',
			],
			[ '&#x5B;', '&#x5D;' ],
			(string) $text
		);
	}
}

if ( ! function_exists( 'element_pack_escape_url_shortcode_brackets' ) ) {
	/**
	 * Percent-encode the square brackets in a URL built from the request URL, such as
	 * a pagination link, before it is printed into Elementor output.
	 *
	 * The same do_shortcode() pass as above runs inside quoted attribute values.
	 * esc_url() keeps a literal [ and ] in the scheme and host part of a URL, and
	 * after it too when the query repeats the site address. Entities would break in
	 * an href (esc_url() turns & into &#038;), so the brackets, literal or already
	 * written as references, become %5B and %5D. Call it before esc_url().
	 *
	 * @param string $url URL.
	 * @return string
	 */
	function element_pack_escape_url_shortcode_brackets( $url ) {
		return str_replace( [ '&#x5B;', '&#x5D;' ], [ '%5B', '%5D' ], element_pack_escape_shortcode_brackets( $url ) );
	}
}

if ( ! function_exists( 'element_pack_escape_shortcode_brackets_in_html' ) ) {
	/**
	 * Turn the square brackets in rendered HTML into entities, except inside
	 * <script> and <style>.
	 *
	 * For widgets that print another plugin's output: comments, reviews, forum
	 * posts, member and donor names, and form values echoed back from the request.
	 * Visitors and customers write that text. The other plugin's own pages print
	 * it without running shortcodes, but Elementor output is part of the_content,
	 * where core's do_shortcode() pass would run any [shortcode] in it. The
	 * entities parse back to the same characters in text and attribute values, so
	 * the page and its DOM do not change. Script and style bodies are raw text,
	 * where an entity would not be decoded, so they are left as they are.
	 *
	 * @param string $html Rendered widget HTML.
	 * @return string
	 */
	function element_pack_escape_shortcode_brackets_in_html( $html ) {
		$html = (string) $html;

		if ( false === strpbrk( $html, '[]' ) && false === strpos( $html, '&#' ) ) {
			return $html;
		}

		$out    = '';
		$offset = 0;
		$length = strlen( $html );

		// Escape the text between <script> and <style> elements, keep their bodies.
		// A plain scan, not one regex over the bodies, so a long inline script
		// cannot hit the PCRE backtrack limit.
		while ( $offset < $length && preg_match( '#<(script|style)\b#i', $html, $open, PREG_OFFSET_CAPTURE, $offset ) ) {
			$start = $open[0][1];
			$end   = $length; // An unclosed element runs to the end, as in a browser.

			if ( preg_match( '#</' . $open[1][0] . '[\s/>]#i', $html, $close, PREG_OFFSET_CAPTURE, $start ) ) {
				$gt  = strpos( $html, '>', $close[0][1] );
				$end = false === $gt ? $length : $gt + 1;
			}

			$out   .= element_pack_escape_shortcode_brackets( substr( $html, $offset, $start - $offset ) ) . substr( $html, $start, $end - $start );
			$offset = $end;
		}

		return $out . element_pack_escape_shortcode_brackets( (string) substr( $html, $offset ) );
	}
}

if ( ! function_exists( 'element_pack_escape_shortcode_brackets_kses_safe' ) ) {
	/**
	 * Turn the square brackets in HTML into something inert that also survives a
	 * later kses pass.
	 *
	 * For markup that is filtered again after this function: a dynamic tag's
	 * output becomes another widget's setting, which that widget usually passes
	 * through wp_kses_post(), and some helpers return HTML their callers filter.
	 * WordPress 7.0 and 7.1 decode character references in attribute values when
	 * kses rebuilds a tag, so an entity there would become a bracket again. In
	 * attribute values the brackets are therefore replaced: percent-encoded in URL
	 * attributes and swapped for their fullwidth forms (U+FF3B, U+FF3D) in the
	 * others. Text gets the hexadecimal references, which kses keeps.
	 *
	 * @param string $html HTML, already filtered by kses.
	 * @return string
	 */
	function element_pack_escape_shortcode_brackets_kses_safe( $html ) {
		$html = (string) $html;

		if ( false === strpbrk( $html, '[]' ) && false === strpos( $html, '&' ) ) {
			return $html;
		}

		if ( class_exists( 'WP_HTML_Tag_Processor' ) && false !== strpos( $html, '<' ) ) {
			$url_attributes = array_merge( wp_kses_uri_attributes(), [ 'srcset' ] );
			$tags           = new WP_HTML_Tag_Processor( $html );

			while ( $tags->next_tag() ) {
				foreach ( (array) $tags->get_attribute_names_with_prefix( '' ) as $name ) {
					// The decoded value, so brackets written as references are found too.
					$value = $tags->get_attribute( $name );

					if ( ! is_string( $value ) || false === strpbrk( $value, '[]' ) ) {
						continue;
					}

					$updated = $tags->set_attribute(
						$name,
						in_array( $name, $url_attributes, true )
							? str_replace( [ '[', ']' ], [ '%5B', '%5D' ], $value )
							: str_replace( [ '[', ']' ], [ "\u{FF3B}", "\u{FF3D}" ], $value )
					);

					// set_attribute() refuses a URL that esc_url() empties; drop it then.
					if ( false === $updated ) {
						$tags->remove_attribute( $name );
					}
				}
			}

			$html = $tags->get_updated_html();
		}

		return element_pack_escape_shortcode_brackets_in_html( $html );
	}
}

if ( ! function_exists( 'element_pack_window_open_handler' ) ) {
	/**
	 * Build a safe window.open() call for an onclick attribute.
	 *
	 * Link URLs come from widget settings that any page editor (Contributor
	 * included) can save. Putting esc_url() output inside a quoted JS string is
	 * not safe: esc_url() turns ' into &#039;, esc_attr() does not double-encode
	 * it, and the browser decodes it back to ' before the handler is compiled,
	 * so ?');alert(1);(' breaks out of the string. Here the URL is JSON-encoded
	 * with every quote and markup character hex-escaped, and only web, mail,
	 * phone and relative URLs are accepted.
	 *
	 * @param string $url    Link URL from a URL control.
	 * @param bool   $is_new Open in a new tab.
	 * @return string The handler, or an empty string when the URL is not allowed.
	 */
	function element_pack_window_open_handler( $url, $is_new = false ) {
		// A URL saved by a user without unfiltered_html has been through kses, which
		// stores & as &amp;. The browser used to decode that inside the attribute; the
		// JSON string below is not decoded again, so decode it here, before the scheme
		// check runs on the real value.
		$url = html_entity_decode( (string) $url, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$url = esc_url_raw( trim( $url ), [ 'http', 'https', 'mailto', 'tel' ] );

		if ( '' === $url ) {
			return '';
		}

		$flags = JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP;

		return 'window.open(' . wp_json_encode( $url, $flags ) . ', ' . wp_json_encode( $is_new ? '_blank' : '_self' ) . ')';
	}
}

if ( ! function_exists( 'element_pack_ajax_query_post_types' ) ) {
	/**
	 * Post types an AJAX "load more" request may query.
	 *
	 * Load-more requests carry the widget's query settings in the request, and the
	 * nonce is printed for every visitor, so the post type is visitor controlled. Only
	 * public types are allowed (never shop_coupon, shop_order, flamingo_inbound and
	 * the like), and not the builder's own storage types.
	 *
	 * @param bool $searchable_only Also drop types excluded from search (used for
	 *                              manual selection, which replaced the old 'any').
	 * @return string[]
	 */
	function element_pack_ajax_query_post_types( $searchable_only = false ) {
		$args = [ 'public' => true ];

		if ( $searchable_only ) {
			$args['exclude_from_search'] = false;
		}

		$excluded = [ 'attachment', 'elementor_library', 'bdt-template-builder', 'bdt_template_manager', 'bdt-custom-template', 'ep_megamenu_content', 'e-floating-buttons' ];

		return array_values( array_diff( array_keys( get_post_types( $args ) ), $excluded ) );
	}
}
