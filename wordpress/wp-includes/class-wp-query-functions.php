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
}
