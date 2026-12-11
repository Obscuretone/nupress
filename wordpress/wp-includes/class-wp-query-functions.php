<?php
/**
 * Implements functions declared in query.php.
 *
 * @package WordPress
 */

class WP_Query_Functions {
	/** @see get_query_var() */
	public static function get_query_var( $query_var, $default_value = '' ) {
		global $wp_query;
		return $wp_query->get( $query_var, $default_value );
	}

	/** @see get_queried_object() */
	public static function get_queried_object() {
		global $wp_query;
		return $wp_query->get_queried_object();
	}

	/** @see get_queried_object_id() */
	public static function get_queried_object_id() {
		global $wp_query;
		return $wp_query->get_queried_object_id();
	}

	/** @see set_query_var() */
	public static function set_query_var( $query_var, $value ) {
		global $wp_query;
		$wp_query->set( $query_var, $value );
	}

	/** @see query_posts() */
	public static function query_posts( $query ) {
		$GLOBALS['wp_query'] = new WP_Query();
		return $GLOBALS['wp_query']->query( $query );
	}

	/** @see wp_reset_query() */
	public static function wp_reset_query() {
		$GLOBALS['wp_query'] = $GLOBALS['wp_the_query'];
		WP_Query_Functions::wp_reset_postdata();
	}

	/** @see wp_reset_postdata() */
	public static function wp_reset_postdata() {
		global $wp_query;

		if ( isset( $wp_query ) ) {
			$wp_query->reset_postdata();
		}
	}

	/** @see have_posts() */
	public static function have_posts() {
		global $wp_query;

		if ( ! isset( $wp_query ) ) {
			return false;
		}

		return $wp_query->have_posts();
	}

	/** @see in_the_loop() */
	public static function in_the_loop() {
		global $wp_query;

		if ( ! isset( $wp_query ) ) {
			return false;
		}

		return $wp_query->in_the_loop;
	}

	/** @see rewind_posts() */
	public static function rewind_posts() {
		global $wp_query;

		if ( ! isset( $wp_query ) ) {
			return;
		}

		$wp_query->rewind_posts();
	}

	/** @see the_post() */
	public static function the_post() {
		global $wp_query;

		if ( ! isset( $wp_query ) ) {
			return;
		}

		$wp_query->the_post();
	}

	/** @see have_comments() */
	public static function have_comments() {
		global $wp_query;

		if ( ! isset( $wp_query ) ) {
			return false;
		}

		return $wp_query->have_comments();
	}

	/** @see the_comment() */
	public static function the_comment() {
		global $wp_query;

		if ( ! isset( $wp_query ) ) {
			return;
		}

		$wp_query->the_comment();
	}

	/** @see wp_old_slug_redirect() */
	public static function wp_old_slug_redirect() {
		if ( is_404() && '' !== WP_Query_Functions::get_query_var( 'name' ) ) {
			// Guess the current post type based on the query vars.
			if ( WP_Query_Functions::get_query_var( 'post_type' ) ) {
				$post_type = WP_Query_Functions::get_query_var( 'post_type' );
			} elseif ( WP_Query_Functions::get_query_var( 'attachment' ) ) {
				$post_type = 'attachment';
			} elseif ( WP_Query_Functions::get_query_var( 'pagename' ) ) {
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

			$id = WP_Query_Functions::_find_post_by_old_slug( $post_type );

			if ( ! $id ) {
				$id = WP_Query_Functions::_find_post_by_old_date( $post_type );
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

			if ( WP_Query_Functions::get_query_var( 'paged' ) > 1 ) {
				$link = WP_Link_Template_Functions::user_trailingslashit( trailingslashit( $link ) . 'page/' . WP_Query_Functions::get_query_var( 'paged' ) );
			} elseif ( is_embed() ) {
				$link = WP_Link_Template_Functions::user_trailingslashit( trailingslashit( $link ) . 'embed' );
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
	public static function _find_post_by_old_slug( $post_type ) {
		global $wpdb;

		$query = $wpdb->prepare( "SELECT post_id FROM $wpdb->postmeta, $wpdb->posts WHERE ID = post_id AND post_type = %s AND meta_key = '_wp_old_slug' AND meta_value = %s", $post_type, WP_Query_Functions::get_query_var( 'name' ) );

		/*
		 * If year, monthnum, or day have been specified, make our query more precise
		 * just in case there are multiple identical _wp_old_slug values.
		 */
		if ( WP_Query_Functions::get_query_var( 'year' ) ) {
			$query .= $wpdb->prepare( ' AND YEAR(post_date) = %d', WP_Query_Functions::get_query_var( 'year' ) );
		}
		if ( WP_Query_Functions::get_query_var( 'monthnum' ) ) {
			$query .= $wpdb->prepare( ' AND MONTH(post_date) = %d', WP_Query_Functions::get_query_var( 'monthnum' ) );
		}
		if ( WP_Query_Functions::get_query_var( 'day' ) ) {
			$query .= $wpdb->prepare( ' AND DAYOFMONTH(post_date) = %d', WP_Query_Functions::get_query_var( 'day' ) );
		}

		$key          = md5( $query );
		$last_changed = wp_cache_get_last_changed( 'posts' );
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
	public static function _find_post_by_old_date( $post_type ) {
		global $wpdb;

		$date_query = '';
		if ( WP_Query_Functions::get_query_var( 'year' ) ) {
			$date_query .= $wpdb->prepare( ' AND YEAR(pm_date.meta_value) = %d', WP_Query_Functions::get_query_var( 'year' ) );
		}
		if ( WP_Query_Functions::get_query_var( 'monthnum' ) ) {
			$date_query .= $wpdb->prepare( ' AND MONTH(pm_date.meta_value) = %d', WP_Query_Functions::get_query_var( 'monthnum' ) );
		}
		if ( WP_Query_Functions::get_query_var( 'day' ) ) {
			$date_query .= $wpdb->prepare( ' AND DAYOFMONTH(pm_date.meta_value) = %d', WP_Query_Functions::get_query_var( 'day' ) );
		}

		$id = 0;
		if ( $date_query ) {
			$query        = $wpdb->prepare( "SELECT post_id FROM $wpdb->postmeta AS pm_date, $wpdb->posts WHERE ID = post_id AND post_type = %s AND meta_key = '_wp_old_date' AND post_name = %s" . $date_query, $post_type, WP_Query_Functions::get_query_var( 'name' ) );
			$key          = md5( $query );
			$last_changed = wp_cache_get_last_changed( 'posts' );
			$cache_key    = "find_post_by_old_date:$key";
			$cache        = wp_cache_get_salted( $cache_key, 'post-queries', $last_changed );
			if ( false !== $cache ) {
				$id = $cache;
			} else {
				$id = (int) $wpdb->get_var( $query );
				if ( ! $id ) {
					// Check to see if an old slug matches the old date.
					$id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM $wpdb->posts, $wpdb->postmeta AS pm_slug, $wpdb->postmeta AS pm_date WHERE ID = pm_slug.post_id AND ID = pm_date.post_id AND post_type = %s AND pm_slug.meta_key = '_wp_old_slug' AND pm_slug.meta_value = %s AND pm_date.meta_key = '_wp_old_date'" . $date_query, $post_type, WP_Query_Functions::get_query_var( 'name' ) ) );
				}
				wp_cache_set_salted( $cache_key, $id, 'post-queries', $last_changed );
			}
		}

		return $id;
	}

	/** @see setup_postdata() */
	public static function setup_postdata( $post ) {
		global $wp_query;

		if ( ! empty( $wp_query ) && $wp_query instanceof WP_Query ) {
			return $wp_query->setup_postdata( $post );
		}

		return false;
	}

	/** @see generate_postdata() */
	public static function generate_postdata( $post ) {
		global $wp_query;

		if ( ! empty( $wp_query ) && $wp_query instanceof WP_Query ) {
			return $wp_query->generate_postdata( $post );
		}

		return false;
	}

	/** @see is_archive() */
	public static function is_archive() {
		global $wp_query;

		if ( ! isset( $wp_query ) ) {
			_doing_it_wrong( 'is_archive', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_archive();
	}

	/** @see is_post_type_archive() */
	public static function is_post_type_archive( $post_types = '' ) {
		global $wp_query;

		if ( ! isset( $wp_query ) ) {
			_doing_it_wrong( 'is_post_type_archive', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_post_type_archive( $post_types );
	}

	/** @see is_attachment() */
	public static function is_attachment( $attachment = '' ) {
		global $wp_query;

		if ( ! isset( $wp_query ) ) {
			_doing_it_wrong( 'is_attachment', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_attachment( $attachment );
	}

	/** @see is_author() */
	public static function is_author( $author = '' ) {
		global $wp_query;

		if ( ! isset( $wp_query ) ) {
			_doing_it_wrong( 'is_author', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_author( $author );
	}

	/** @see is_category() */
	public static function is_category( $category = '' ) {
		global $wp_query;

		if ( ! isset( $wp_query ) ) {
			_doing_it_wrong( 'is_category', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_category( $category );
	}

	/** @see is_tag() */
	public static function is_tag( $tag = '' ) {
		global $wp_query;

		if ( ! isset( $wp_query ) ) {
			_doing_it_wrong( 'is_tag', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_tag( $tag );
	}

	/** @see is_tax() */
	public static function is_tax( $taxonomy = '', $term = '' ) {
		global $wp_query;

		if ( ! isset( $wp_query ) ) {
			_doing_it_wrong( 'is_tax', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_tax( $taxonomy, $term );
	}

	/** @see is_date() */
	public static function is_date() {
		global $wp_query;

		if ( ! isset( $wp_query ) ) {
			_doing_it_wrong( 'is_date', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_date();
	}

	/** @see is_day() */
	public static function is_day() {
		global $wp_query;

		if ( ! isset( $wp_query ) ) {
			_doing_it_wrong( 'is_day', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_day();
	}

	/** @see is_feed() */
	public static function is_feed( $feeds = '' ) {
		global $wp_query;

		if ( ! isset( $wp_query ) ) {
			_doing_it_wrong( 'is_feed', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_feed( $feeds );
	}

	/** @see is_comment_feed() */
	public static function is_comment_feed() {
		global $wp_query;

		if ( ! isset( $wp_query ) ) {
			_doing_it_wrong( 'is_comment_feed', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_comment_feed();
	}

	/** @see is_front_page() */
	public static function is_front_page() {
		global $wp_query;

		if ( ! isset( $wp_query ) ) {
			_doing_it_wrong( 'is_front_page', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_front_page();
	}

	/** @see is_home() */
	public static function is_home() {
		global $wp_query;

		if ( ! isset( $wp_query ) ) {
			_doing_it_wrong( 'is_home', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_home();
	}

	/** @see is_privacy_policy() */
	public static function is_privacy_policy() {
		global $wp_query;

		if ( ! isset( $wp_query ) ) {
			_doing_it_wrong( 'is_privacy_policy', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_privacy_policy();
	}

	/** @see is_month() */
	public static function is_month() {
		global $wp_query;

		if ( ! isset( $wp_query ) ) {
			_doing_it_wrong( 'is_month', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_month();
	}

	/** @see is_page() */
	public static function is_page( $page = '' ) {
		global $wp_query;

		if ( ! isset( $wp_query ) ) {
			_doing_it_wrong( 'is_page', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_page( $page );
	}

	/** @see is_paged() */
	public static function is_paged() {
		global $wp_query;

		if ( ! isset( $wp_query ) ) {
			_doing_it_wrong( 'is_paged', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_paged();
	}

	/** @see is_preview() */
	public static function is_preview() {
		global $wp_query;

		if ( ! isset( $wp_query ) ) {
			_doing_it_wrong( 'is_preview', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_preview();
	}

	/** @see is_robots() */
	public static function is_robots() {
		global $wp_query;

		if ( ! isset( $wp_query ) ) {
			_doing_it_wrong( 'is_robots', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_robots();
	}

	/** @see is_favicon() */
	public static function is_favicon() {
		global $wp_query;

		if ( ! isset( $wp_query ) ) {
			_doing_it_wrong( 'is_favicon', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_favicon();
	}

	/** @see is_sitemap() */
	public static function is_sitemap(): bool {
		global $wp_query;

		if ( ! isset( $wp_query ) ) {
			_doing_it_wrong( 'is_sitemap', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '7.1.0' );
			return false;
		}

		return $wp_query->is_sitemap();
	}

	/** @see is_random() */
	public static function is_random(): bool {
		global $wp_query;

		if ( ! isset( $wp_query ) ) {
			_doing_it_wrong( 'is_random', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '7.2.0' );
			return false;
		}

		return $wp_query->is_random();
	}

	/** @see is_search() */
	public static function is_search() {
		global $wp_query;

		if ( ! isset( $wp_query ) ) {
			_doing_it_wrong( 'is_search', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_search();
	}

	/** @see is_single() */
	public static function is_single( $post = '' ) {
		global $wp_query;

		if ( ! isset( $wp_query ) ) {
			_doing_it_wrong( 'is_single', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_single( $post );
	}

	/** @see is_singular() */
	public static function is_singular( $post_types = '' ) {
		global $wp_query;

		if ( ! isset( $wp_query ) ) {
			_doing_it_wrong( 'is_singular', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_singular( $post_types );
	}

	/** @see is_time() */
	public static function is_time() {
		global $wp_query;

		if ( ! isset( $wp_query ) ) {
			_doing_it_wrong( 'is_time', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_time();
	}

	/** @see is_trackback() */
	public static function is_trackback() {
		global $wp_query;

		if ( ! isset( $wp_query ) ) {
			_doing_it_wrong( 'is_trackback', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_trackback();
	}

	/** @see is_year() */
	public static function is_year() {
		global $wp_query;

		if ( ! isset( $wp_query ) ) {
			_doing_it_wrong( 'is_year', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_year();
	}

	/** @see is_404() */
	public static function is_404() {
		global $wp_query;

		if ( ! isset( $wp_query ) ) {
			_doing_it_wrong( 'is_404', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_404();
	}

	/** @see is_embed() */
	public static function is_embed() {
		global $wp_query;

		if ( ! isset( $wp_query ) ) {
			_doing_it_wrong( 'is_embed', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '3.1.0' );
			return false;
		}

		return $wp_query->is_embed();
	}

	/** @see is_main_query() */
	public static function is_main_query() {
		global $wp_query;

		if ( ! isset( $wp_query ) ) {
			_doing_it_wrong( 'is_main_query', __( 'Conditional query tags do not work before the query is run. Before then, they always return false.' ), '6.1.0' );
			return false;
		}

		if ( 'pre_get_posts' === current_filter() ) {
			_doing_it_wrong(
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
	public static function wp_is_random_content_query( WP_Query $query ): bool {
		if (
			! $query->is_random()
			|| ! $query->is_main_query()
			|| is_admin()
			|| ! wp_is_random_content_redirect_enabled()
		) {
			return false;
		}

		$request_method = isset( $_SERVER['REQUEST_METHOD'] ) && is_string( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( $_SERVER['REQUEST_METHOD'] ) : '';
		if ( 'GET' !== $request_method && 'HEAD' !== $request_method ) {
			return false;
		}

		return array() !== wp_get_random_content_post_types( $query );
	}

	/** @see wp_get_random_content_post_types() */
	public static function wp_get_random_content_post_types( WP_Query $query ): array {
		$post_types = $query->get( 'post_type' );

		if ( empty( $post_types ) && $query->is_tax() && $query->tax_query instanceof WP_Tax_Query ) {
			// Match WP_Query::get_posts(): searchable post types using any of the queried taxonomies.
			$taxonomies = array_keys( $query->tax_query->queried_terms );
			$post_types = array();

			foreach ( get_post_types( array( 'exclude_from_search' => false ) ) as $post_type ) {
				$object_taxonomies = 'attachment' === $post_type ? get_taxonomies_for_attachments() : get_object_taxonomies( $post_type );
				if ( array_intersect( $taxonomies, $object_taxonomies ) ) {
					$post_types[] = $post_type;
				}
			}
		} elseif ( empty( $post_types ) && ! $query->is_search() ) {
			$post_types = array( 'post' );
		}

		if ( empty( $post_types ) || 'any' === $post_types ) {
			$post_types = get_post_types( array( 'exclude_from_search' => false ) );
		}

		$random_post_types = array();

		foreach ( (array) $post_types as $post_type ) {
			// Plugins may set invalid values on the `post_type` query variable.
			if ( ! is_string( $post_type ) ) {
				continue;
			}

			$post_type_object = get_post_type_object( $post_type );

			if ( $post_type_object && $post_type_object->randomable ) {
				$random_post_types[] = $post_type_object->name;
			}
		}

		return $random_post_types;
	}

	/** @see wp_random_content_pre_get_posts() */
	public static function wp_random_content_pre_get_posts( $query ): void {
		if ( ! wp_is_random_content_query( $query ) ) {
			return;
		}

		$query->set( 'post_type', wp_get_random_content_post_types( $query ) );
		$query->set( 'post_status', 'publish' );
		$query->set( 'has_password', false );
		$query->set( 'random_sample_ids', wp_get_random_content_sample_ids() );
		$query->set( 'ignore_sticky_posts', true );
		$query->set( 'no_found_rows', true );
		$query->set( 'update_post_meta_cache', false );
		$query->set( 'update_post_term_cache', false );
		// The order and number of posts are enforced by filters, which a suppressed query skips.
		$query->set( 'suppress_filters', false );
	}

	/** @see wp_get_random_content_sample_ids() */
	public static function wp_get_random_content_sample_ids(): array {
		global $wpdb;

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
	public static function _wp_random_content_sample_clause( array $post_ids ): string {
		global $wpdb;

		return "{$wpdb->posts}.ID IN (" . implode( ',', array_map( 'intval', $post_ids ) ) . ')';
	}

	/** @see wp_random_content_posts_where() */
	public static function wp_random_content_posts_where( $where, WP_Query $query ): string {
		$sample_ids = $query->get( 'random_sample_ids' );

		if ( wp_is_random_content_query( $query ) && is_array( $sample_ids ) && $sample_ids ) {
			$where .= ' AND ' . _wp_random_content_sample_clause( $sample_ids );
		}

		return (string) $where;
	}

	/** @see wp_random_content_posts_orderby() */
	public static function wp_random_content_posts_orderby( $orderby, WP_Query $query ): string {
		if ( wp_is_random_content_query( $query ) ) {
			return '';
		}

		return (string) $orderby;
	}

	/** @see wp_random_content_post_limits() */
	public static function wp_random_content_post_limits( $limits, WP_Query $query ): string {
		if ( wp_is_random_content_query( $query ) ) {
			return '';
		}

		return (string) $limits;
	}

	/** @see wp_random_content_posts_fields() */
	public static function wp_random_content_posts_fields( $fields, WP_Query $query ): string {
		global $wpdb;

		if ( wp_is_random_content_query( $query ) ) {
			return "{$wpdb->posts}.ID";
		}

		return (string) $fields;
	}

	/** @see wp_random_content_posts_pre_query() */
	public static function wp_random_content_posts_pre_query( $posts, WP_Query $query ) {
		global $wpdb;

		if ( null !== $posts || ! wp_is_random_content_query( $query ) || ! is_string( $query->request ) ) {
			return $posts;
		}

		// The placeholder escape string is unique to each request, see wpdb::placeholder_escape().
		$request       = $wpdb->remove_placeholder_escape( $query->request );
		$sample_ids    = $query->get( 'random_sample_ids' );
		$sample_clause = is_array( $sample_ids ) && $sample_ids ? _wp_random_content_sample_clause( $sample_ids ) : '';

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
				$post = get_post( (int) $post_id );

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
					_wp_random_content_sample_clause( wp_get_random_content_sample_ids() ),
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
	public static function wp_random_content_redirect(): void {
		global $wp_the_query;

		if (
			! $wp_the_query instanceof WP_Query
			|| ! wp_is_random_content_query( $wp_the_query )
			|| ! $wp_the_query->post instanceof WP_Post
		) {
			return;
		}

		nocache_headers();

		if ( ! headers_sent() ) {
			header( 'X-Robots-Tag: noindex, follow' );
		}

		$location = get_permalink( $wp_the_query->post );

		wp_redirect( $location, 302 );
		exit;
	}

	/** @see wp_random_content_flush_rewrite_rules_for_post() */
	public static function wp_random_content_flush_rewrite_rules_for_post( $post_id, $post = null, $update = false, $post_before = null ): void {
		global $wp_rewrite;

		// Only look up a real ID: get_post() falls back to the global post for an empty value.
		if ( null === $post && (int) $post_id > 0 ) {
			$post = get_post( (int) $post_id );
		}

		if ( ! $post instanceof WP_Post ) {
			_doing_it_wrong(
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
		if ( 'wp_after_insert_post' === current_action() ) {
			if ( $post_before instanceof WP_Post ) {
				$posts[] = $post_before;
			} elseif ( null !== $post_before ) {
				_doing_it_wrong(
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

		if ( ! $wp_rewrite->using_permalinks() || ! wp_is_random_content_redirect_enabled() ) {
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
				flush_rewrite_rules( false );
				return;
			}
		}
	}
}
