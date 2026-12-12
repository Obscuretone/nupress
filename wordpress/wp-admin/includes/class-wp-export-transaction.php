<?php
/**
 * Selects content and filter choices for WordPress exports.
 *
 * @package WordPress
 */

class WP_Export_Transaction {
	public static function select_content( $wpdb, $args ) {
		$post_types = null;
		if ( 'all' !== $args['content'] && WP_Post_Functions::post_type_exists( $args['content'] ) ) {
			$ptype = \get_post_type_object( $args['content'] );
			if ( ! $ptype->can_export ) {
				$args['content'] = 'post';
			}

		} else {
			$post_types = \get_post_types( array( 'can_export' => true ) );
		}

		$category_term = false;
		if ( $args['category'] && 'post' === $args['content'] ) {
			$category_term = \term_exists( $args['category'], 'category' );
		}

		$post_ids = WP_Export_Gateway::find_post_ids( $wpdb, $args, $post_types, $category_term );

		// Get IDs for the attachments of each post, unless all content is already being exported.
		if ( ! in_array( $args['content'], array( 'all', 'attachment' ), true ) ) {
			// Array to hold all additional IDs (attachments and thumbnails).
			$additional_ids = array();

			// Create a copy of the post IDs array to avoid modifying the original array.
			$processing_ids = $post_ids;

			while ( $next_posts = array_splice( $processing_ids, 0, 20 ) ) {
				$additional_ids = array_merge( $additional_ids, WP_Export_Gateway::find_attachment_and_thumbnail_ids( $wpdb, $next_posts ) );
			}

			// Merge the additional IDs back with the original post IDs after processing all posts.
			// Cast to integers as defense-in-depth, since $additional_ids may include values sourced from postmeta.
			$post_ids = array_unique( array_map( 'absint', array_merge( $post_ids, $additional_ids ) ) );
		}

		/*
		 * Get the requested terms ready, empty unless posts filtered by category
		 * or all content.
		 */
		$cats  = array();
		$tags  = array();
		$terms = array();
		if ( $category_term ) {
			$cat  = WP_Taxonomy_Functions::get_term( $category_term['term_id'], 'category' );
			$cats = array( $cat->term_id => $cat );
		} elseif ( 'all' === $args['content'] ) {
			$categories = (array) WP_Category_Functions::get_categories( array( 'get' => 'all' ) );
			$tags       = (array) WP_Category_Functions::get_tags( array( 'get' => 'all' ) );

			$custom_taxonomies = \get_taxonomies( array( '_builtin' => false ) );
			$custom_terms      = (array) WP_Taxonomy_Functions::get_terms(
				array(
					'taxonomy' => $custom_taxonomies,
					'get'      => 'all',
				)
			);

			// Put categories in order with no child going before its parent.
			while ( $cat = array_shift( $categories ) ) {
				if ( ! $cat->parent || isset( $cats[ $cat->parent ] ) ) {
					$cats[ $cat->term_id ] = $cat;
				} else {
					$categories[] = $cat;
				}
			}

			// Put terms in order with no child going before its parent.
			while ( $t = array_shift( $custom_terms ) ) {
				if ( ! $t->parent || isset( $terms[ $t->parent ] ) ) {
					$terms[ $t->term_id ] = $t;
				} else {
					$custom_terms[] = $t;
				}
			}

			unset( $categories, $custom_taxonomies, $custom_terms );
		}

		return array( $args, $post_ids, $cats, $tags, $terms );
	}

	public static function find_authors( $wpdb, ?array $post_ids ) {
		if ( ! empty( $post_ids ) ) {
			$post_ids       = array_map( 'absint', $post_ids );
			$post_id_chunks = array_chunk( $post_ids, 20 );
		} else {
			$post_id_chunks = array( array() );
		}

		$authors = array();

		foreach ( $post_id_chunks as $next_posts ) {
			$results = WP_Export_Gateway::find_authors( $wpdb, $next_posts );

			foreach ( (array) $results as $result ) {
				$authors[] = get_userdata( $result->post_author );
			}
		}

		$authors = array_filter( $authors );
		return array_unique( $authors, SORT_REGULAR );
	}

	public static function find_author_ids_by_type( $wpdb, $post_type ) {
		return WP_Post_Gateway::find_author_ids_by_type( $wpdb, $post_type );
	}

	public static function find_filter_months( $wpdb, $post_type ) {
		$months = WP_Post_Gateway::find_export_months( $wpdb, $post_type );

		$month_count = count( $months );
		if ( ! $month_count || ( 1 === $month_count && 0 === (int) $months[0]->month ) ) {
			return array();
		}


		return array_filter( $months, static fn( $date ) => 0 !== (int) $date->year );
	}

	public static function term_metadata( $wpdb, $term ) {
		$termmeta = WP_Export_Gateway::find_term_meta( $wpdb, $term->term_id );

		foreach ( $termmeta as $meta ) {
			/**
			 * Filters whether to selectively skip term meta used for WXR exports.
			 *
			 * Returning a truthy value from the filter will skip the current meta
			 * object from being exported.
			 *
			 * @since 4.6.0
			 *
			 * @param bool   $skip     Whether to skip the current piece of term meta. Default false.
			 * @param string $meta_key Current meta key.
			 * @param object $meta     Current meta object.
			 */
			if ( ! apply_filters( 'wxr_export_skip_termmeta', false, $meta->meta_key, $meta ) ) {
				yield $meta;
			}
		}
	}

	public static function post_metadata( $wpdb, $post_id ) {
		foreach ( WP_Export_Gateway::find_post_meta( $wpdb, $post_id ) as $meta ) {
			/**
			 * Filters whether to selectively skip post meta used for WXR exports.
			 *
			 * Returning a truthy value from the filter will skip the current meta
			 * object from being exported.
			 *
			 * @since 3.3.0
			 *
			 * @param bool   $skip     Whether to skip the current post meta. Default false.
			 * @param string $meta_key Current meta key.
			 * @param object $meta     Current meta object.
			 */
			if ( ! apply_filters( 'wxr_export_skip_postmeta', false, $meta->meta_key, $meta ) ) {
				yield $meta;
			}
		}
	}

	public static function comment_metadata( $wpdb, $comment_id ) {
		foreach ( WP_Export_Gateway::find_comment_meta( $wpdb, $comment_id ) as $meta ) {
			/**
			 * Filters whether to selectively skip comment meta used for WXR exports.
			 *
			 * Returning a truthy value from the filter will skip the current meta
			 * object from being exported.
			 *
			 * @since 4.0.0
			 *
			 * @param bool   $skip     Whether to skip the current comment meta. Default false.
			 * @param string $meta_key Current meta key.
			 * @param object $meta     Current meta object.
			 */
			if ( ! apply_filters( 'wxr_export_skip_commentmeta', false, $meta->meta_key, $meta ) ) {
				yield $meta;
			}
		}
	}

	public static function comments( $wpdb, $post_id ) {
		$_comments = WP_Export_Gateway::find_comments( $wpdb, $post_id );
		return array_filter(
			array_map( 'get_comment', $_comments ),
			static function ( $comment ) {
				return $comment instanceof WP_Comment;
			}
		);
	}

	public static function post_batches( $wpdb, $post_ids ) {
		// Fetch 20 posts at a time rather than loading the entire table into memory.
		while ( $next_posts = array_splice( $post_ids, 0, 20 ) ) {
			yield WP_Export_Gateway::find_posts( $wpdb, $next_posts );
		}
	}
}
