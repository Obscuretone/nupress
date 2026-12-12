<?php
/**
 * Bookmark changes and bulk deletion.
 *
 * @package WordPress
 */

class WP_Bookmark_Transaction {
	public static function delete( &$wpdb, $link_id ) {
		/**
		 * Fires before a link is deleted.
		 *
		 * @since 2.0.0
		 *
		 * @param int $link_id ID of the link to delete.
		 */
		do_action( 'delete_link', $link_id );

		WP_Taxonomy_Functions::wp_delete_object_term_relationships( $link_id, 'link_category' );

		WP_Bookmark_Gateway::delete( $wpdb, $link_id );

		/**
		 * Fires after a link has been deleted.
		 *
		 * @since 2.2.0
		 *
		 * @param int $link_id ID of the deleted link.
		 */
		do_action( 'deleted_link', $link_id );

		WP_Bookmark_Functions::clean_bookmark_cache( $link_id );

		return true;
	}

	public static function insert( &$wpdb, $linkdata, $wp_error = false, ?callable $create_error = null ) {
		$create_error ??= array( WP_Error_Factory::class, 'create' );

		$defaults = array(
			'link_id'     => 0,
			'link_name'   => '',
			'link_url'    => '',
			'link_rating' => 0,
		);

		$parsed_args = WP_Functions_Functions::wp_parse_args( $linkdata, $defaults );
		$parsed_args = WP_Formatting_Functions::wp_unslash( WP_Bookmark_Functions::sanitize_bookmark( $parsed_args, 'db' ) );

		$link_id   = $parsed_args['link_id'];
		$link_name = $parsed_args['link_name'];
		$link_url  = $parsed_args['link_url'];

		$update = false;
		if ( ! empty( $link_id ) ) {
			$update = true;
		}

		if ( '' === trim( $link_name ) ) {
			if ( '' !== trim( $link_url ) ) {
				$link_name = $link_url;
			} else {
				return 0;
			}
		}

		if ( '' === trim( $link_url ) ) {
			return 0;
		}

		$link_rating      = ( ! empty( $parsed_args['link_rating'] ) ) ? $parsed_args['link_rating'] : 0;
		$link_image       = ( ! empty( $parsed_args['link_image'] ) ) ? $parsed_args['link_image'] : '';
		$link_target      = ( ! empty( $parsed_args['link_target'] ) ) ? $parsed_args['link_target'] : '';
		$link_visible     = ( ! empty( $parsed_args['link_visible'] ) ) ? $parsed_args['link_visible'] : 'Y';
		$link_owner       = ( ! empty( $parsed_args['link_owner'] ) ) ? $parsed_args['link_owner'] : WP_User_Functions::get_current_user_id();
		$link_notes       = ( ! empty( $parsed_args['link_notes'] ) ) ? $parsed_args['link_notes'] : '';
		$link_description = ( ! empty( $parsed_args['link_description'] ) ) ? $parsed_args['link_description'] : '';
		$link_rss         = ( ! empty( $parsed_args['link_rss'] ) ) ? $parsed_args['link_rss'] : '';
		$link_rel         = ( ! empty( $parsed_args['link_rel'] ) ) ? $parsed_args['link_rel'] : '';
		$link_category    = ( ! empty( $parsed_args['link_category'] ) ) ? $parsed_args['link_category'] : array();
		$link_updated     = gmdate( 'Y-m-d H:i:s', WP_Functions_Functions::current_time( 'timestamp', 0 ) );

		// Make sure we set a valid category.
		if ( ! is_array( $link_category ) || 0 === count( $link_category ) ) {
			$link_category = array( \get_option( 'default_link_category' ) );
		}

		if ( $update ) {
			if ( false === WP_Bookmark_Gateway::update( $wpdb, $link_id, compact( 'link_url', 'link_name', 'link_image', 'link_target', 'link_description', 'link_visible', 'link_owner', 'link_rating', 'link_rel', 'link_notes', 'link_rss', 'link_updated' ) ) ) {
				if ( $wp_error ) {
					return $create_error( 'db_update_error', __( 'Could not update link in the database.' ), $wpdb->last_error );
				} else {
					return 0;
				}
			}
		} else {
			if ( false === WP_Bookmark_Gateway::insert( $wpdb, compact( 'link_url', 'link_name', 'link_image', 'link_target', 'link_description', 'link_visible', 'link_owner', 'link_rating', 'link_rel', 'link_notes', 'link_rss', 'link_updated' ) ) ) {
				if ( $wp_error ) {
					return $create_error( 'db_insert_error', __( 'Could not insert link into the database.' ), $wpdb->last_error );
				} else {
					return 0;
				}
			}
			$link_id = (int) $wpdb->insert_id;
		}

		self::set_categories( $link_id, $link_category );

		if ( $update ) {
			/**
			 * Fires after a link was updated in the database.
			 *
			 * @since 2.0.0
			 *
			 * @param int $link_id ID of the link that was updated.
			 */
			do_action( 'edit_link', $link_id );
		} else {
			/**
			 * Fires after a link was added to the database.
			 *
			 * @since 2.0.0
			 *
			 * @param int $link_id ID of the link that was added.
			 */
			do_action( 'add_link', $link_id );
		}
		WP_Bookmark_Functions::clean_bookmark_cache( $link_id );

		return $link_id;
	}

	public static function set_categories( $link_id = 0, $link_categories = array() ) {
		// If $link_categories isn't already an array, make it one:
		if ( ! is_array( $link_categories ) || 0 === count( $link_categories ) ) {
			$link_categories = array( \get_option( 'default_link_category' ) );
		}

		$link_categories = array_map( 'intval', $link_categories );
		$link_categories = array_unique( $link_categories );

		\wp_set_object_terms( $link_id, $link_categories, 'link_category' );

		WP_Bookmark_Functions::clean_bookmark_cache( $link_id );
	}

	public static function update( &$wpdb, &$current_link, $linkdata ) {
		$link_id = (int) $linkdata['link_id'];

		$link = WP_Bookmark_Functions::get_bookmark( $wpdb, $current_link, $link_id, ARRAY_A );

		// Escape data pulled from DB.
		$link = WP_Formatting_Functions::wp_slash( $link );

		// Passed link category list overwrites existing category list if not empty.
		if ( isset( $linkdata['link_category'] ) && is_array( $linkdata['link_category'] )
			&& count( $linkdata['link_category'] ) > 0
		) {
			$link_cats = $linkdata['link_category'];
		} else {
			$link_cats = $link['link_category'];
		}

		// Merge old and new fields with new fields overwriting old ones.
		$linkdata                  = array_merge( $link, $linkdata );
		$linkdata['link_category'] = $link_cats;

		return self::insert( $wpdb, $linkdata );
	}

	public static function save_form( &$request_post, &$wpdb, &$current_link, $link_id ) {
		$request_post['link_url']   = WP_Formatting_Functions::esc_url( $request_post['link_url'] );
		$request_post['link_name']  = WP_Formatting_Functions::esc_html( $request_post['link_name'] );
		$request_post['link_image'] = WP_Formatting_Functions::esc_html( $request_post['link_image'] );
		$request_post['link_rss']   = WP_Formatting_Functions::esc_url( $request_post['link_rss'] );
		if ( ! isset( $request_post['link_visible'] ) || 'N' !== $request_post['link_visible'] ) {
			$request_post['link_visible'] = 'Y';
		}

		if ( ! empty( $link_id ) ) {
			$request_post['link_id'] = $link_id;
			return self::update( $wpdb, $current_link, $request_post );
		} else {
			return self::insert( $wpdb, $request_post );
		}
	}

	public static function delete_selected( $linkcheck ) {
	$deleted = 0;
	foreach ( $linkcheck as $link_id ) {
		$link_id = (int) $link_id;

		if ( \wp_delete_link( $link_id ) ) {
			++$deleted;
		}
	}

		return $deleted;
	}
}
