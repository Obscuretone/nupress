<?php
/**
 * User deletion and content reassignment operations.
 *
 * @package WordPress
 */

class WP_User_Deletion_Transaction {
	public static function has_content( $wpdb, $user_id ) {
		/**
		 * Filters whether the users being deleted have additional content
		 * associated with them outside of the `post_author` and `link_owner` relationships.
		 *
		 * @since 5.2.0
		 *
		 * @param bool  $users_have_additional_content Whether the users have additional content. Default false.
		 * @param int[] $user_ids                      Array of IDs for users being deleted.
		 */
		return (bool) apply_filters( 'users_have_additional_content', false, array( $user_id ) )
			|| WP_Post_Gateway::has_author_posts( $wpdb, $user_id )
			|| WP_Bookmark_Gateway::has_owner_links( $wpdb, $user_id );
	}

	public static function delete_selected( $user_ids, $current_user_id, $delete_options, $reassign_users ) {
		if ( ! WP_Capabilities_Functions::current_user_can( 'delete_users' ) ) {
			return WP_Error_Factory::create( 'delete_users', __( 'Sorry, you are not allowed to delete users.' ) );
		}

		$update       = 'del';
		$delete_count = 0;

		foreach ( $user_ids as $id ) {
			if ( ! WP_Capabilities_Functions::current_user_can( 'delete_user', $id ) ) {
				return WP_Error_Factory::create( 'delete_user', __( 'Sorry, you are not allowed to delete that user.' ) );
			}

			if ( $id === $current_user_id ) {
				$update = 'err_admin_del';
				continue;
			}

			if ( 'reassign' === $delete_options[ $id ] && empty( $reassign_users[ $id ] ) ) {
				$update = 'err_missing_reassign';
				continue;
			}

			switch ( $delete_options[ $id ] ) {
				case 'delete':
					\wp_delete_user( $id );
					break;
				case 'reassign':
					\wp_delete_user( $id, $reassign_users[ $id ] );
					break;
			}

			++$delete_count;
		}

		return array( 'delete_count' => $delete_count, 'update' => $update );
	}

	public static function delete( $wpdb, $id, $reassign = null, ?callable $create_user = null ) {
		$create_user ??= array( WP_User_Factory::class, 'create' );

		if ( ! is_numeric( $id ) ) {
			return false;
		}

		$id   = (int) $id;
		$user = $create_user( $id, '', 0 );

		if ( ! $user->exists() ) {
			return false;
		}

		// Normalize $reassign to null or a user ID. 'novalue' was an older default.
		if ( 'novalue' === $reassign ) {
			$reassign = null;
		} elseif ( null !== $reassign ) {
			$reassign = (int) $reassign;
		}

		/**
		 * Fires immediately before a user is deleted from the site.
		 *
		 * Note that on a Multisite installation the user only gets removed from the site
		 * and does not get deleted from the database.
		 *
		 * @since 2.0.0
		 * @since 5.5.0 Added the `$user` parameter.
		 *
		 * @param int      $id       ID of the user to delete.
		 * @param int|null $reassign ID of the user to reassign posts and links to.
		 *                           Default null, for no reassignment.
		 * @param WP_User  $user     WP_User object of the user to delete.
		 */
		do_action( 'delete_user', $id, $reassign, $user );

		if ( null === $reassign ) {
			$post_types_to_delete = array();
			foreach ( \get_post_types( array(), 'objects' ) as $post_type ) {
				if ( $post_type->delete_with_user ) {
					$post_types_to_delete[] = $post_type->name;
				} elseif ( null === $post_type->delete_with_user && \post_type_supports( $post_type->name, 'author' ) ) {
					$post_types_to_delete[] = $post_type->name;
				}
			}

			/**
			 * Filters the list of post types to delete with a user.
			 *
			 * @since 3.4.0
			 *
			 * @param string[] $post_types_to_delete Array of post types to delete.
			 * @param int      $id                   User ID.
			 */
			$post_types_to_delete = apply_filters( 'post_types_to_delete_with_user', $post_types_to_delete, $id );
			$post_ids = WP_Post_Gateway::find_author_posts_by_types( $wpdb, $id, $post_types_to_delete );
			if ( $post_ids ) {
				foreach ( $post_ids as $post_id ) {
					\wp_delete_post( $post_id );
				}
			}

			// Clean links.
			$link_ids = WP_Bookmark_Gateway::find_owner_link_ids( $wpdb, $id );

			if ( $link_ids ) {
				foreach ( $link_ids as $link_id ) {
					\wp_delete_link( $link_id );
				}
			}
		} else {
			$post_ids = WP_Post_Gateway::find_author_post_ids( $wpdb, $id );
			WP_Post_Gateway::reassign_author_posts( $wpdb, $id, $reassign );
			if ( ! empty( $post_ids ) ) {
				foreach ( $post_ids as $post_id ) {
					\clean_post_cache( $post_id );
				}
			}
			$link_ids = WP_Bookmark_Gateway::find_owner_link_ids( $wpdb, $id );
			WP_Bookmark_Gateway::reassign_owner_links( $wpdb, $id, $reassign );
			if ( ! empty( $link_ids ) ) {
				foreach ( $link_ids as $link_id ) {
					WP_Bookmark_Functions::clean_bookmark_cache( $link_id );
				}
			}
		}

		// FINALLY, delete user.
		if ( WP_Load_Functions::is_multisite() ) {
			\remove_user_from_blog( $id, \get_current_blog_id() );
		} else {
			$meta = WP_User_Gateway::find_metadata_ids( $wpdb, $id );
			foreach ( $meta as $mid ) {
				\delete_metadata_by_mid( 'user', $mid );
			}

			WP_User_Gateway::delete( $wpdb, $id );
		}

		WP_User_Functions::clean_user_cache( $user );

		/**
		 * Fires immediately after a user is deleted from the site.
		 *
		 * Note that on a Multisite installation the user may not have been deleted from
		 * the database depending on whether `wp_delete_user()` or `wpmu_delete_user()`
		 * was called.
		 *
		 * @since 2.9.0
		 * @since 5.5.0 Added the `$user` parameter.
		 *
		 * @param int      $id       ID of the deleted user.
		 * @param int|null $reassign ID of the user to reassign posts and links to.
		 *                           Default null, for no reassignment.
		 * @param WP_User  $user     WP_User object of the deleted user.
		 */
		do_action( 'deleted_user', $id, $reassign, $user );

		return true;
	}
}
