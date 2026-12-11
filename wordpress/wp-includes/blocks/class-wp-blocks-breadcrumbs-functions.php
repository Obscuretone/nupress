<?php
/**
 * Implements functions declared in breadcrumbs.php.
 *
 * @package WordPress
 */

class WP_Blocks_Breadcrumbs_Functions {
	/** @see render_block_core_breadcrumbs() */
	public static function render_block_core_breadcrumbs( $attributes, $content, $block ) {
		$is_front_page = WP_Query_Functions::is_front_page();

		if ( ! $attributes['showOnHomePage'] && $is_front_page ) {
			return '';
		}

		$is_home          = WP_Query_Functions::is_home();
		$page_for_posts   = WP_Option_Functions::get_option( 'page_for_posts' );
		$breadcrumb_items = array();

		if ( $attributes['showHomeItem'] ) {
			// We make `home` a link if not on front page, or if front page
			// is set to a custom page and is paged.
			if ( ! $is_front_page || ( 'page' === WP_Option_Functions::get_option( 'show_on_front' ) && (int) WP_Query_Functions::get_query_var( 'page' ) > 1 ) ) {
				$breadcrumb_items[] = array(
					'label' => __( 'Home' ),
					'url'   => WP_Link_Template_Functions::home_url( '/' ),
				);
			} else {
				$breadcrumb_items[] = WP_Blocks_Breadcrumbs_Functions::block_core_breadcrumbs_create_item( __( 'Home' ), WP_Blocks_Breadcrumbs_Functions::block_core_breadcrumbs_is_paged() );
			}
		}

		// Handle home.
		if ( $is_home ) {
			// These checks are explicitly nested in order not to execute the `else` branch.
			if ( $page_for_posts ) {
				$breadcrumb_items[] = WP_Blocks_Breadcrumbs_Functions::block_core_breadcrumbs_create_item( WP_Blocks_Breadcrumbs_Functions::block_core_breadcrumbs_get_post_title( $page_for_posts ), WP_Blocks_Breadcrumbs_Functions::block_core_breadcrumbs_is_paged() );
			}
			if ( WP_Blocks_Breadcrumbs_Functions::block_core_breadcrumbs_is_paged() ) {
				$breadcrumb_items[] = WP_Blocks_Breadcrumbs_Functions::block_core_breadcrumbs_create_page_number_item();
			}
		} elseif ( $is_front_page ) {
			// Handle front page.
			// This check is explicitly nested in order not to execute the `else` branch.
			// If front page is set to custom page and is paged, add the page number.
			if ( (int) WP_Query_Functions::get_query_var( 'page' ) > 1 ) {
				$breadcrumb_items[] = WP_Blocks_Breadcrumbs_Functions::block_core_breadcrumbs_create_page_number_item( 'page' );
			}
		} elseif ( WP_Query_Functions::is_search() ) {
			// Handle search results.
			$is_paged = WP_Blocks_Breadcrumbs_Functions::block_core_breadcrumbs_is_paged();
			/* translators: %s: search query */
			$text               = sprintf( __( 'Search results for: "%s"' ), WP_Formatting_Functions::wp_trim_words( WP_General_Template_Functions::get_search_query(), 10 ) );
			$breadcrumb_items[] = WP_Blocks_Breadcrumbs_Functions::block_core_breadcrumbs_create_item( $text, $is_paged );
			// Add the "Page X" as the current page if paginated.
			if ( $is_paged ) {
				$breadcrumb_items[] = WP_Blocks_Breadcrumbs_Functions::block_core_breadcrumbs_create_page_number_item();
			}
		} elseif ( WP_Query_Functions::is_404() ) {
			// Handle 404 pages.
			$breadcrumb_items[] = array(
				'label' => __( 'Page not found' ),
			);
		} elseif ( WP_Query_Functions::is_archive() ) {
			// Handle archive pages (taxonomy, post type, date, author archives).
			$archive_breadcrumbs = WP_Blocks_Breadcrumbs_Functions::block_core_breadcrumbs_get_archive_breadcrumbs();
			if ( ! empty( $archive_breadcrumbs ) ) {
				$breadcrumb_items = array_merge( $breadcrumb_items, $archive_breadcrumbs );
			}
		} else {
			// Handle single post/page breadcrumbs.
			if ( ! isset( $block->context['postId'] ) || ! isset( $block->context['postType'] ) ) {
				return '';
			}

			$post_id   = $block->context['postId'];
			$post_type = $block->context['postType'];

			$post = WP_Post_Functions::get_post( $post_id );
			if ( ! $post ) {
				return '';
			}

			// For non-hierarchical post types with parents (e.g., attachments), build trail for the parent.
			$post_parent = $post->post_parent;
			$parent_post = null;
			if ( ! WP_Post_Functions::is_post_type_hierarchical( $post_type ) && $post_parent ) {
				$parent_post = WP_Post_Functions::get_post( $post_parent );
				if ( $parent_post ) {
					$post_id     = $parent_post->ID;
					$post_type   = $parent_post->post_type;
					$post_parent = $parent_post->post_parent;
				}
			}

			// Determine breadcrumb type.
			// Some non-hierarchical post types (e.g., attachments) can have parents.
			// Use hierarchical breadcrumbs if a parent exists, otherwise use taxonomy breadcrumbs.
			$show_terms = false;
			if ( ! WP_Post_Functions::is_post_type_hierarchical( $post_type ) && ! $post_parent ) {
				$show_terms = true;
			} elseif ( empty( WP_Taxonomy_Functions::get_object_taxonomies( $post_type, 'objects' ) ) ) {
				$show_terms = false;
			} else {
				$show_terms = $attributes['prefersTaxonomy'];
			}

			// Add post type archive link if applicable.
			$post_type_object = WP_Post_Functions::get_post_type_object( $post_type );
			$archive_link     = WP_Link_Template_Functions::get_post_type_archive_link( $post_type );
			if ( $archive_link && WP_Formatting_Functions::untrailingslashit( WP_Link_Template_Functions::home_url() ) !== WP_Formatting_Functions::untrailingslashit( $archive_link ) ) {
				$label = $post_type_object->labels->archives;
				if ( 'post' === $post_type && $page_for_posts ) {
					$label = WP_Blocks_Breadcrumbs_Functions::block_core_breadcrumbs_get_post_title( $page_for_posts );
				}
				$breadcrumb_items[] = array(
					'label' => $label,
					'url'   => $archive_link,
				);
			}
			// Build breadcrumb trail based on hierarchical structure or taxonomy terms.
			if ( ! $show_terms ) {
				$breadcrumb_items = array_merge( $breadcrumb_items, WP_Blocks_Breadcrumbs_Functions::block_core_breadcrumbs_get_hierarchical_post_type_breadcrumbs( $post_id ) );
			} else {
				$breadcrumb_items = array_merge( $breadcrumb_items, WP_Blocks_Breadcrumbs_Functions::block_core_breadcrumbs_get_terms_breadcrumbs( $post_id, $post_type ) );
			}

			// Add post title: linked when viewing a paginated page, plain text otherwise.
			$is_paged = (int) WP_Query_Functions::get_query_var( 'page' ) > 1 || (int) WP_Query_Functions::get_query_var( 'cpage' ) > 1;
			$title    = WP_Blocks_Breadcrumbs_Functions::block_core_breadcrumbs_get_post_title( $post );

			if ( $is_paged ) {
				$breadcrumb_items[] = array(
					'label'      => $title,
					'url'        => WP_Link_Template_Functions::get_permalink( $post ),
					'allow_html' => true,
				);
				$breadcrumb_items[] = WP_Blocks_Breadcrumbs_Functions::block_core_breadcrumbs_create_page_number_item( (int) WP_Query_Functions::get_query_var( 'cpage' ) > 1 ? 'cpage' : 'page' );
			} else {
				$breadcrumb_items[] = array(
					'label'      => $title,
					'allow_html' => true,
				);
			}
		}

		// Remove current item if disabled.
		if ( ! $attributes['showCurrentItem'] && ! empty( $breadcrumb_items ) ) {
			array_pop( $breadcrumb_items );
		}

		/**
		 * Filters the breadcrumb items array before rendering.
		 *
		 * Allows developers to modify, add, or remove breadcrumb items.
		 *
		 * @since 7.0.0
		 *
		 * @param array[] $breadcrumb_items {
		 *     Array of breadcrumb item data.
		 *
		 *     @type string $label      The breadcrumb text.
		 *     @type string $url        Optional. The breadcrumb link URL.
		 *     @type bool   $allow_html Optional. Whether to allow HTML in the label.
		 *                              When true, the label will be sanitized with wp_kses_post(),
		 *                              allowing only safe HTML tags. When false or omitted, all HTML
		 *                              will be escaped with esc_html(). Default false.
		 * }
		 */
		$breadcrumb_items = apply_filters( 'block_core_breadcrumbs_items', $breadcrumb_items );

		if ( empty( $breadcrumb_items ) ) {
			return '';
		}

		$separator_attr     = $attributes['separator'] ?? null;
		$separator          = is_string( $separator_attr ) ? addcslashes( $separator_attr, '\\"' ) : '';
		$wrapper_attributes = get_block_wrapper_attributes(
			array(
				'style'      => '--separator: "' . $separator . '";',
				'aria-label' => _x( 'Breadcrumbs', 'aria label' ),
			)
		);

		$breadcrumb_html = sprintf(
			'<nav %s><ol>%s</ol></nav>',
			$wrapper_attributes,
			implode(
				'',
				array_map(
					static function ( $item ) {
						$label = ! empty( $item['allow_html'] ) ? WP_Kses_Functions::wp_kses_post( $item['label'] ) : WP_Formatting_Functions::esc_html( $item['label'] );
						if ( ! empty( $item['url'] ) ) {
							return '<li><a href="' . WP_Formatting_Functions::esc_url( $item['url'] ) . '">' . $label . '</a></li>';
						}
						return '<li><span aria-current="page">' . $label . '</span></li>';
					},
					$breadcrumb_items
				)
			)
		);

		return $breadcrumb_html;
	}

	/** @see block_core_breadcrumbs_is_paged() */
	public static function block_core_breadcrumbs_is_paged() {
		$paged = (int) WP_Query_Functions::get_query_var( 'paged' );
		return $paged > 1;
	}

	/** @see block_core_breadcrumbs_create_page_number_item() */
	public static function block_core_breadcrumbs_create_page_number_item( $query_var = 'paged' ) {
		$paged = (int) WP_Query_Functions::get_query_var( $query_var );

		if ( 'cpage' === $query_var ) {
			return array(
				'label' => sprintf(
					/* translators: %s: comment page number */
					__( 'Comments Page %s' ),
					WP_Functions_Functions::number_format_i18n( $paged )
				),
			);
		}

		return array(
			'label' => sprintf(
				/* translators: %s: page number */
				__( 'Page %s' ),
				WP_Functions_Functions::number_format_i18n( $paged )
			),
		);
	}

	/** @see block_core_breadcrumbs_create_item() */
	public static function block_core_breadcrumbs_create_item( $text, $is_paged = false ) {
		$item = array( 'label' => $text );
		if ( $is_paged ) {
			$item['url'] = WP_Link_Template_Functions::get_pagenum_link( 1 );
		}
		return $item;
	}

	/** @see block_core_breadcrumbs_get_post_title() */
	public static function block_core_breadcrumbs_get_post_title( $post_id_or_object ) {
		$title = WP_Post_Template_Functions::get_the_title( $post_id_or_object );
		if ( strlen( $title ) === 0 ) {
			$title = __( '(no title)' );
		}
		return $title;
	}

	/** @see block_core_breadcrumbs_get_hierarchical_post_type_breadcrumbs() */
	public static function block_core_breadcrumbs_get_hierarchical_post_type_breadcrumbs( $post_id ) {
		$breadcrumb_items = array();
		$ancestors        = WP_Post_Functions::get_post_ancestors( $post_id );
		$ancestors        = array_reverse( $ancestors );

		foreach ( $ancestors as $ancestor_id ) {
			$breadcrumb_items[] = array(
				'label'      => WP_Blocks_Breadcrumbs_Functions::block_core_breadcrumbs_get_post_title( $ancestor_id ),
				'url'        => WP_Link_Template_Functions::get_permalink( $ancestor_id ),
				'allow_html' => true,
			);
		}
		return $breadcrumb_items;
	}

	/** @see block_core_breadcrumbs_get_term_ancestors_items() */
	public static function block_core_breadcrumbs_get_term_ancestors_items( $term_id, $taxonomy ) {
		$breadcrumb_items = array();

		// Check if taxonomy is hierarchical and add ancestor term links.
		if ( WP_Taxonomy_Functions::is_taxonomy_hierarchical( $taxonomy ) ) {
			$term_ancestors = WP_Taxonomy_Functions::get_ancestors( $term_id, $taxonomy, 'taxonomy' );
			$term_ancestors = array_reverse( $term_ancestors );
			foreach ( $term_ancestors as $ancestor_id ) {
				$ancestor_term = WP_Taxonomy_Functions::get_term( $ancestor_id, $taxonomy );
				if ( $ancestor_term && ! WP_Load_Functions::is_wp_error( $ancestor_term ) ) {
					$breadcrumb_items[] = array(
						'label' => $ancestor_term->name,
						'url'   => WP_Taxonomy_Functions::get_term_link( $ancestor_term ),
					);
				}
			}
		}

		return $breadcrumb_items;
	}

	/** @see block_core_breadcrumbs_get_archive_breadcrumbs() */
	public static function block_core_breadcrumbs_get_archive_breadcrumbs() {
		$breadcrumb_items = array();

		// Date archive (check first since it doesn't have a queried object).
		if ( WP_Query_Functions::is_date() ) {
			$year  = WP_Query_Functions::get_query_var( 'year' );
			$month = WP_Query_Functions::get_query_var( 'monthnum' );
			$day   = WP_Query_Functions::get_query_var( 'day' );

			// Fallback to 'm' query var for plain permalinks.
			// Plain permalinks use ?m=YYYYMMDD format instead of separate query vars.
			if ( ! $year ) {
				$m = WP_Query_Functions::get_query_var( 'm' );
				if ( $m ) {
					$year  = substr( $m, 0, 4 );
					$month = substr( $m, 4, 2 );
					$day   = (int) substr( $m, 6, 2 );
				}
			}

			$is_paged = WP_Blocks_Breadcrumbs_Functions::block_core_breadcrumbs_is_paged();

			if ( $year ) {
				if ( $month ) {
					// Year is linked if we have month.
					$breadcrumb_items[] = array(
						'label' => $year,
						'url'   => WP_Link_Template_Functions::get_year_link( $year ),
					);

					if ( $day ) {
						// Month is linked if we have day.
						$breadcrumb_items[] = array(
							'label' => WP_Functions_Functions::date_i18n( 'F', mktime( 0, 0, 0, $month, 1, $year ) ),
							'url'   => WP_Link_Template_Functions::get_month_link( $year, $month ),
						);
						// Add day (current if not paginated, link if paginated).
						$breadcrumb_items[] = WP_Blocks_Breadcrumbs_Functions::block_core_breadcrumbs_create_item(
							$day,
							$is_paged
						);
					} else {
						// Add month (current if not paginated, link if paginated).
						$breadcrumb_items[] = WP_Blocks_Breadcrumbs_Functions::block_core_breadcrumbs_create_item(
							WP_Functions_Functions::date_i18n( 'F', mktime( 0, 0, 0, $month, 1, $year ) ),
							$is_paged
						);
					}
				} else {
					// Add year (current if not paginated, link if paginated).
					$breadcrumb_items[] = WP_Blocks_Breadcrumbs_Functions::block_core_breadcrumbs_create_item(
						$year,
						$is_paged
					);
				}
			}

			// Add pagination breadcrumb if on a paged date archive.
			if ( $is_paged ) {
				$breadcrumb_items[] = WP_Blocks_Breadcrumbs_Functions::block_core_breadcrumbs_create_page_number_item();
			}

			return $breadcrumb_items;
		}

		// For other archive types, we need a queried object.
		$queried_object = WP_Query_Functions::get_queried_object();

		if ( ! $queried_object ) {
			return array();
		}

		$is_paged = WP_Blocks_Breadcrumbs_Functions::block_core_breadcrumbs_is_paged();

		// Taxonomy archive (category, tag, custom taxonomy).
		if ( $queried_object instanceof WP_Term ) {
			$term     = $queried_object;
			$taxonomy = $term->taxonomy;

			// Add hierarchical term ancestors if applicable.
			$breadcrumb_items = array_merge(
				$breadcrumb_items,
				WP_Blocks_Breadcrumbs_Functions::block_core_breadcrumbs_get_term_ancestors_items( $term->term_id, $taxonomy )
			);

			// Add current term (current if not paginated, link if paginated).
			$breadcrumb_items[] = WP_Blocks_Breadcrumbs_Functions::block_core_breadcrumbs_create_item(
				$term->name,
				$is_paged
			);
		} elseif ( WP_Query_Functions::is_post_type_archive() ) {
			// Post type archive.
			$post_type = WP_Query_Functions::get_query_var( 'post_type' );
			if ( is_array( $post_type ) ) {
				$post_type = reset( $post_type );
			}
			$post_type_object = WP_Post_Functions::get_post_type_object( $post_type );

			/** This filter is documented in wp-includes/general-template.php */
			$title = apply_filters( 'post_type_archive_title', $post_type_object->labels->archives, $post_type ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound

			if ( $post_type_object ) {
				// Add post type (current if not paginated, link if paginated).
				$breadcrumb_items[] = WP_Blocks_Breadcrumbs_Functions::block_core_breadcrumbs_create_item(
					$title ? $title : $post_type_object->labels->archives,
					$is_paged
				);
			}
		} elseif ( WP_Query_Functions::is_author() ) {
			// Author archive.
			$author = $queried_object;
			// Add author (current if not paginated, link if paginated).
			$breadcrumb_items[] = WP_Blocks_Breadcrumbs_Functions::block_core_breadcrumbs_create_item(
				$author->display_name,
				$is_paged
			);
		}

		// Add pagination breadcrumb if on a paged archive.
		if ( $is_paged ) {
			$breadcrumb_items[] = WP_Blocks_Breadcrumbs_Functions::block_core_breadcrumbs_create_page_number_item();
		}

		return $breadcrumb_items;
	}

	/** @see block_core_breadcrumbs_get_terms_breadcrumbs() */
	public static function block_core_breadcrumbs_get_terms_breadcrumbs( $post_id, $post_type ) {
		$breadcrumb_items = array();

		// Get public taxonomies for this post type.
		$taxonomies = WP_Functions_Functions::wp_filter_object_list(
			WP_Taxonomy_Functions::get_object_taxonomies( $post_type, 'objects' ),
			array(
				'publicly_queryable' => true,
				'show_in_rest'       => true,
			)
		);

		if ( empty( $taxonomies ) ) {
			return $breadcrumb_items;
		}

		/**
		 * Filters breadcrumb settings (taxonomy and term selection) for a post or post type.
		 *
		 * Allows developers to specify which taxonomy and term should be used in the
		 * breadcrumb trail when a post type has multiple taxonomies or when a post is
		 * assigned to multiple terms within a taxonomy.
		 *
		 * @since 7.0.0
		 *
		 * @param array  $settings  {
		 *     Array of breadcrumb settings. Default empty array.
		 *
		 *     @type string $taxonomy Optional. Taxonomy slug to use for breadcrumbs.
		 *                            The taxonomy must be registered for the post type and have
		 *                            terms assigned to the post. If not found or has no terms,
		 *                            fall back to the first available taxonomy with terms.
		 *     @type string $term     Optional. Term slug to use when the post has multiple terms
		 *                            in the selected taxonomy. If the term is not found or not
		 *                            assigned to the post, fall back to the first term. If the
		 *                            post has only one term, that term is used regardless.
		 * }
		 * @param string $post_type The post type slug.
		 * @param int    $post_id   The post ID.
		 */
		$settings = apply_filters( 'block_core_breadcrumbs_post_type_settings', array(), $post_type, $post_id );

		$taxonomy_name = null;
		$terms         = array();

		// Try preferred taxonomy first if specified.
		if ( ! empty( $settings['taxonomy'] ) ) {
			foreach ( $taxonomies as $taxonomy ) {
				if ( $taxonomy->name === $settings['taxonomy'] ) {
					$post_terms = WP_Category_Template_Functions::get_the_terms( $post_id, $taxonomy->name );
					if ( ! empty( $post_terms ) && ! WP_Load_Functions::is_wp_error( $post_terms ) ) {
						$taxonomy_name = $taxonomy->name;
						$terms         = $post_terms;
					}
					break;
				}
			}
		}

		// If no preferred taxonomy or it didn't have terms, find the first taxonomy with terms.
		if ( empty( $terms ) ) {
			foreach ( $taxonomies as $taxonomy ) {
				$post_terms = WP_Category_Template_Functions::get_the_terms( $post_id, $taxonomy->name );
				if ( ! empty( $post_terms ) && ! WP_Load_Functions::is_wp_error( $post_terms ) ) {
					$taxonomy_name = $taxonomy->name;
					$terms         = $post_terms;
					break;
				}
			}
		}

		if ( ! empty( $terms ) ) {
			// Select which term to use.
			$term = reset( $terms );

			// Try preferred term if specified and post has multiple terms.
			if ( ! empty( $settings['term'] ) && count( $terms ) > 1 ) {
				foreach ( $terms as $candidate_term ) {
					if ( $candidate_term->slug === $settings['term'] ) {
						$term = $candidate_term;
						break;
					}
				}
			}

			// Add hierarchical term ancestors if applicable.
			$breadcrumb_items   = array_merge(
				$breadcrumb_items,
				WP_Blocks_Breadcrumbs_Functions::block_core_breadcrumbs_get_term_ancestors_items( $term->term_id, $taxonomy_name )
			);
			$breadcrumb_items[] = array(
				'label' => $term->name,
				'url'   => WP_Taxonomy_Functions::get_term_link( $term ),
			);
		}
		return $breadcrumb_items;
	}

	/** @see register_block_core_breadcrumbs() */
	public static function register_block_core_breadcrumbs() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/breadcrumbs',
			array(
				'render_callback' => 'render_block_core_breadcrumbs',
			)
		);
	}
}
