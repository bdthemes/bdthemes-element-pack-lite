<?php

namespace ElementPack\Modules\Search;

use ElementPack\Base\Element_Pack_Module_Base;

if ( ! defined( 'ABSPATH' ) )
	exit; // Exit if accessed directly

class Module extends Element_Pack_Module_Base {

	public function __construct() {
		parent::__construct();
		$this->add_actions();
	}


	public function get_name() {
		return 'search';
	}

	public function get_widgets() {

		$widgets = [ 
			'Search',
		];

		return $widgets;
	}

	/**
	 * @param array $term_ids
	 * @return array
	 */
	private function mapGroupControlQuery( $term_ids = [] ) {
		$terms = get_terms(
			[ 
				'term_taxonomy_id' => $term_ids,
				'hide_empty'       => false,
			]
		);

		$tax_terms_map = [];

		foreach ( $terms as $term ) {
			$taxonomy                   = $term->taxonomy;
			$tax_terms_map[ $taxonomy ][] = $term->term_id;
		}

		return $tax_terms_map;
	}

	/**
	 * Normalize string for title/search comparison (trim, collapse spaces, lowercase).
	 *
	 * @param string $text Raw text.
	 * @return string
	 */
	private function normalize_search_compare_string( $text ) {
		$text = wp_strip_all_tags( (string) $text );
		$text = trim( preg_replace( '/\s+/u', ' ', $text ) );
		if ( function_exists( 'mb_strtolower' ) ) {
			return mb_strtolower( $text, 'UTF-8' );
		}
		return strtolower( $text );
	}

	/**
	 * Normalize for title ranking: ignore trailing sentence punctuation so
	 * "Some title." matches a stored title without the period.
	 *
	 * @param string $text Already lowercased normalized text.
	 * @return string
	 */
	private function normalize_search_for_title_ranking( $text ) {
		return preg_replace( '/[\s\.!?…:]+$/u', '', $text );
	}

	/**
	 * Lower rank = earlier in results (exact/prefix matches first).
	 *
	 * @param \WP_Post $post               Post object.
	 * @param string   $search_normalized Output of normalize_search_compare_string() for the query.
	 * @return int 0–3
	 */
	private function get_ajax_search_title_rank( $post, $needle_norm, $needle_rank ) {
		if ( '' === $needle_norm ) {
			return 3;
		}
		$title         = $this->normalize_search_compare_string( $post->post_title );
		$title_for_cmp = $this->normalize_search_for_title_ranking( $title );

		if ( $title === $needle_norm || $title_for_cmp === $needle_rank ) {
			return 0;
		}
		if ( function_exists( 'mb_strpos' ) ) {
			if ( mb_strpos( $title, $needle_norm, 0, 'UTF-8' ) === 0 ) {
				return 1;
			}
			if ( mb_strpos( $title_for_cmp, $needle_rank, 0, 'UTF-8' ) === 0 ) {
				return 1;
			}
			if ( false !== mb_strpos( $title, $needle_norm, 0, 'UTF-8' ) ) {
				return 2;
			}
			if ( '' !== $needle_rank && false !== mb_strpos( $title_for_cmp, $needle_rank, 0, 'UTF-8' ) ) {
				return 2;
			}
		} else {
			if ( 0 === strpos( $title, $needle_norm ) ) {
				return 1;
			}
			if ( '' !== $needle_rank && 0 === strpos( $title_for_cmp, $needle_rank ) ) {
				return 1;
			}
			if ( false !== strpos( $title, $needle_norm ) ) {
				return 2;
			}
			if ( '' !== $needle_rank && false !== strpos( $title_for_cmp, $needle_rank ) ) {
				return 2;
			}
		}
		return 3;
	}

	/**
	 * Sanitize the widget settings sent with a live search request.
	 *
	 * The Include / Exclude controls are multi-selects, so the browser sends them as
	 * arrays. sanitize_text_field() returns '' for an array, which silently dropped
	 * every filter; these keys are sanitized per item instead and always come back
	 * as a list. Every other setting stays a plain string.
	 *
	 * @param array $raw Unslashed $_POST['settings'].
	 * @return array
	 */
	private function sanitize_ajax_search_settings( $raw ) {
		$list_keys = [ 'include_by', 'exclude_by', 'include_author_ids', 'exclude_author_ids', 'include_term_ids', 'exclude_term_ids', 'exclude_ids' ];
		$settings  = [];

		foreach ( $raw as $key => $value ) {
			if ( in_array( $key, $list_keys, true ) ) {
				// A nested array inside the list becomes '' and is dropped with the other empty items.
				$settings[ $key ] = array_values( array_filter( array_map( 'sanitize_text_field', (array) $value ), 'strlen' ) );
			} else {
				$settings[ $key ] = sanitize_text_field( $value );
			}
		}

		return $settings;
	}

	public function element_pack_ajax_search() {
		global $post;

		if ( ! isset( $_REQUEST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['nonce'] ) ), 'element-pack-site' ) ) {
			die( wp_json_encode( array( 'results' => array() ) ) );
		}

		$result       = array( 'results' => array() );
		$search_input = isset( $_REQUEST['s'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) : '';
		$settings     = isset( $_POST['settings'] ) ? $this->sanitize_ajax_search_settings( wp_unslash( (array) $_POST['settings'] ) ) : [];

		if ( strlen( $search_input ) >= 3 ) {

			// Public types, minus the builder's own storage types: Elementor and Element
			// Pack keep templates, headers, mega menus and floating buttons there, and
			// Elementor hides them from visitors (the post content holds a plain-text copy
			// of each template).
			$allowed_post_types = array_diff_key(
				get_post_types( array( 'public' => true ) ),
				array_flip( [ 'elementor_library', 'bdt-template-builder', 'bdt_template_manager', 'bdt-custom-template', 'ep_megamenu_content', 'e-floating-buttons' ] )
			);
			$requested_type = isset( $settings['post_type'] ) ? $settings['post_type'] : 'post';
			$post_type = isset( $allowed_post_types[ $requested_type ] ) ? $requested_type : 'post';

			$response_limit = isset( $settings['per_page'] ) ? absint( $settings['per_page'] ) : 5;
			if ( $response_limit < 1 ) {
				$response_limit = 5;
			}
			if ( $response_limit > 50 ) {
				$response_limit = 50;
			}

			/*
			 * Fetch many more matches than we return: core search orders by date/relevance and
			 * can omit an exact title match from the first N rows. We rank by title client-side
			 * and slice — full-site search shows more rows so the same post appears "on top" there.
			 */
			$fetch_pool = min( 200, max( 80, $response_limit * 25 ) );

			$query_args = [
				'post_type'      => $post_type,
				's'              => sanitize_text_field( $search_input ),
				'posts_per_page' => $fetch_pool,
				'post_status'    => 'publish',
				// Never match password-protected posts: core only excludes them for logged-out users.
				'has_password'   => false,
				// get_posts() skips the query filters by default, and those are what
				// WPML and Polylang use to limit results to the visitor's language.
				'suppress_filters' => false,
			];

			/**
			 * Set Authors
			 */
			$include_by    = isset( $settings['include_by'] ) ? $settings['include_by'] : [];
			$exclude_by    = isset( $settings['exclude_by'] ) ? $settings['exclude_by'] : [];
			$include_users = [];
			$exclude_users = [];
			if ( ! empty( $settings['include_author_ids'] ) ) {
				if ( in_array( 'authors', $include_by, true ) ) {
					$include_users = wp_parse_id_list( $settings['include_author_ids'] );
				}
			}
			if ( ! empty( $settings['exclude_author_ids'] ) ) {
				if ( in_array( 'authors', $exclude_by, true ) ) {
					$exclude_users = wp_parse_id_list( $settings['exclude_author_ids'] );
					$include_users = array_diff( $include_users, $exclude_users );
				}
			}
			if ( ! empty( $include_users ) ) {
				$query_args['author__in'] = $include_users;
			}

			if ( ! empty( $exclude_users ) ) {
				$query_args['author__not_in'] = $exclude_users;
			}

			/**
			 * Set Taxonomy
			 */

			$include_terms = [];
			$exclude_terms = [];
			$terms_query   = [];

			if ( ! empty( $settings['include_term_ids'] ) ) {
				if ( in_array( 'terms', $include_by, true ) ) {
					$include_terms = wp_parse_id_list( $settings['include_term_ids'] );
				}
			}
			if ( ! empty( $settings['exclude_term_ids'] ) ) {
				if ( in_array( 'terms', $exclude_by, true ) ) {
					$exclude_terms = wp_parse_id_list( $settings['exclude_term_ids'] );
					$include_terms = array_diff( $include_terms, $exclude_terms );
				}
			}

			if ( ! empty( $include_terms ) ) {
				$tax_terms_map = $this->mapGroupControlQuery( $include_terms );
				foreach ( $tax_terms_map as $tax => $terms ) {
					$terms_query[] = [ 
						'taxonomy' => $tax,
						'field'    => 'term_id',
						'terms'    => $terms,
						'operator' => 'IN',
					];
				}
			}

			if ( ! empty( $exclude_terms ) ) {
				$tax_terms_map = $this->mapGroupControlQuery( $exclude_terms );
				foreach ( $tax_terms_map as $tax => $terms ) {
					$terms_query[] = [ 
						'taxonomy' => $tax,
						'field'    => 'term_id',
						'terms'    => $terms,
						'operator' => 'NOT IN',
					];
				}
			}

			if ( ! empty( $terms_query ) ) {
				$query_args['tax_query']             = $terms_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- User-configurable Elementor query control.
				$query_args['tax_query']['relation'] = 'AND';
			}

			$query_posts = get_posts( $query_args );
			if ( ! empty( $query_posts ) ) {
				$needle_norm = $this->normalize_search_compare_string( $search_input );
				$needle_rank = $this->normalize_search_for_title_ranking( $needle_norm );

				usort(
					$query_posts,
					function ( $a, $b ) use ( $needle_norm, $needle_rank ) {
						$ra = $this->get_ajax_search_title_rank( $a, $needle_norm, $needle_rank );
						$rb = $this->get_ajax_search_title_rank( $b, $needle_norm, $needle_rank );
						return $ra <=> $rb;
					}
				);

				$query_posts = array_slice( $query_posts, 0, $response_limit );

				foreach ( $query_posts as $post ) {
					if ( post_password_required( $post ) ) {
						continue;
					}
					$content = ! empty( $post->post_excerpt ) ? wp_strip_all_tags( strip_shortcodes( $post->post_excerpt ) ) : wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
					if ( strlen( $content ) > 180 ) {
						$content = substr( $content, 0, 179 ) . '...';
					}
					$result['results'][] = array(
						'title' => get_the_title(),
						'text'  => $content,
						'url'   => get_permalink( $post->ID ),
					);
				}
			}
		}

		die( wp_json_encode( $result ) );
	}


	protected function add_actions() {

		// TODO AJAX SEARCH
		add_action( 'wp_ajax_element_pack_search', [ $this, 'element_pack_ajax_search' ] );
		add_action( 'wp_ajax_nopriv_element_pack_search', [ $this, 'element_pack_ajax_search' ] );
	}
}
