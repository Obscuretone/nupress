<?php
/**
 * Implements functions declared in category.php.
 *
 * @package WordPress
 */

class WP_Category_Functions {
	/** @see get_category() */
	public static function get_category( $category, $output = OBJECT, $filter = 'raw' ) {
		$category = get_term( $category, 'category', $output, $filter );

		if ( is_wp_error( $category ) ) {
			return $category;
		}

		_make_cat_compat( $category );

		return $category;
	}

	/** @see get_category_by_path() */
	public static function get_category_by_path( $category_path, $full_match = true, $output = OBJECT ) {
		$category_path  = rawurlencode( urldecode( $category_path ) );
		$category_path  = str_replace( '%2F', '/', $category_path );
		$category_path  = str_replace( '%20', ' ', $category_path );
		$category_paths = '/' . trim( $category_path, '/' );
		$leaf_path      = sanitize_title( basename( $category_paths ) );
		$category_paths = explode( '/', $category_paths );
		$full_path      = '';

		foreach ( (array) $category_paths as $pathdir ) {
			$full_path .= ( '' !== $pathdir ? '/' : '' ) . sanitize_title( $pathdir );
		}

		$categories = get_terms(
			array(
				'taxonomy' => 'category',
				'get'      => 'all',
				'slug'     => $leaf_path,
			)
		);

		if ( empty( $categories ) ) {
			return null;
		}

		foreach ( $categories as $category ) {
			$path        = '/' . $leaf_path;
			$curcategory = $category;

			while ( ( 0 !== $curcategory->parent ) && ( $curcategory->parent !== $curcategory->term_id ) ) {
				$curcategory = get_term( $curcategory->parent, 'category' );

				if ( is_wp_error( $curcategory ) ) {
					return $curcategory;
				}

				$path = '/' . $curcategory->slug . $path;
			}

			if ( $path === $full_path ) {
				$category = get_term( $category->term_id, 'category', $output );
				_make_cat_compat( $category );

				return $category;
			}
		}

		// If full matching is not required, return the first cat that matches the leaf.
		if ( ! $full_match ) {
			$category = get_term( reset( $categories )->term_id, 'category', $output );
			_make_cat_compat( $category );

			return $category;
		}

		return null;
	}

	/** @see get_category_by_slug() */
	public static function get_category_by_slug( $slug ) {
		$category = get_term_by( 'slug', $slug, 'category' );

		if ( $category ) {
			_make_cat_compat( $category );
		}

		return $category;
	}

	/** @see get_cat_name() */
	public static function get_cat_name( $cat_id ) {
		$cat_id   = (int) $cat_id;
		$category = get_term( $cat_id, 'category' );

		if ( ! $category || is_wp_error( $category ) ) {
			return '';
		}

		return $category->name;
	}

	/** @see cat_is_ancestor_of() */
	public static function cat_is_ancestor_of( $cat1, $cat2 ) {
		return term_is_ancestor_of( $cat1, $cat2, 'category' );
	}

	/** @see sanitize_category() */
	public static function sanitize_category( $category, $context = 'display' ) {
		return sanitize_term( $category, 'category', $context );
	}

	/** @see sanitize_category_field() */
	public static function sanitize_category_field( $field, $value, $cat_id, $context ) {
		return sanitize_term_field( $field, $value, $cat_id, 'category', $context );
	}

	/** @see get_tags() */
	public static function get_tags( $args = '' ) {
		$defaults = array( 'taxonomy' => 'post_tag' );
		$args     = wp_parse_args( $args, $defaults );

		$tags = get_terms( $args );

		if ( empty( $tags ) ) {
			$tags = array();
		} else {
			/**
			 * Filters the array of term objects returned for the 'post_tag' taxonomy.
			 *
			 * @since 2.3.0
			 *
			 * @param WP_Term[]|int|WP_Error $tags Array of 'post_tag' term objects, a count thereof,
			 *                                     or WP_Error if any of the taxonomies do not exist.
			 * @param array                  $args An array of arguments. See {@see get_terms()}.
			 */
			$tags = apply_filters( 'get_tags', $tags, $args );
		}

		return $tags;
	}

	/** @see get_tag() */
	public static function get_tag( $tag, $output = OBJECT, $filter = 'raw' ) {
		return get_term( $tag, 'post_tag', $output, $filter );
	}

	/** @see clean_category_cache() */
	public static function clean_category_cache( $id ) {
		clean_term_cache( $id, 'category' );
	}

	/** @see get_categories() */
	public static function get_categories( $args = '' ) {
		$defaults = array( 'taxonomy' => 'category' );
		$args     = wp_parse_args( $args, $defaults );

		/**
		 * Filters the taxonomy used to retrieve terms when calling get_categories().
		 *
		 * @since 2.7.0
		 *
		 * @param string $taxonomy Taxonomy to retrieve terms from.
		 * @param array  $args     An array of arguments. See get_terms().
		 */
		$args['taxonomy'] = apply_filters( 'get_categories_taxonomy', $args['taxonomy'], $args );

		// Back compat.
		if ( isset( $args['type'] ) && 'link' === $args['type'] ) {
			_deprecated_argument(
				'get_categories',
				'3.0.0',
				sprintf(
					/* translators: 1: "type => link", 2: "taxonomy => link_category" */
					__( '%1$s is deprecated. Use %2$s instead.' ),
					'<code>type => link</code>',
					'<code>taxonomy => link_category</code>'
				)
			);
			$args['taxonomy'] = 'link_category';
		}

		$categories = get_terms( $args );

		if ( is_wp_error( $categories ) ) {
			$categories = array();
		} else {
			$categories = (array) $categories;
			foreach ( array_keys( $categories ) as $k ) {
				_make_cat_compat( $categories[ $k ] );
			}
		}

		return $categories;
	}

	/** @see get_cat_ID() */
	public static function get_cat_ID( $cat_name ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid
		$cat = get_term_by( 'name', $cat_name, 'category' );

		if ( $cat ) {
			return $cat->term_id;
		}

		return 0;
	}

	/** @see _make_cat_compat() */
	public static function _make_cat_compat( &$category ) {
		if ( is_object( $category ) && ! is_wp_error( $category ) ) {
			$category->cat_ID               = $category->term_id;
			$category->category_count       = $category->count;
			$category->category_description = $category->description;
			$category->cat_name             = $category->name;
			$category->category_nicename    = $category->slug;
			$category->category_parent      = $category->parent;
		} elseif ( is_array( $category ) && isset( $category['term_id'] ) ) {
			$category['cat_ID']               = &$category['term_id'];
			$category['category_count']       = &$category['count'];
			$category['category_description'] = &$category['description'];
			$category['cat_name']             = &$category['name'];
			$category['category_nicename']    = &$category['slug'];
			$category['category_parent']      = &$category['parent'];
		}
	}
}
