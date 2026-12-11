<?php
/**
 * Implements functions declared in query.php.
 *
 * @package WordPress
 */

class WP_Query_Functions {
	/** @see get_query_var() */
	public static function get_query_var( &$wp_query, $query_var, $default_value = '' ) {
		return $wp_query->get( $query_var, $default_value );
	}

	/** @see get_queried_object() */
	public static function get_queried_object( &$wp_query ) {
		return $wp_query->get_queried_object();
	}

	/** @see get_queried_object_id() */
	public static function get_queried_object_id( &$wp_query ) {
		return $wp_query->get_queried_object_id();
	}

	/** @see set_query_var() */
	public static function set_query_var( &$wp_query, $query_var, $value ) {
		$wp_query->set( $query_var, $value );
	}

	/** @see query_posts() */
	public static function query_posts( &$wp_dependency_wp_query, $query ) {
		$wp_dependency_wp_query = new WP_Query();
		return $wp_dependency_wp_query->query( $query );
	}

	/** @see wp_reset_query() */
	public static function wp_reset_query( &$wp_dependency_wp_query, &$wp_dependency_wp_the_query, &$wp_query ) {
		$wp_dependency_wp_query = $wp_dependency_wp_the_query;
		WP_Query_Functions::wp_reset_postdata( $wp_query );
	}

	/** @see wp_reset_postdata() */
	public static function wp_reset_postdata( &$wp_query ) {
		if ( isset( $wp_query ) ) {
			$wp_query->reset_postdata();
		}
	}

	/** @see have_posts() */
	public static function have_posts( &$wp_query ) {
		if ( ! isset( $wp_query ) ) {
			return false;
		}

		return $wp_query->have_posts();
	}

	/** @see in_the_loop() */
	public static function in_the_loop( &$wp_query ) {
		if ( ! isset( $wp_query ) ) {
			return false;
		}

		return $wp_query->in_the_loop;
	}

	/** @see rewind_posts() */
	public static function rewind_posts( &$wp_query ) {
		if ( ! isset( $wp_query ) ) {
			return;
		}

		$wp_query->rewind_posts();
	}

	/** @see the_post() */
	public static function the_post( &$wp_query ) {
		if ( ! isset( $wp_query ) ) {
			return;
		}

		$wp_query->the_post();
	}

	/** @see have_comments() */
	public static function have_comments( &$wp_query ) {
		if ( ! isset( $wp_query ) ) {
			return false;
		}

		return $wp_query->have_comments();
	}

	/** @see the_comment() */
	public static function the_comment( &$wp_query ) {
		if ( ! isset( $wp_query ) ) {
			return;
		}

		$wp_query->the_comment();
	}

	/** @see wp_old_slug_redirect() */
	public static function wp_old_slug_redirect() {
		if ( \is_404() && '' !== \get_query_var( 'name' ) ) {
			// Guess the current post type based on the query vars.
			if ( \get_query_var( 'post_type' ) ) {
				$post_type = \get_query_var( 'post_type' );
			} elseif ( \get_query_var( 'attachment' ) ) {
				$post_type = 'attachment';
			} elseif ( \get_query_var( 'pagename' ) ) {
				$post_type = 'page';
			} else {
				$post_type = 'post';
			}

			if ( is_array( $post_type ) ) {
				if ( count( $post_type ) > 1 ) {
					return;
				}
				$post_type = reset( $post_type );
			}

			// Do not attempt redirect for hierarchical post types.
			if ( WP_Post_Functions::is_post_type_hierarchical( $post_type ) ) {
				return;
			}

			$id = \_find_post_by_old_slug( $post_type );

			if ( ! $id ) {
				$id = \_find_post_by_old_date( $post_type );
			}

			/**
			 * Filters the old slug redirect post ID.
			 *
			 * @since 4.9.3
			 *
			 * @param int $id The redirect post ID.
			 */
			$id = apply_filters( 'old_slug_redirect_post_id', $id );

			if ( ! $id ) {
				return;
			}

			$link = WP_Link_Template_Functions::get_permalink( $id );

			if ( \get_query_var( 'paged' ) > 1 ) {
				$link = WP_Link_Template_Functions::user_trailingslashit( WP_Formatting_Functions::trailingslashit( $link ) . 'page/' . \get_query_var( 'paged' ) );
			} elseif ( \is_embed() ) {
				$link = WP_Link_Template_Functions::user_trailingslashit( WP_Formatting_Functions::trailingslashit( $link ) . 'embed' );
			}

			/**
			 * Filters the old slug redirect URL.
			 *
			 * @since 4.4.0
			 *
			 * @param string $link The redirect URL.
			 */
			$link = apply_filters( 'old_slug_redirect_url', $link );

			if ( ! $link ) {
				return;
			}

			wp_redirect( $link, 301 ); // Permanent redirect.
			exit;
		}
	}

	/** @see _find_post_by_old_slug() */
	public static function _find_post_by_old_slug( &$wpdb, &$wp_query, $post_type ) {
		$query = $wpdb->prepare( "SELECT post_id FROM $wpdb->postmeta, $wpdb->posts WHERE ID = post_id AND post_type = %s AND meta_key = '_wp_old_slug' AND meta_value = %s", $post_type, WP_Query_Functions::get_query_var( $wp_query, 'name' ) );

		/*
		 * If year, monthnum, or day have been specified, make our query more precise
		 * just in case there are multiple identical _wp_old_slug values.
		 */
		if ( WP_Query_Functions::get_query_var( $wp_query, 'year' ) ) {
			$query .= $wpdb->prepare( ' AND YEAR(post_date) = %d', WP_Query_Functions::get_query_var( $wp_query, 'year' ) );
		}
		if ( WP_Query_Functions::get_query_var( $wp_query, 'monthnum' ) ) {
			$query .= $wpdb->prepare( ' AND MONTH(post_date) = %d', WP_Query_Functions::get_query_var( $wp_query, 'monthnum' ) );
		}
		if ( WP_Query_Functions::get_query_var( $wp_query, 'day' ) ) {
			$query .= $wpdb->prepare( ' AND DAYOFMONTH(post_date) = %d', WP_Query_Functions::get_query_var( $wp_query, 'day' ) );
		}

		$key          = md5( $query );
		$last_changed = WP_Functions_Functions::wp_cache_get_last_changed( 'posts' );
		$cache_key    = "find_post_by_old_slug:$key";
		$cache        = wp_cache_get_salted( $cache_key, 'post-queries', $last_changed );
		if ( false !== $cache ) {
			$id = $cache;
		} else {
			$id = (int) $wpdb->get_var( $query );
			wp_cache_set_salted( $cache_key, $id, 'post-queries', $last_changed );
		}

		return $id;
	}

	/** @see _find_post_by_old_date() */
	public static function _find_post_by_old_date( &$wpdb, &$wp_query, $post_type ) {
		$date_query = '';
		if ( WP_Query_Functions::get_query_var( $wp_query, 'year' ) ) {
			$date_query .= $wpdb->prepare( ' AND YEAR(pm_date.meta_value) = %d', WP_Query_Functions::get_query_var( $wp_query, 'year' ) );
		}
		if ( WP_Query_Functions::get_query_var( $wp_query, 'monthnum' ) ) {
			$date_query .= $wpdb->prepare( ' AND MONTH(pm_date.meta_value) = %d', WP_Query_Functions::get_query_var( $wp_query, 'monthnum' ) );
		}
		if ( WP_Query_Functions::get_query_var( $wp_query, 'day' ) ) {
			$date_query .= $wpdb->prepare( ' AND DAYOFMONTH(pm_date.meta_value) = %d', WP_Query_Functions::get_query_var( $wp_query, 'day' ) );
		}

		$id = 0;
		if ( $date_query ) {
			$query        = $wpdb->prepare( "SELECT post_id FROM $wpdb->postmeta AS pm_date, $wpdb->posts WHERE ID = post_id AND post_type = %s AND meta_key = '_wp_old_date' AND post_name = %s" . $date_query, $post_type, WP_Query_Functions::get_query_var( $wp_query, 'name' ) );
			$key          = md5( $query );
			$last_changed = WP_Functions_Functions::wp_cache_get_last_changed( 'posts' );
			$cache_key    = "find_post_by_old_date:$key";
			$cache        = wp_cache_get_salted( $cache_key, 'post-queries', $last_changed );
			if ( false !== $cache ) {
				$id = $cache;
			} else {
				$id = (int) $wpdb->get_var( $query );
				if ( ! $id ) {
					// Check to see if an old slug matches the old date.
					$id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM $wpdb->posts, $wpdb->postmeta AS pm_slug, $wpdb->postmeta AS pm_date WHERE ID = pm_slug.post_id AND ID = pm_date.post_id AND post_type = %s AND pm_slug.meta_key = '_wp_old_slug' AND pm_slug.meta_value = %s AND pm_date.meta_key = '_wp_old_date'" . $date_query, $post_type, WP_Query_Functions::get_query_var( $wp_query, 'name' ) ) );
				}
				wp_cache_set_salted( $cache_key, $id, 'post-queries', $last_changed );
			}
		}

		return $id;
	}

	/** @see setup_postdata() */
	public static function setup_postdata( &$wp_query, $post ) {
		if ( ! empty( $wp_query ) && $wp_query instanceof WP_Query ) {
			return $wp_query->setup_postdata( $post );
		}

		return false;
	}

	/** @see generate_postdata() */
	public static function generate_postdata( &$wp_query, $post ) {
		if ( ! empty( $wp_query ) && $wp_query instanceof WP_Query ) {
			return $wp_query->generate_postdata( $post );
		}

		return false;
	}

	/** @see is_archive() */
	public static function is_archive( &$wp_query ) {
		if ( ! isset( $wp_query ) ) {
			WP_Functions_Functions::_doing_it_wrong( 'is_archive', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_archive();
	}

	/** @see is_post_type_archive() */
	public static function is_post_type_archive( &$wp_query, $post_types = '' ) {
		if ( ! isset( $wp_query ) ) {
			WP_Functions_Functions::_doing_it_wrong( 'is_post_type_archive', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_post_type_archive( $post_types );
	}

	/** @see is_attachment() */
	public static function is_attachment( &$wp_query, $attachment = '' ) {
		if ( ! isset( $wp_query ) ) {
			WP_Functions_Functions::_doing_it_wrong( 'is_attachment', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_attachment( $attachment );
	}

	/** @see is_author() */
	public static function is_author( &$wp_query, $author = '' ) {
		if ( ! isset( $wp_query ) ) {
			WP_Functions_Functions::_doing_it_wrong( 'is_author', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_author( $author );
	}

	/** @see is_category() */
	public static function is_category( &$wp_query, $category = '' ) {
		if ( ! isset( $wp_query ) ) {
			WP_Functions_Functions::_doing_it_wrong( 'is_category', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_category( $category );
	}

	/** @see is_tag() */
	public static function is_tag( &$wp_query, $tag = '' ) {
		if ( ! isset( $wp_query ) ) {
			WP_Functions_Functions::_doing_it_wrong( 'is_tag', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_tag( $tag );
	}

	/** @see is_tax() */
	public static function is_tax( &$wp_query, $taxonomy = '', $term = '' ) {
		if ( ! isset( $wp_query ) ) {
			WP_Functions_Functions::_doing_it_wrong( 'is_tax', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_tax( $taxonomy, $term );
	}

	/** @see is_date() */
	public static function is_date( &$wp_query ) {
		if ( ! isset( $wp_query ) ) {
			WP_Functions_Functions::_doing_it_wrong( 'is_date', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_date();
	}

	/** @see is_day() */
	public static function is_day( &$wp_query ) {
		if ( ! isset( $wp_query ) ) {
			WP_Functions_Functions::_doing_it_wrong( 'is_day', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_day();
	}

	/** @see is_feed() */
	public static function is_feed( &$wp_query, $feeds = '' ) {
		if ( ! isset( $wp_query ) ) {
			WP_Functions_Functions::_doing_it_wrong( 'is_feed', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_feed( $feeds );
	}

	/** @see is_comment_feed() */
	public static function is_comment_feed( &$wp_query ) {
		if ( ! isset( $wp_query ) ) {
			WP_Functions_Functions::_doing_it_wrong( 'is_comment_feed', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_comment_feed();
	}

	/** @see is_front_page() */
	public static function is_front_page( &$wp_query ) {
		if ( ! isset( $wp_query ) ) {
			WP_Functions_Functions::_doing_it_wrong( 'is_front_page', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_front_page();
	}

	/** @see is_home() */
	public static function is_home( &$wp_query ) {
		if ( ! isset( $wp_query ) ) {
			WP_Functions_Functions::_doing_it_wrong( 'is_home', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_home();
	}

	/** @see is_privacy_policy() */
	public static function is_privacy_policy( &$wp_query ) {
		if ( ! isset( $wp_query ) ) {
			WP_Functions_Functions::_doing_it_wrong( 'is_privacy_policy', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_privacy_policy();
	}

	/** @see is_month() */
	public static function is_month( &$wp_query ) {
		if ( ! isset( $wp_query ) ) {
			WP_Functions_Functions::_doing_it_wrong( 'is_month', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_month();
	}

	/** @see is_page() */
	public static function is_page( &$wp_query, $page = '' ) {
		if ( ! isset( $wp_query ) ) {
			WP_Functions_Functions::_doing_it_wrong( 'is_page', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_page( $page );
	}

	/** @see is_paged() */
	public static function is_paged( &$wp_query ) {
		if ( ! isset( $wp_query ) ) {
			WP_Functions_Functions::_doing_it_wrong( 'is_paged', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_paged();
	}

	/** @see is_preview() */
	public static function is_preview( &$wp_query ) {
		if ( ! isset( $wp_query ) ) {
			WP_Functions_Functions::_doing_it_wrong( 'is_preview', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_preview();
	}

	/** @see is_robots() */
	public static function is_robots( &$wp_query ) {
		if ( ! isset( $wp_query ) ) {
			WP_Functions_Functions::_doing_it_wrong( 'is_robots', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_robots();
	}

	/** @see is_favicon() */
	public static function is_favicon( &$wp_query ) {
		if ( ! isset( $wp_query ) ) {
			WP_Functions_Functions::_doing_it_wrong( 'is_favicon', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_favicon();
	}

	/** @see is_sitemap() */
	public static function is_sitemap( &$wp_query ): bool {
		if ( ! isset( $wp_query ) ) {
			WP_Functions_Functions::_doing_it_wrong( 'is_sitemap', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '7.1.0' );
			return false;
		}

		return $wp_query->is_sitemap();
	}

	/** @see is_random() */
	public static function is_random( &$wp_query ): bool {
		if ( ! isset( $wp_query ) ) {
			WP_Functions_Functions::_doing_it_wrong( 'is_random', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '7.2.0' );
			return false;
		}

		return $wp_query->is_random();
	}

	/** @see is_search() */
	public static function is_search( &$wp_query ) {
		if ( ! isset( $wp_query ) ) {
			WP_Functions_Functions::_doing_it_wrong( 'is_search', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_search();
	}

	/** @see is_single() */
	public static function is_single( &$wp_query, $post = '' ) {
		if ( ! isset( $wp_query ) ) {
			WP_Functions_Functions::_doing_it_wrong( 'is_single', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_single( $post );
	}

	/** @see is_singular() */
	public static function is_singular( &$wp_query, $post_types = '' ) {
		if ( ! isset( $wp_query ) ) {
			WP_Functions_Functions::_doing_it_wrong( 'is_singular', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_singular( $post_types );
	}

	/** @see is_time() */
	public static function is_time( &$wp_query ) {
		if ( ! isset( $wp_query ) ) {
			WP_Functions_Functions::_doing_it_wrong( 'is_time', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_time();
	}

	/** @see is_trackback() */
	public static function is_trackback( &$wp_query ) {
		if ( ! isset( $wp_query ) ) {
			WP_Functions_Functions::_doing_it_wrong( 'is_trackback', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_trackback();
	}

	/** @see is_year() */
	public static function is_year( &$wp_query ) {
		if ( ! isset( $wp_query ) ) {
			WP_Functions_Functions::_doing_it_wrong( 'is_year', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_year();
	}

	/** @see is_404() */
	public static function is_404( &$wp_query ) {
		if ( ! isset( $wp_query ) ) {
			WP_Functions_Functions::_doing_it_wrong( 'is_404', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_404();
	}

	/** @see is_embed() */
	public static function is_embed( &$wp_query ) {
		if ( ! isset( $wp_query ) ) {
			WP_Functions_Functions::_doing_it_wrong( 'is_embed', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_embed();
	}

	/** @see is_main_query() */
	public static function is_main_query( &$wp_query ) {
		if ( ! isset( $wp_query ) ) {
			WP_Functions_Functions::_doing_it_wrong( 'is_main_query', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '6.1.0' );
			return false;
		}

		if ( 'pre_get_posts' === WP_Plugin_Functions::current_filter() ) {
			WP_Functions_Functions::_doing_it_wrong(
				'is_main_query',
				sprintf(
					/* translators: 1: pre_get_posts, 2: WP_Query->is_main_query(), 3: is_main_query(), 4: Documentation URL. */
					__( 'In %1$s, use the %2$s method, not the %3$s function. See %4$s.' ),
					'<code>pre_get_posts</code>',
					'<code>WP_Query->is_main_query()</code>',
					'<code>is_main_query()</code>',
					__( 'https://developer.wordpress.org/reference/functions/is_main_query/' )
				),
				'3.7.0'
			);
		}

		return $wp_query->is_main_query();
	}

	/** @see wp_is_random_content_redirect_enabled() */
	public static function wp_is_random_content_redirect_enabled(): bool {
		/**
		 * Filters whether random content redirects are enabled.
		 *
		 * Random content redirects add rewrite rules for URLs such as `/random/`, so the
		 * rewrite rules need to be flushed after changing the value returned by this filter.
		 *
		 * @since 7.2.0
		 *
		 * @param bool $enabled Whether random content redirects are enabled. Default true.
		 */
		return (bool) apply_filters( 'wp_enable_random_content_redirect', true );
	}

	/** @see wp_is_random_content_query() */
	public static function wp_is_random_content_query( &$request_server, WP_Query $query ): bool {
		if (
			! $query->is_random()
			|| ! $query->is_main_query()
			|| WP_Load_Functions::is_admin()
			|| ! WP_Query_Functions::wp_is_random_content_redirect_enabled()
		) {
			return false;
		}

		$request_method = isset( $request_server['REQUEST_METHOD'] ) && is_string( $request_server['REQUEST_METHOD'] ) ? strtoupper( $request_server['REQUEST_METHOD'] ) : '';
		if ( 'GET' !== $request_method && 'HEAD' !== $request_method ) {
			return false;
		}

		return array() !== WP_Query_Functions::wp_get_random_content_post_types( $query );
	}

	/** @see wp_get_random_content_post_types() */
	public static function wp_get_random_content_post_types( WP_Query $query ): array {
		$post_types = $query->get( 'post_type' );

		if ( empty( $post_types ) && $query->is_tax() && $query->tax_query instanceof WP_Tax_Query ) {
			// Match WP_Query::get_posts(): searchable post types using any of the queried taxonomies.
			$taxonomies = array_keys( $query->tax_query->queried_terms );
			$post_types = array();

			foreach ( WP_Post_Functions::get_post_types( array( 'exclude_from_search' => false ) ) as $post_type ) {
				$object_taxonomies = 'attachment' === $post_type ? WP_Media_Functions::get_taxonomies_for_attachments() : WP_Taxonomy_Functions::get_object_taxonomies( $post_type );
				if ( array_intersect( $taxonomies, $object_taxonomies ) ) {
					$post_types[] = $post_type;
				}
			}
		} elseif ( empty( $post_types ) && ! $query->is_search() ) {
			$post_types = array( 'post' );
		}

		if ( empty( $post_types ) || 'any' === $post_types ) {
			$post_types = WP_Post_Functions::get_post_types( array( 'exclude_from_search' => false ) );
		}

		$random_post_types = array();

		foreach ( (array) $post_types as $post_type ) {
			// Plugins may set invalid values on the `post_type` query variable.
			if ( ! is_string( $post_type ) ) {
				continue;
			}

			$post_type_object = WP_Post_Functions::get_post_type_object( $post_type );

			if ( $post_type_object && $post_type_object->randomable ) {
				$random_post_types[] = $post_type_object->name;
			}
		}

		return $random_post_types;
	}

	/** @see wp_random_content_pre_get_posts() */
	public static function wp_random_content_pre_get_posts( $query ): void {
		if ( ! \wp_is_random_content_query( $query ) ) {
			return;
		}

		$query->set( 'post_type', WP_Query_Functions::wp_get_random_content_post_types( $query ) );
		$query->set( 'post_status', 'publish' );
		$query->set( 'has_password', false );
		$query->set( 'random_sample_ids', \wp_get_random_content_sample_ids() );
		$query->set( 'ignore_sticky_posts', true );
		$query->set( 'no_found_rows', true );
		$query->set( 'update_post_meta_cache', false );
		$query->set( 'update_post_term_cache', false );
		// The order and number of posts are enforced by filters, which a suppressed query skips.
		$query->set( 'suppress_filters', false );
	}

	/** @see wp_get_random_content_sample_ids() */
	public static function wp_get_random_content_sample_ids( &$wpdb ): array {
		$max_id = wp_cache_get( 'max_post_id', 'random-content' );

		// Some object cache drop-ins return integers as numeric strings, so is_int() cannot be used.
		if ( ! is_numeric( $max_id ) || $max_id < 0 ) {
			$max_id = (int) $wpdb->get_var( "SELECT MAX(ID) FROM {$wpdb->posts}" );
			wp_cache_set( 'max_post_id', $max_id, 'random-content', 10 * MINUTE_IN_SECONDS );
		}

		$max_id = (int) $max_id;

		if ( $max_id <= 50 ) {
			return range( 1, max( 1, $max_id ) );
		}

		$post_ids = array();

		while ( count( $post_ids ) < 50 ) {
			$post_ids[ wp_rand( 1, $max_id ) ] = true;
		}

		return array_keys( $post_ids );
	}

	/** @see _wp_random_content_sample_clause() */
	public static function _wp_random_content_sample_clause( &$wpdb, array $post_ids ): string {
		return "{$wpdb->posts}.ID IN (" . implode( ',', array_map( 'intval', $post_ids ) ) . ')';
	}

	/** @see wp_random_content_posts_where() */
	public static function wp_random_content_posts_where( $where, WP_Query $query ): string {
		$sample_ids = $query->get( 'random_sample_ids' );

		if ( \wp_is_random_content_query( $query ) && is_array( $sample_ids ) && $sample_ids ) {
			$where .= ' AND ' . \_wp_random_content_sample_clause( $sample_ids );
		}

		return (string) $where;
	}

	/** @see wp_random_content_posts_orderby() */
	public static function wp_random_content_posts_orderby( $orderby, WP_Query $query ): string {
		if ( \wp_is_random_content_query( $query ) ) {
			return '';
		}

		return (string) $orderby;
	}

	/** @see wp_random_content_post_limits() */
	public static function wp_random_content_post_limits( $limits, WP_Query $query ): string {
		if ( \wp_is_random_content_query( $query ) ) {
			return '';
		}

		return (string) $limits;
	}

	/** @see wp_random_content_posts_fields() */
	public static function wp_random_content_posts_fields( &$wpdb, &$request_server, $fields, WP_Query $query ): string {
		if ( WP_Query_Functions::wp_is_random_content_query( $request_server, $query ) ) {
			return "{$wpdb->posts}.ID";
		}

		return (string) $fields;
	}

	/** @see wp_random_content_posts_pre_query() */
	public static function wp_random_content_posts_pre_query( &$wpdb, &$request_server, $posts, WP_Query $query ) {
		if ( null !== $posts || ! WP_Query_Functions::wp_is_random_content_query( $request_server, $query ) || ! is_string( $query->request ) ) {
			return $posts;
		}

		// The placeholder escape string is unique to each request, see wpdb::placeholder_escape().
		$request       = $wpdb->remove_placeholder_escape( $query->request );
		$sample_ids    = $query->get( 'random_sample_ids' );
		$sample_clause = is_array( $sample_ids ) && $sample_ids ? WP_Query_Functions::_wp_random_content_sample_clause( $wpdb, $sample_ids ) : '';

		/*
		 * The random post IDs can only be replaced, to look up other IDs or to select the
		 * pool, if another callback has not modified their clause.
		 */
		$can_resample = '' !== $sample_clause && 1 === substr_count( $request, $sample_clause );
		$cache_key    = $can_resample ? 'pool:' . md5( str_replace( $sample_clause, '', $request ) ) : '';
		$post_types   = (array) $query->get( 'post_type' );

		/**
		 * Selects a random eligible post from post IDs.
		 *
		 * @param array<int|string> $post_ids Post IDs.
		 * @return WP_Post|null The selected post, or null if none of the posts are eligible.
		 */
		$select_post = static function ( array $post_ids ) use ( $post_types ): ?WP_Post {
			shuffle( $post_ids );

			foreach ( $post_ids as $post_id ) {
				$post = WP_Post_Functions::get_post( (int) $post_id );

				if (
					$post instanceof WP_Post
					&& 'publish' === $post->post_status
					&& '' === $post->post_password
					&& in_array( $post->post_type, $post_types, true )
				) {
					return $post;
				}
			}

			return null;
		};

		// The pool selected by an earlier request, once it is more than 10 minutes old.
		$stale_pool = null;

		if ( $can_resample ) {
			$cached = wp_cache_get( $cache_key, 'random-content' );

			if ( is_array( $cached ) && isset( $cached['post_ids'], $cached['expires'] ) && is_array( $cached['post_ids'] ) ) {
				if ( $cached['expires'] > time() ) {
					// The archive had no eligible posts when the pool was selected.
					if ( array() === $cached['post_ids'] ) {
						return array();
					}

					$post = $select_post( $cached['post_ids'] );

					if ( null !== $post ) {
						return array( $post );
					}
				} else {
					$stale_pool = $cached['post_ids'];
				}
			}
		}

		// Look up random post IDs until one of them is an eligible post.
		for ( $attempt = 1; $attempt <= 3; $attempt++ ) {
			if ( $attempt > 1 ) {
				$request = str_replace(
					$sample_clause,
					WP_Query_Functions::_wp_random_content_sample_clause( $wpdb, WP_Query_Functions::wp_get_random_content_sample_ids( $wpdb ) ),
					$wpdb->remove_placeholder_escape( $query->request )
				);
			}

			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- The request is prepared by WP_Query::get_posts().
			$post = $select_post( $wpdb->get_col( $request ) );

			if ( null !== $post ) {
				return array( $post );
			}

			if ( ! $can_resample ) {
				return array();
			}
		}

		/*
		 * Eligible posts are sparse among the post IDs, so select a pool of them.
		 *
		 * Only one request selects the pool at a time. While it does, other requests select
		 * from the previous pool, if there is one, rather than each reading every eligible
		 * post. wp_cache_add() only stores the lock if another request does not hold it.
		 */
		$lock_key = $cache_key . ':lock';
		$has_lock = wp_cache_add( $lock_key, 1, 'random-content', MINUTE_IN_SECONDS );

		if ( ! $has_lock && null !== $stale_pool ) {
			$post = $select_post( $stale_pool );

			if ( null !== $post ) {
				return array( $post );
			}

			if ( array() === $stale_pool ) {
				return array();
			}
		}

		$request = str_replace( $sample_clause, '1=1', $wpdb->remove_placeholder_escape( $query->request ) );

		/*
		 * The post password is not indexed, so excluding password protected posts in SQL
		 * requires the database to read the full row of every eligible post. They are
		 * excluded when the post is selected from the pool instead, which allows the pool
		 * to be selected from an index.
		 */
		$password_clause = " AND {$wpdb->posts}.post_password = ''";

		if ( 1 === substr_count( $request, $password_clause ) ) {
			$request = str_replace( $password_clause, '', $request );
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- The request is prepared by WP_Query::get_posts().
		$pool = array_map( 'intval', $wpdb->get_col( $request . ' ORDER BY RAND() LIMIT 1000' ) );
		$post = $select_post( $pool );

		/*
		 * A pool of fewer than 1,000 posts is the whole archive. If none of its posts are
		 * eligible, as they are all password protected, the archive has no eligible posts.
		 */
		if ( null === $post && count( $pool ) < 1000 ) {
			$pool = array();
		}

		/*
		 * The pool is used for 10 minutes. It is stored for an hour, so that requests can
		 * select from it while the next pool is being selected.
		 */
		wp_cache_set(
			$cache_key,
			array(
				'post_ids' => $pool,
				'expires'  => time() + 10 * MINUTE_IN_SECONDS,
			),
			'random-content',
			HOUR_IN_SECONDS
		);

		if ( $has_lock ) {
			wp_cache_delete( $lock_key, 'random-content' );
		}

		return null === $post ? array() : array( $post );
	}

	/** @see wp_random_content_redirect() */
	public static function wp_random_content_redirect( &$wp_the_query, &$request_server ): void {
		if (
			! $wp_the_query instanceof WP_Query
			|| ! WP_Query_Functions::wp_is_random_content_query( $request_server, $wp_the_query )
			|| ! $wp_the_query->post instanceof WP_Post
		) {
			return;
		}

		WP_Functions_Functions::nocache_headers();

		if ( ! headers_sent() ) {
			header( 'X-Robots-Tag: noindex, follow' );
		}

		$location = WP_Link_Template_Functions::get_permalink( $wp_the_query->post );

		wp_redirect( $location, 302 );
		exit;
	}

	/** @see wp_random_content_flush_rewrite_rules_for_post() */
	public static function wp_random_content_flush_rewrite_rules_for_post( &$wp_rewrite, $post_id, $post = null, $update = false, $post_before = null ): void {
		// Only look up a real ID: get_post() falls back to the global post for an empty value.
		if ( null === $post && (int) $post_id > 0 ) {
			$post = WP_Post_Functions::get_post( (int) $post_id );
		}

		if ( ! $post instanceof WP_Post ) {
			WP_Functions_Functions::_doing_it_wrong(
				'wp_random_content_flush_rewrite_rules_for_post',
				sprintf(
					/* translators: 1: $post, 2: WP_Post */
					__( 'The %1$s argument must be a %2$s object.' ),
					'<code>$post</code>',
					'<code>WP_Post</code>'
				),
				'7.2.0'
			);
			return;
		}

		$posts = array( $post );

		// Only wp_after_insert_post passes the previous post object, which matters when it was renamed or moved.
		if ( 'wp_after_insert_post' === WP_Plugin_Functions::current_action() ) {
			if ( $post_before instanceof WP_Post ) {
				$posts[] = $post_before;
			} elseif ( null !== $post_before ) {
				WP_Functions_Functions::_doing_it_wrong(
					'wp_random_content_flush_rewrite_rules_for_post',
					sprintf(
						/* translators: 1: $post_before, 2: WP_Post */
						__( 'The %1$s argument must be a %2$s object or null.' ),
						'<code>$post_before</code>',
						'<code>WP_Post</code>'
					),
					'7.2.0'
				);
			}
		}

		if ( ! $wp_rewrite->using_permalinks() || ! WP_Query_Functions::wp_is_random_content_redirect_enabled() ) {
			return;
		}

		foreach ( $posts as $page ) {
			if (
				$wp_rewrite->get_random_base() === $page->post_name
				&& (
					( 'page' === $page->post_type && 0 === (int) $page->post_parent )
					|| ( 'post' === $page->post_type && $wp_rewrite->post_permalinks_share_random_base() )
				)
			) {
				\flush_rewrite_rules( false );
				return;
			}
		}
	}

	/** Registers the public functions declared by query.php. */
	public static function register_legacy_functions(): void {
		static $registered = false;

		if ( $registered ) {
			return;
		}

		$registered = true;

		/**
		 * Retrieves the value of a query variable in the WP_Query class.
		 *
		 * @since 1.5.0
		 * @since 3.9.0 The `$default_value` argument was introduced.
		 *
		 * @global WP_Query $wp_query WordPress Query object.
		 *
		 * @param string $query_var     The variable key to retrieve.
		 * @param mixed  $default_value Optional. Value to return if the query variable is not set.
		 *                              Default empty string.
		 * @return mixed Contents of the query variable.
		 */
		function get_query_var( $query_var, $default_value = '' ) {
			global $wp_query;

			return WP_Query_Functions::get_query_var( $wp_query, $query_var, $default_value );
		}

		/**
		 * Retrieves the currently queried object.
		 *
		 * Wrapper for WP_Query::get_queried_object().
		 *
		 * @since 3.1.0
		 *
		 * @global WP_Query $wp_query WordPress Query object.
		 *
		 * @return WP_Term|WP_Post_Type|WP_Post|WP_User|null The queried object.
		 */
		function get_queried_object() {
			global $wp_query;

			return WP_Query_Functions::get_queried_object( $wp_query );
		}

		/**
		 * Retrieves the ID of the currently queried object.
		 *
		 * Wrapper for WP_Query::get_queried_object_id().
		 *
		 * @since 3.1.0
		 *
		 * @global WP_Query $wp_query WordPress Query object.
		 *
		 * @return int ID of the queried object.
		 */
		function get_queried_object_id() {
			global $wp_query;

			return WP_Query_Functions::get_queried_object_id( $wp_query );
		}

		/**
		 * Sets the value of a query variable in the WP_Query class.
		 *
		 * @since 2.2.0
		 *
		 * @global WP_Query $wp_query WordPress Query object.
		 *
		 * @param string $query_var Query variable key.
		 * @param mixed  $value     Query variable value.
		 */
		function set_query_var( $query_var, $value ) {
			global $wp_query;

			return WP_Query_Functions::set_query_var( $wp_query, $query_var, $value );
		}

		/**
		 * Sets up The Loop with query parameters.
		 *
		 * Note: This function will completely override the main query and isn't intended for use
		 * by plugins or themes. Its overly-simplistic approach to modifying the main query can be
		 * problematic and should be avoided wherever possible. In most cases, there are better,
		 * more performant options for modifying the main query such as via the {@see 'pre_get_posts'}
		 * action within WP_Query.
		 *
		 * This must not be used within the WordPress Loop.
		 *
		 * @since 1.5.0
		 *
		 * @global WP_Query $wp_query WordPress Query object.
		 *
		 * @param array|string $query Array or string of WP_Query arguments.
		 * @return WP_Post[]|int[] Array of post objects or post IDs.
		 */
		function query_posts( $query ) {
			global $wp_query;

			return WP_Query_Functions::query_posts( $wp_query, $query );
		}

		/**
		 * Destroys the previous query and sets up a new query.
		 *
		 * This should be used after query_posts() and before another query_posts().
		 * This will remove obscure bugs that occur when the previous WP_Query object
		 * is not destroyed properly before another is set up.
		 *
		 * @since 2.3.0
		 *
		 * @global WP_Query $wp_query     WordPress Query object.
		 * @global WP_Query $wp_the_query Copy of the global WP_Query instance created during wp_reset_query().
		 */
		function wp_reset_query() {
			global $wp_query, $wp_the_query;

			return WP_Query_Functions::wp_reset_query( $wp_query, $wp_the_query, $wp_query );
		}

		/**
		 * After looping through a separate query, this function restores
		 * the $post global to the current post in the main query.
		 *
		 * @since 3.0.0
		 *
		 * @global WP_Query $wp_query WordPress Query object.
		 */
		function wp_reset_postdata() {
			global $wp_query;

			return WP_Query_Functions::wp_reset_postdata( $wp_query );
		}

		/**
		 * Determines whether the query is for an existing archive page.
		 *
		 * Archive pages include category, tag, author, date, custom post type,
		 * and custom taxonomy based archives.
		 *
		 * For more information on this and similar theme functions, check out
		 * the {@link https://developer.wordpress.org/themes/basics/conditional-tags/
		 * Conditional Tags} article in the Theme Developer Handbook.
		 *
		 * @since 1.5.0
		 *
		 * @see is_category()
		 * @see is_tag()
		 * @see is_author()
		 * @see is_date()
		 * @see is_post_type_archive()
		 * @see is_tax()
		 * @global WP_Query $wp_query WordPress Query object.
		 *
		 * @return bool Whether the query is for an existing archive page.
		 */
		function is_archive() {
			global $wp_query;

			return WP_Query_Functions::is_archive( $wp_query );
		}

		/**
		 * Determines whether the query is for an existing post type archive page.
		 *
		 * For more information on this and similar theme functions, check out
		 * the {@link https://developer.wordpress.org/themes/basics/conditional-tags/
		 * Conditional Tags} article in the Theme Developer Handbook.
		 *
		 * @since 3.1.0
		 *
		 * @global WP_Query $wp_query WordPress Query object.
		 *
		 * @param string|string[] $post_types Optional. Post type or array of posts types
		 *                                    to check against. Default empty.
		 * @return bool Whether the query is for an existing post type archive page.
		 */
		function is_post_type_archive( $post_types = '' ) {
			global $wp_query;

			return WP_Query_Functions::is_post_type_archive( $wp_query, $post_types );
		}

		/**
		 * Determines whether the query is for an existing attachment page.
		 *
		 * For more information on this and similar theme functions, check out
		 * the {@link https://developer.wordpress.org/themes/basics/conditional-tags/
		 * Conditional Tags} article in the Theme Developer Handbook.
		 *
		 * @since 2.0.0
		 *
		 * @global WP_Query $wp_query WordPress Query object.
		 *
		 * @param int|string|int[]|string[] $attachment Optional. Attachment ID, title, slug, or array of such
		 *                                              to check against. Default empty.
		 * @return bool Whether the query is for an existing attachment page.
		 */
		function is_attachment( $attachment = '' ) {
			global $wp_query;

			return WP_Query_Functions::is_attachment( $wp_query, $attachment );
		}

		/**
		 * Determines whether the query is for an existing author archive page.
		 *
		 * If the $author parameter is specified, this function will additionally
		 * check if the query is for one of the authors specified.
		 *
		 * For more information on this and similar theme functions, check out
		 * the {@link https://developer.wordpress.org/themes/basics/conditional-tags/
		 * Conditional Tags} article in the Theme Developer Handbook.
		 *
		 * @since 1.5.0
		 *
		 * @global WP_Query $wp_query WordPress Query object.
		 *
		 * @param int|string|int[]|string[] $author Optional. User ID, nickname, nicename, or array of such
		 *                                          to check against. Default empty.
		 * @return bool Whether the query is for an existing author archive page.
		 */
		function is_author( $author = '' ) {
			global $wp_query;

			return WP_Query_Functions::is_author( $wp_query, $author );
		}

		/**
		 * Determines whether the query is for an existing category archive page.
		 *
		 * If the $category parameter is specified, this function will additionally
		 * check if the query is for one of the categories specified.
		 *
		 * For more information on this and similar theme functions, check out
		 * the {@link https://developer.wordpress.org/themes/basics/conditional-tags/
		 * Conditional Tags} article in the Theme Developer Handbook.
		 *
		 * @since 1.5.0
		 *
		 * @global WP_Query $wp_query WordPress Query object.
		 *
		 * @param int|string|int[]|string[] $category Optional. Category ID, name, slug, or array of such
		 *                                            to check against. Default empty.
		 * @return bool Whether the query is for an existing category archive page.
		 */
		function is_category( $category = '' ) {
			global $wp_query;

			return WP_Query_Functions::is_category( $wp_query, $category );
		}

		/**
		 * Determines whether the query is for an existing tag archive page.
		 *
		 * If the $tag parameter is specified, this function will additionally
		 * check if the query is for one of the tags specified.
		 *
		 * For more information on this and similar theme functions, check out
		 * the {@link https://developer.wordpress.org/themes/basics/conditional-tags/
		 * Conditional Tags} article in the Theme Developer Handbook.
		 *
		 * @since 2.3.0
		 *
		 * @global WP_Query $wp_query WordPress Query object.
		 *
		 * @param int|string|int[]|string[] $tag Optional. Tag ID, name, slug, or array of such
		 *                                       to check against. Default empty.
		 * @return bool Whether the query is for an existing tag archive page.
		 */
		function is_tag( $tag = '' ) {
			global $wp_query;

			return WP_Query_Functions::is_tag( $wp_query, $tag );
		}

		/**
		 * Determines whether the query is for an existing custom taxonomy archive page.
		 *
		 * If the $taxonomy parameter is specified, this function will additionally
		 * check if the query is for that specific $taxonomy.
		 *
		 * If the $term parameter is specified in addition to the $taxonomy parameter,
		 * this function will additionally check if the query is for one of the terms
		 * specified.
		 *
		 * For more information on this and similar theme functions, check out
		 * the {@link https://developer.wordpress.org/themes/basics/conditional-tags/
		 * Conditional Tags} article in the Theme Developer Handbook.
		 *
		 * @since 2.5.0
		 *
		 * @global WP_Query $wp_query WordPress Query object.
		 *
		 * @param string|string[]           $taxonomy Optional. Taxonomy slug or slugs to check against.
		 *                                            Default empty.
		 * @param int|string|int[]|string[] $term     Optional. Term ID, name, slug, or array of such
		 *                                            to check against. Default empty.
		 * @return bool Whether the query is for an existing custom taxonomy archive page.
		 *              True for custom taxonomy archive pages, false for built-in taxonomies
		 *              (category and tag archives).
		 */
		function is_tax( $taxonomy = '', $term = '' ) {
			global $wp_query;

			return WP_Query_Functions::is_tax( $wp_query, $taxonomy, $term );
		}

		/**
		 * Determines whether the query is for an existing date archive.
		 *
		 * For more information on this and similar theme functions, check out
		 * the {@link https://developer.wordpress.org/themes/basics/conditional-tags/
		 * Conditional Tags} article in the Theme Developer Handbook.
		 *
		 * @since 1.5.0
		 *
		 * @global WP_Query $wp_query WordPress Query object.
		 *
		 * @return bool Whether the query is for an existing date archive.
		 */
		function is_date() {
			global $wp_query;

			return WP_Query_Functions::is_date( $wp_query );
		}

		/**
		 * Determines whether the query is for an existing day archive.
		 *
		 * A conditional check to test whether the page is a date-based archive page displaying posts for the current day.
		 *
		 * For more information on this and similar theme functions, check out
		 * the {@link https://developer.wordpress.org/themes/basics/conditional-tags/
		 * Conditional Tags} article in the Theme Developer Handbook.
		 *
		 * @since 1.5.0
		 *
		 * @global WP_Query $wp_query WordPress Query object.
		 *
		 * @return bool Whether the query is for an existing day archive.
		 */
		function is_day() {
			global $wp_query;

			return WP_Query_Functions::is_day( $wp_query );
		}

		/**
		 * Determines whether the query is for a feed.
		 *
		 * For more information on this and similar theme functions, check out
		 * the {@link https://developer.wordpress.org/themes/basics/conditional-tags/
		 * Conditional Tags} article in the Theme Developer Handbook.
		 *
		 * @since 1.5.0
		 *
		 * @global WP_Query $wp_query WordPress Query object.
		 *
		 * @param string|string[] $feeds Optional. Feed type or array of feed types
		 *                                         to check against. Default empty.
		 * @return bool Whether the query is for a feed.
		 */
		function is_feed( $feeds = '' ) {
			global $wp_query;

			return WP_Query_Functions::is_feed( $wp_query, $feeds );
		}

		/**
		 * Is the query for a comments feed?
		 *
		 * @since 3.0.0
		 *
		 * @global WP_Query $wp_query WordPress Query object.
		 *
		 * @return bool Whether the query is for a comments feed.
		 */
		function is_comment_feed() {
			global $wp_query;

			return WP_Query_Functions::is_comment_feed( $wp_query );
		}

		/**
		 * Determines whether the query is for the front page of the site.
		 *
		 * This is for what is displayed at your site's main URL.
		 *
		 * Depends on the site's "Front page displays" Reading Settings 'show_on_front' and 'page_on_front'.
		 *
		 * If you set a static page for the front page of your site, this function will return
		 * true when viewing that page.
		 *
		 * Otherwise the same as {@see is_home()}.
		 *
		 * For more information on this and similar theme functions, check out
		 * the {@link https://developer.wordpress.org/themes/basics/conditional-tags/
		 * Conditional Tags} article in the Theme Developer Handbook.
		 *
		 * @since 2.5.0
		 *
		 * @global WP_Query $wp_query WordPress Query object.
		 *
		 * @return bool Whether the query is for the front page of the site.
		 */
		function is_front_page() {
			global $wp_query;

			return WP_Query_Functions::is_front_page( $wp_query );
		}

		/**
		 * Determines whether the query is for the blog homepage.
		 *
		 * The blog homepage is the page that shows the time-based blog content of the site.
		 *
		 * is_home() is dependent on the site's "Front page displays" Reading Settings 'show_on_front'
		 * and 'page_for_posts'.
		 *
		 * If a static page is set for the front page of the site, this function will return true only
		 * on the page you set as the "Posts page".
		 *
		 * For more information on this and similar theme functions, check out
		 * the {@link https://developer.wordpress.org/themes/basics/conditional-tags/
		 * Conditional Tags} article in the Theme Developer Handbook.
		 *
		 * @since 1.5.0
		 *
		 * @see is_front_page()
		 * @global WP_Query $wp_query WordPress Query object.
		 *
		 * @return bool Whether the query is for the blog homepage.
		 */
		function is_home() {
			global $wp_query;

			return WP_Query_Functions::is_home( $wp_query );
		}

		/**
		 * Determines whether the query is for the Privacy Policy page.
		 *
		 * The Privacy Policy page is the page that shows the Privacy Policy content of the site.
		 *
		 * is_privacy_policy() is dependent on the site's "Change your Privacy Policy page" Privacy Settings 'wp_page_for_privacy_policy'.
		 *
		 * This function will return true only on the page you set as the "Privacy Policy page".
		 *
		 * For more information on this and similar theme functions, check out
		 * the {@link https://developer.wordpress.org/themes/basics/conditional-tags/
		 * Conditional Tags} article in the Theme Developer Handbook.
		 *
		 * @since 5.2.0
		 *
		 * @global WP_Query $wp_query WordPress Query object.
		 *
		 * @return bool Whether the query is for the Privacy Policy page.
		 */
		function is_privacy_policy() {
			global $wp_query;

			return WP_Query_Functions::is_privacy_policy( $wp_query );
		}

		/**
		 * Determines whether the query is for an existing month archive.
		 *
		 * For more information on this and similar theme functions, check out
		 * the {@link https://developer.wordpress.org/themes/basics/conditional-tags/
		 * Conditional Tags} article in the Theme Developer Handbook.
		 *
		 * @since 1.5.0
		 *
		 * @global WP_Query $wp_query WordPress Query object.
		 *
		 * @return bool Whether the query is for an existing month archive.
		 */
		function is_month() {
			global $wp_query;

			return WP_Query_Functions::is_month( $wp_query );
		}

		/**
		 * Determines whether the query is for an existing single page.
		 *
		 * If the $page parameter is specified, this function will additionally
		 * check if the query is for one of the pages specified.
		 *
		 * For more information on this and similar theme functions, check out
		 * the {@link https://developer.wordpress.org/themes/basics/conditional-tags/
		 * Conditional Tags} article in the Theme Developer Handbook.
		 *
		 * @since 1.5.0
		 *
		 * @see is_single()
		 * @see is_singular()
		 * @global WP_Query $wp_query WordPress Query object.
		 *
		 * @param int|string|int[]|string[] $page Optional. Page ID, title, slug, or array of such
		 *                                        to check against. Default empty.
		 * @return bool Whether the query is for an existing single page.
		 */
		function is_page( $page = '' ) {
			global $wp_query;

			return WP_Query_Functions::is_page( $wp_query, $page );
		}

		/**
		 * Determines whether the query is for a paged result and not for the first page.
		 *
		 * For more information on this and similar theme functions, check out
		 * the {@link https://developer.wordpress.org/themes/basics/conditional-tags/
		 * Conditional Tags} article in the Theme Developer Handbook.
		 *
		 * @since 1.5.0
		 *
		 * @global WP_Query $wp_query WordPress Query object.
		 *
		 * @return bool Whether the query is for a paged result.
		 */
		function is_paged() {
			global $wp_query;

			return WP_Query_Functions::is_paged( $wp_query );
		}

		/**
		 * Determines whether the query is for a post or page preview.
		 *
		 * For more information on this and similar theme functions, check out
		 * the {@link https://developer.wordpress.org/themes/basics/conditional-tags/
		 * Conditional Tags} article in the Theme Developer Handbook.
		 *
		 * @since 2.0.0
		 *
		 * @global WP_Query $wp_query WordPress Query object.
		 *
		 * @return bool Whether the query is for a post or page preview.
		 */
		function is_preview() {
			global $wp_query;

			return WP_Query_Functions::is_preview( $wp_query );
		}

		/**
		 * Is the query for the robots.txt file?
		 *
		 * @since 2.1.0
		 *
		 * @global WP_Query $wp_query WordPress Query object.
		 *
		 * @return bool Whether the query is for the robots.txt file.
		 */
		function is_robots() {
			global $wp_query;

			return WP_Query_Functions::is_robots( $wp_query );
		}

		/**
		 * Is the query for the favicon.ico file?
		 *
		 * @since 5.4.0
		 *
		 * @global WP_Query $wp_query WordPress Query object.
		 *
		 * @return bool Whether the query is for the favicon.ico file.
		 */
		function is_favicon() {
			global $wp_query;

			return WP_Query_Functions::is_favicon( $wp_query );
		}

		/**
		 * Is the query for a sitemap?
		 *
		 * @since 7.1.0
		 *
		 * @global WP_Query $wp_query WordPress Query object.
		 *
		 * @return bool Whether the query is for a sitemap.
		 */
		function is_sitemap(): bool {
			global $wp_query;

			return WP_Query_Functions::is_sitemap( $wp_query );
		}

		/**
		 * Determines whether the query is for random content.
		 *
		 * True for a blog home or archive request that includes the `random` query variable,
		 * for example `example.com/random/` or `example.com/random/category/news/`. Search,
		 * feed, trackback, robots.txt, favicon and sitemap requests are never for random content.
		 *
		 * @since 7.2.0
		 *
		 * @see wp_is_random_content_query()
		 * @global WP_Query $wp_query WordPress Query object.
		 *
		 * @return bool Whether the query is for random content.
		 */
		function is_random(): bool {
			global $wp_query;

			return WP_Query_Functions::is_random( $wp_query );
		}

		/**
		 * Determines whether the query is for a search.
		 *
		 * For more information on this and similar theme functions, check out
		 * the {@link https://developer.wordpress.org/themes/basics/conditional-tags/
		 * Conditional Tags} article in the Theme Developer Handbook.
		 *
		 * @since 1.5.0
		 *
		 * @global WP_Query $wp_query WordPress Query object.
		 *
		 * @return bool Whether the query is for a search.
		 */
		function is_search() {
			global $wp_query;

			return WP_Query_Functions::is_search( $wp_query );
		}

		/**
		 * Determines whether the query is for an existing single post.
		 *
		 * Works for any post type, except attachments and pages
		 *
		 * If the $post parameter is specified, this function will additionally
		 * check if the query is for one of the Posts specified.
		 *
		 * For more information on this and similar theme functions, check out
		 * the {@link https://developer.wordpress.org/themes/basics/conditional-tags/
		 * Conditional Tags} article in the Theme Developer Handbook.
		 *
		 * @since 1.5.0
		 *
		 * @see is_page()
		 * @see is_singular()
		 * @global WP_Query $wp_query WordPress Query object.
		 *
		 * @param int|string|int[]|string[] $post Optional. Post ID, title, slug, or array of such
		 *                                        to check against. Default empty.
		 * @return bool Whether the query is for an existing single post.
		 */
		function is_single( $post = '' ) {
			global $wp_query;

			return WP_Query_Functions::is_single( $wp_query, $post );
		}

		/**
		 * Determines whether the query is for an existing single post of any post type
		 * (post, attachment, page, custom post types).
		 *
		 * If the $post_types parameter is specified, this function will additionally
		 * check if the query is for one of the Posts Types specified.
		 *
		 * For more information on this and similar theme functions, check out
		 * the {@link https://developer.wordpress.org/themes/basics/conditional-tags/
		 * Conditional Tags} article in the Theme Developer Handbook.
		 *
		 * @since 1.5.0
		 *
		 * @see is_page()
		 * @see is_single()
		 * @global WP_Query $wp_query WordPress Query object.
		 *
		 * @param string|string[] $post_types Optional. Post type or array of post types
		 *                                    to check against. Default empty.
		 * @return bool Whether the query is for an existing single post
		 *              or any of the given post types.
		 */
		function is_singular( $post_types = '' ) {
			global $wp_query;

			return WP_Query_Functions::is_singular( $wp_query, $post_types );
		}

		/**
		 * Determines whether the query is for a specific time.
		 *
		 * For more information on this and similar theme functions, check out
		 * the {@link https://developer.wordpress.org/themes/basics/conditional-tags/
		 * Conditional Tags} article in the Theme Developer Handbook.
		 *
		 * @since 1.5.0
		 *
		 * @global WP_Query $wp_query WordPress Query object.
		 *
		 * @return bool Whether the query is for a specific time.
		 */
		function is_time() {
			global $wp_query;

			return WP_Query_Functions::is_time( $wp_query );
		}

		/**
		 * Determines whether the query is for a trackback endpoint call.
		 *
		 * For more information on this and similar theme functions, check out
		 * the {@link https://developer.wordpress.org/themes/basics/conditional-tags/
		 * Conditional Tags} article in the Theme Developer Handbook.
		 *
		 * @since 1.5.0
		 *
		 * @global WP_Query $wp_query WordPress Query object.
		 *
		 * @return bool Whether the query is for a trackback endpoint call.
		 */
		function is_trackback() {
			global $wp_query;

			return WP_Query_Functions::is_trackback( $wp_query );
		}

		/**
		 * Determines whether the query is for an existing year archive.
		 *
		 * For more information on this and similar theme functions, check out
		 * the {@link https://developer.wordpress.org/themes/basics/conditional-tags/
		 * Conditional Tags} article in the Theme Developer Handbook.
		 *
		 * @since 1.5.0
		 *
		 * @global WP_Query $wp_query WordPress Query object.
		 *
		 * @return bool Whether the query is for an existing year archive.
		 */
		function is_year() {
			global $wp_query;

			return WP_Query_Functions::is_year( $wp_query );
		}

		/**
		 * Determines whether the query has resulted in a 404 (returns no results).
		 *
		 * For more information on this and similar theme functions, check out
		 * the {@link https://developer.wordpress.org/themes/basics/conditional-tags/
		 * Conditional Tags} article in the Theme Developer Handbook.
		 *
		 * @since 1.5.0
		 *
		 * @global WP_Query $wp_query WordPress Query object.
		 *
		 * @return bool Whether the query is a 404 error.
		 */
		function is_404() {
			global $wp_query;

			return WP_Query_Functions::is_404( $wp_query );
		}

		/**
		 * Is the query for an embedded post?
		 *
		 * @since 4.4.0
		 *
		 * @global WP_Query $wp_query WordPress Query object.
		 *
		 * @return bool Whether the query is for an embedded post.
		 */
		function is_embed() {
			global $wp_query;

			return WP_Query_Functions::is_embed( $wp_query );
		}

		/**
		 * Determines whether the query is the main query.
		 *
		 * For more information on this and similar theme functions, check out
		 * the {@link https://developer.wordpress.org/themes/basics/conditional-tags/
		 * Conditional Tags} article in the Theme Developer Handbook.
		 *
		 * @since 3.3.0
		 *
		 * @global WP_Query $wp_query WordPress Query object.
		 *
		 * @return bool Whether the query is the main query.
		 */
		function is_main_query() {
			global $wp_query;

			return WP_Query_Functions::is_main_query( $wp_query );
		}

		/**
		 * Determines whether current WordPress query has posts to loop over.
		 *
		 * @since 1.5.0
		 *
		 * @global WP_Query $wp_query WordPress Query object.
		 *
		 * @phpstan-impure
		 *
		 * @return bool True if posts are available, false if end of the loop.
		 */
		function have_posts() {
			global $wp_query;

			return WP_Query_Functions::have_posts( $wp_query );
		}

		/**
		 * Determines whether the caller is in the Loop.
		 *
		 * For more information on this and similar theme functions, check out
		 * the {@link https://developer.wordpress.org/themes/basics/conditional-tags/
		 * Conditional Tags} article in the Theme Developer Handbook.
		 *
		 * @since 2.0.0
		 *
		 * @global WP_Query $wp_query WordPress Query object.
		 *
		 * @return bool True if caller is within loop, false if loop hasn't started or ended.
		 */
		function in_the_loop() {
			global $wp_query;

			return WP_Query_Functions::in_the_loop( $wp_query );
		}

		/**
		 * Rewind the loop posts.
		 *
		 * @since 1.5.0
		 *
		 * @global WP_Query $wp_query WordPress Query object.
		 */
		function rewind_posts() {
			global $wp_query;

			return WP_Query_Functions::rewind_posts( $wp_query );
		}

		/**
		 * Iterate the post index in the loop.
		 *
		 * @since 1.5.0
		 *
		 * @global WP_Query $wp_query WordPress Query object.
		 */
		function the_post() {
			global $wp_query;

			return WP_Query_Functions::the_post( $wp_query );
		}

		/**
		 * Determines whether current WordPress query has comments to loop over.
		 *
		 * @since 2.2.0
		 *
		 * @global WP_Query $wp_query WordPress Query object.
		 *
		 * @phpstan-impure
		 *
		 * @return bool True if comments are available, false if no more comments.
		 */
		function have_comments() {
			global $wp_query;

			return WP_Query_Functions::have_comments( $wp_query );
		}

		/**
		 * Iterate comment index in the comment loop.
		 *
		 * @since 2.2.0
		 *
		 * @global WP_Query $wp_query WordPress Query object.
		 */
		function the_comment() {
			global $wp_query;

			return WP_Query_Functions::the_comment( $wp_query );
		}

		/**
		 * Redirect old slugs to the correct permalink.
		 *
		 * Attempts to find the current slug from the past slugs.
		 *
		 * @since 2.1.0
		 */
		function wp_old_slug_redirect() {
			return WP_Query_Functions::wp_old_slug_redirect();
		}

		/**
		 * Find the post ID for redirecting an old slug.
		 *
		 * @since 4.9.3
		 * @access private
		 *
		 * @see wp_old_slug_redirect()
		 * @global wpdb $wpdb WordPress database abstraction object.
		 *
		 * @param string $post_type The current post type based on the query vars.
		 * @return int The Post ID.
		 */
		function _find_post_by_old_slug( $post_type ) {
			global $wpdb, $wp_query;

			return WP_Query_Functions::_find_post_by_old_slug( $wpdb, $wp_query, $post_type );
		}

		/**
		 * Find the post ID for redirecting an old date.
		 *
		 * @since 4.9.3
		 * @access private
		 *
		 * @see wp_old_slug_redirect()
		 * @global wpdb $wpdb WordPress database abstraction object.
		 *
		 * @param string $post_type The current post type based on the query vars.
		 * @return int The Post ID.
		 */
		function _find_post_by_old_date( $post_type ) {
			global $wpdb, $wp_query;

			return WP_Query_Functions::_find_post_by_old_date( $wpdb, $wp_query, $post_type );
		}

		/**
		 * Determines whether random content redirects are enabled.
		 *
		 * @since 7.2.0
		 *
		 * @return bool True if random content redirects are enabled, false otherwise.
		 */
		function wp_is_random_content_redirect_enabled(): bool {
			return WP_Query_Functions::wp_is_random_content_redirect_enabled();
		}

		/**
		 * Determines whether a query is a request for random content.
		 *
		 * A random content request is a front end, main query for the blog home or an archive
		 * that includes the `random` query variable and at least one `randomable` post type.
		 * For example `example.com/random/` or `example.com/random/category/news/`.
		 *
		 * Singular (including embeds), search, feed, trackback, robots.txt, favicon and sitemap
		 * requests are never random content requests, nor are requests using an HTTP method
		 * other than GET or HEAD. Search
		 * requests are excluded as selecting a random post from search results would run an
		 * uncacheable search query that orders every matching post randomly. Search requests
		 * that include the `random` query variable are redirected to the search results
		 * by {@see WP::handle_random()}.
		 *
		 * @since 7.2.0
		 *
		 * @param WP_Query $query The query to check.
		 * @return bool True if the query is a request for random content, false otherwise.
		 */
		function wp_is_random_content_query( WP_Query $query ): bool {
			return WP_Query_Functions::wp_is_random_content_query( $_SERVER, $query );
		}

		/**
		 * Retrieves the post types eligible for selection by a random content request.
		 *
		 * These are the post types the query would otherwise return, limited to those
		 * registered as `randomable`.
		 *
		 * @since 7.2.0
		 *
		 * @see register_post_type()
		 *
		 * @param WP_Query $query The query to retrieve the post types for.
		 * @return string[] Post type names eligible for random selection.
		 *
		 * @phpstan-return list<string>
		 */
		function wp_get_random_content_post_types( WP_Query $query ): array {
			return WP_Query_Functions::wp_get_random_content_post_types( $query );
		}

		/**
		 * Limits the main query to posts eligible for random content requests.
		 *
		 * The main query is used to select the random post so the request runs the same
		 * query, and the same filters, as the archive it is randomizing. As such, callbacks
		 * on the {@see 'pre_get_posts'} action may modify the posts eligible for selection,
		 * for example to limit the post types or exclude a category:
		 *
		 *     add_action(
		 *         'pre_get_posts',
		 *         static function ( WP_Query $query ) {
		 *             if ( wp_is_random_content_query( $query ) ) {
		 *                 $query->set( 'category__not_in', array( 1 ) );
		 *             }
		 *         }
		 *     );
		 *
		 * Only randomable post types and published posts without a password are eligible.
		 * The number and order of posts are enforced by {@see wp_random_content_post_limits()} and
		 * {@see wp_random_content_posts_orderby()}, so callbacks modifying them on archives do not
		 * affect the selection.
		 *
		 * The random post IDs the post is selected from are stored in the `random_sample_ids`
		 * query variable, see {@see wp_get_random_content_sample_ids()}.
		 *
		 * Added to the {@see 'pre_get_posts'} action by {@see WP::handle_random()} while the
		 * random content query runs, so it runs after other callbacks.
		 *
		 * @since 7.2.0
		 *
		 * @param WP_Query $query The WP_Query instance (passed by reference).
		 */
		function wp_random_content_pre_get_posts( $query ): void {
			WP_Query_Functions::wp_random_content_pre_get_posts( $query );
		}

		/**
		 * Retrieves random post IDs for the random content query to select a post from.
		 *
		 * Sorting posts randomly requires the database to read every eligible post. Instead,
		 * the random content query looks up 50 random post IDs, each by the primary key, and
		 * selects one of those that is an eligible post. The cost of the lookup does not
		 * depend on the number of posts, and as every post ID is equally likely to be looked
		 * up, every eligible post is equally likely to be selected. This is the case whether
		 * or not there are gaps between the IDs of posts.
		 *
		 * The IDs are between 1 and the highest post ID, which is stored in the object cache
		 * for 10 minutes. If there are no more than 50 post IDs, all of them are returned.
		 *
		 * @since 7.2.0
		 *
		 * @global wpdb $wpdb WordPress database abstraction object.
		 *
		 * @return int[] Up to 50 distinct post IDs. Posts with the IDs may not exist.
		 *
		 * @phpstan-return non-empty-list<int>
		 */
		function wp_get_random_content_sample_ids(): array {
			global $wpdb;

			return WP_Query_Functions::wp_get_random_content_sample_ids( $wpdb );
		}

		/**
		 * Retrieves the SQL clause limiting the random content query to random post IDs.
		 *
		 * @since 7.2.0
		 * @access private
		 *
		 * @global wpdb $wpdb WordPress database abstraction object.
		 *
		 * @param int[] $post_ids Post IDs.
		 * @return string SQL clause.
		 */
		function _wp_random_content_sample_clause( array $post_ids ): string {
			global $wpdb;

			return WP_Query_Functions::_wp_random_content_sample_clause( $wpdb, $post_ids );
		}

		/**
		 * Limits the random content query to the random post IDs.
		 *
		 * Added to the {@see 'posts_where'} filter by {@see WP::handle_random()} while the random
		 * content query runs.
		 *
		 * @since 7.2.0
		 *
		 * @see wp_get_random_content_sample_ids()
		 *
		 * @param string   $where The WHERE clause of the query.
		 * @param WP_Query $query The WP_Query instance.
		 * @return string The WHERE clause of the query.
		 */
		function wp_random_content_posts_where( $where, WP_Query $query ): string {
			return WP_Query_Functions::wp_random_content_posts_where( $where, $query );
		}

		/**
		 * Removes the order of the random content query.
		 *
		 * The random content query is limited to random post IDs, one of which is selected
		 * once the query has run, see {@see wp_random_content_posts_pre_query()}. Ordering the
		 * posts would require the database to sort them.
		 *
		 * Added to the {@see 'posts_orderby'} filter by {@see WP::handle_random()} while the random
		 * content query runs. Enforcing the order in SQL prevents {@see 'pre_get_posts'}
		 * callbacks setting the order of posts on archives from affecting the selection.
		 *
		 * @since 7.2.0
		 *
		 * @param string   $orderby The ORDER BY clause of the query.
		 * @param WP_Query $query   The WP_Query instance.
		 * @return string The ORDER BY clause of the query.
		 */
		function wp_random_content_posts_orderby( $orderby, WP_Query $query ): string {
			return WP_Query_Functions::wp_random_content_posts_orderby( $orderby, $query );
		}

		/**
		 * Removes the limit of the random content query.
		 *
		 * The random content query is limited to random post IDs, one of which is selected
		 * once the query has run, see {@see wp_random_content_posts_pre_query()}.
		 *
		 * Added to the {@see 'post_limits'} filter by {@see WP::handle_random()} while the random
		 * content query runs. Enforcing the limit in SQL prevents {@see 'pre_get_posts'}
		 * callbacks setting the number of posts, offset or page on archives from affecting
		 * the selection.
		 *
		 * @since 7.2.0
		 *
		 * @param string   $limits The LIMIT clause of the query.
		 * @param WP_Query $query  The WP_Query instance.
		 * @return string The LIMIT clause of the query.
		 */
		function wp_random_content_post_limits( $limits, WP_Query $query ): string {
			return WP_Query_Functions::wp_random_content_post_limits( $limits, $query );
		}

		/**
		 * Limits the random content query to selecting post IDs.
		 *
		 * Added to the {@see 'posts_fields'} filter by {@see WP::handle_random()} while the random
		 * content query runs.
		 *
		 * @since 7.2.0
		 *
		 * @global wpdb $wpdb WordPress database abstraction object.
		 *
		 * @param string   $fields The SELECT clause of the query.
		 * @param WP_Query $query  The WP_Query instance.
		 * @return string The SELECT clause of the query.
		 */
		function wp_random_content_posts_fields( $fields, WP_Query $query ): string {
			global $wpdb;

			return WP_Query_Functions::wp_random_content_posts_fields( $wpdb, $_SERVER, $fields, $query );
		}

		/**
		 * Selects the random post from the eligible posts among random post IDs.
		 *
		 * The random content query is limited to 50 random post IDs, see
		 * {@see wp_get_random_content_sample_ids()}, and one of the posts it selects is chosen
		 * at random. If none of the IDs are eligible posts, the query is run again with other
		 * random post IDs, up to three times in total. On sites where most post IDs are
		 * eligible posts, a post is nearly always selected by the first query.
		 *
		 * If no post is selected, eligible posts are too sparse among the post IDs to be found
		 * this way, for example a small category on a site with many posts. A pool of up to
		 * 1,000 randomly ordered eligible posts is then selected, which is the whole archive
		 * if it has no more posts than that, and their IDs are stored in the object cache for
		 * 10 minutes. While the pool is cached, the post is selected from it without querying
		 * the database for the eligible posts. Selecting the pool requires the database to
		 * read every eligible post, so sites with a persistent object cache do so at most once
		 * every 10 minutes for each such archive.
		 *
		 * The pool is selected without excluding password protected posts, which are skipped
		 * when the post is selected from it, so the database can read the eligible posts from
		 * an index rather than reading each post in full.
		 *
		 * Only one request selects the pool at a time. Once the pool is 10 minutes old, the
		 * first request to need it selects the next pool and, until it has, other requests
		 * select from the previous pool, which is kept for an hour. If there is no previous
		 * pool, as the archive has not been requested recently, concurrent requests each
		 * select a pool.
		 *
		 * The pool is keyed by the SQL of the random content query, excluding the random post
		 * IDs, so each archive, and each variation of an archive produced by
		 * {@see 'pre_get_posts'} callbacks or query filters, has its own pool.
		 *
		 * As the pool may be up to 10 minutes old, posts that have since been unpublished,
		 * deleted, password protected or changed to another post type are skipped. If none of
		 * its posts are eligible, a post is selected as if there was no pool. Other changes,
		 * such as a post being published or removed from a term, are reflected once the pool
		 * expires. This includes the empty pool of an archive without eligible posts, which
		 * is cached so the archive is not queried for every request.
		 *
		 * Added to the {@see 'posts_pre_query'} filter by {@see WP::handle_random()} while the
		 * random content query runs. The database is only read from, never written to.
		 *
		 * @since 7.2.0
		 *
		 * @global wpdb $wpdb WordPress database abstraction object.
		 *
		 * @param WP_Post[]|int[]|null $posts Posts short-circuiting the query, or null to run the query.
		 * @param WP_Query             $query The WP_Query instance.
		 * @return WP_Post[]|int[]|null The selected post, an empty array if no post is eligible,
		 *                              or the unmodified value if the query is not for random content.
		 */
		function wp_random_content_posts_pre_query( $posts, WP_Query $query ) {
			global $wpdb;

			return WP_Query_Functions::wp_random_content_posts_pre_query( $wpdb, $_SERVER, $posts, $query );
		}

		/**
		 * Redirects random content requests to the randomly selected post.
		 *
		 * Added to the {@see 'template_redirect'} action at priority 100 by
		 * {@see WP::handle_random()} once the main query has selected the random post, so the
		 * redirect is sent after the request is set up and the {@see 'wp'} action has fired.
		 * The headers preventing the redirect being cached or indexed are sent with it.
		 *
		 * The post is read from the main query rather than the current query, so the redirect
		 * is still sent when an earlier callback replaces the current query, for example by
		 * calling {@see query_posts()}.
		 *
		 * The request ends once a post is selected. The redirect is to the post's permalink
		 * as returned by {@see get_permalink()}, including a permalink filtered to be on
		 * another site.
		 *
		 * If no post is selected, for example on an empty archive, {@see WP::handle_random()}
		 * handles the request as a 404.
		 *
		 * @since 7.2.0
		 *
		 * @global WP_Query $wp_the_query WordPress main Query object.
		 */
		function wp_random_content_redirect(): void {
			global $wp_the_query;

			WP_Query_Functions::wp_random_content_redirect( $wp_the_query, $_SERVER );
		}

		/**
		 * Flushes the rewrite rules when a page or post at the random content base changes.
		 *
		 * A published page at the random base, for example `example.com/random/`, takes
		 * precedence over random content redirects. So does a published post when the
		 * permalink structure places posts at the same URL, for example `/%postname%/`,
		 * see {@see WP_Rewrite::post_permalinks_share_random_base()}. As the rewrite rules account
		 * for the page or post, they need to be regenerated when it is published,
		 * unpublished, renamed, moved or deleted.
		 *
		 * Runs on the {@see 'wp_after_insert_post'} and {@see 'after_delete_post'} actions.
		 * Third-party code may fire these actions with unexpected values, so the parameters are
		 * not type declared. When `$post` is omitted it is looked up from `$post_id`. Passing
		 * anything other than a `WP_Post` as `$post`, or a post that cannot be looked up, is
		 * incorrect usage and nothing is flushed. `$post_before` is only considered on
		 * `wp_after_insert_post`, where passing anything other than a `WP_Post` or null is
		 * incorrect usage and the value is ignored.
		 *
		 * @since 7.2.0
		 *
		 * @see WP_Rewrite::random_rewrite_rules()
		 * @global WP_Rewrite $wp_rewrite WordPress rewrite component.
		 *
		 * @param int          $post_id     Post ID.
		 * @param WP_Post|null $post        Optional. Post object. Looked up from `$post_id` when null. Default null.
		 * @param bool         $update      Optional. Whether this is an existing post being updated. Default false.
		 * @param WP_Post|null $post_before Optional. Post object before the update, null for new posts. Default null.
		 */
		function wp_random_content_flush_rewrite_rules_for_post( $post_id, $post = null, $update = false, $post_before = null ): void {
			global $wp_rewrite;

			WP_Query_Functions::wp_random_content_flush_rewrite_rules_for_post( $wp_rewrite, $post_id, $post, $update, $post_before );
		}

		/**
		 * Set up global post data.
		 *
		 * @since 1.5.0
		 * @since 4.4.0 Added the ability to pass a post ID to `$post`.
		 *
		 * @global WP_Query $wp_query WordPress Query object.
		 *
		 * @param WP_Post|object|int $post WP_Post instance or Post ID/object.
		 * @return bool True when finished.
		 */
		function setup_postdata( $post ) {
			global $wp_query;

			return WP_Query_Functions::setup_postdata( $wp_query, $post );
		}

		/**
		 * Generates post data.
		 *
		 * @since 5.2.0
		 *
		 * @global WP_Query $wp_query WordPress Query object.
		 *
		 * @param WP_Post|object|int $post WP_Post instance or Post ID/object.
		 * @return array|false Elements of post, or false on failure.
		 */
		function generate_postdata( $post ) {
			global $wp_query;

			return WP_Query_Functions::generate_postdata( $wp_query, $post );
		}
	}
}
