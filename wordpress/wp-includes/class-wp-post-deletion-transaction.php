<?php
/**
 * Post and attachment deletion workflows.
 *
 * @package WordPress
 */

class WP_Post_Deletion_Transaction {
	public static function delete_post( &$wpdb, &$wp_dependency_post, &$_wp_suspend_cache_invalidation, $post_id = 0, $force_delete = false ) {
		$post_id = (int) $post_id;
		if ( $post_id <= 0 ) {
			WP_Functions_Functions::_doing_it_wrong( 'wp_delete_post', __( 'The post ID must be greater than 0.' ), '6.9.0' );
			return false;
		}

		$post = WP_Post_Gateway::find_by_id( $wpdb, $post_id );

		if ( ! $post ) {
			return $post;
		}

		$post = WP_Post_Functions::get_post( $wp_dependency_post, $post );

		if ( ! $force_delete
			&& ( 'post' === $post->post_type || 'page' === $post->post_type )
			&& 'trash' !== WP_Post_Functions::get_post_status( $post_id ) && EMPTY_TRASH_DAYS
		) {
			return WP_Post_Functions::wp_trash_post( $post_id );
		}

		if ( 'attachment' === $post->post_type ) {
			return WP_Post_Functions::wp_delete_attachment( $wpdb, $wp_dependency_post, $_wp_suspend_cache_invalidation, $post_id, $force_delete );
		}

		/**
		 * Filters whether a post deletion should take place.
		 *
		 * @since 4.4.0
		 *
		 * @param WP_Post|false|null $check        Whether to go forward with deletion. Anything other than null will short-circuit deletion.
		 * @param WP_Post            $post         Post object.
		 * @param bool               $force_delete Whether to bypass the Trash.
		 */
		$check = apply_filters( 'pre_delete_post', null, $post, $force_delete );
		if ( null !== $check ) {
			return $check;
		}

		/**
		 * Fires before a post is deleted, at the start of wp_delete_post().
		 *
		 * @since 3.2.0
		 * @since 5.5.0 Added the `$post` parameter.
		 *
		 * @see wp_delete_post()
		 *
		 * @param int     $post_id Post ID.
		 * @param WP_Post $post    Post object.
		 */
		do_action( 'before_delete_post', $post_id, $post );

		WP_Post_Functions::delete_post_meta( $post_id, '_wp_trash_meta_status' );
		WP_Post_Functions::delete_post_meta( $post_id, '_wp_trash_meta_time' );

		WP_Taxonomy_Functions::wp_delete_object_term_relationships( $post_id, \get_object_taxonomies( $post->post_type ) );

		if ( WP_Post_Functions::is_post_type_hierarchical( $post->post_type ) ) {
			// Point children of this page to its parent, also clean the cache of affected children.
			$children = WP_Post_Gateway::find_children_by_type( $wpdb, $post_id, $post->post_type );

			if ( $children ) {
				WP_Post_Gateway::reparent_children_by_type( $wpdb, $post_id, $post->post_parent, $post->post_type );
			}
		}

		// Do raw query. wp_get_post_revisions() is filtered.
		$revision_ids = WP_Post_Gateway::find_revision_ids( $wpdb, $post_id );

		// Use wp_delete_post (via wp_delete_post_revision) again. Ensures any meta/misplaced data gets cleaned up.
		foreach ( $revision_ids as $revision_id ) {
			WP_Revision_Functions::wp_delete_post_revision( $revision_id );
		}

		// Point all attachments to this post up one level.
		WP_Post_Gateway::reparent_children_by_type( $wpdb, $post_id, $post->post_parent, 'attachment' );

		WP_Comment_Functions::wp_defer_comment_counting( true );

		$comment_ids = WP_Comment_Gateway::find_post_comment_ids( $wpdb, $post_id );

		foreach ( $comment_ids as $comment_id ) {
			\wp_delete_comment( $comment_id, true );
		}

		WP_Comment_Functions::wp_defer_comment_counting( false );

		$post_meta_ids = WP_Post_Gateway::find_meta_ids( $wpdb, $post_id );

		foreach ( $post_meta_ids as $mid ) {
			\delete_metadata_by_mid( 'post', $mid );
		}

		/**
		 * Fires immediately before a post is deleted from the database.
		 *
		 * The dynamic portion of the hook name, `$post->post_type`, refers to
		 * the post type slug.
		 *
		 * @since 6.6.0
		 *
		 * @param int     $post_id Post ID.
		 * @param WP_Post $post    Post object.
		 */
		do_action( "delete_post_{$post->post_type}", $post_id, $post );

		/**
		 * Fires immediately before a post is deleted from the database.
		 *
		 * @since 1.2.0
		 * @since 5.5.0 Added the `$post` parameter.
		 *
		 * @param int     $post_id Post ID.
		 * @param WP_Post $post    Post object.
		 */
		do_action( 'delete_post', $post_id, $post );

		$result = WP_Post_Gateway::delete( $wpdb, $post_id );
		if ( ! $result ) {
			return false;
		}

		/**
		 * Fires immediately after a post is deleted from the database.
		 *
		 * The dynamic portion of the hook name, `$post->post_type`, refers to
		 * the post type slug.
		 *
		 * @since 6.6.0
		 *
		 * @param int     $post_id Post ID.
		 * @param WP_Post $post    Post object.
		 */
		do_action( "deleted_post_{$post->post_type}", $post_id, $post );

		/**
		 * Fires immediately after a post is deleted from the database.
		 *
		 * @since 2.2.0
		 * @since 5.5.0 Added the `$post` parameter.
		 *
		 * @param int     $post_id Post ID.
		 * @param WP_Post $post    Post object.
		 */
		do_action( 'deleted_post', $post_id, $post );

		WP_Post_Functions::clean_post_cache( $_wp_suspend_cache_invalidation, $wp_dependency_post, $post );

		if ( WP_Post_Functions::is_post_type_hierarchical( $post->post_type ) && $children ) {
			foreach ( $children as $child ) {
				WP_Post_Functions::clean_post_cache( $_wp_suspend_cache_invalidation, $wp_dependency_post, $child );
			}
		}

		WP_Cron_Functions::wp_clear_scheduled_hook( 'publish_future_post', array( $post_id ) );

		/**
		 * Fires after a post is deleted, at the conclusion of wp_delete_post().
		 *
		 * @since 3.2.0
		 * @since 5.5.0 Added the `$post` parameter.
		 *
		 * @see wp_delete_post()
		 *
		 * @param int     $post_id Post ID.
		 * @param WP_Post $post    Post object.
		 */
		do_action( 'after_delete_post', $post_id, $post );

		return $post;
	}

	public static function delete_attachment( &$wpdb, &$wp_dependency_post, &$_wp_suspend_cache_invalidation, $post_id, $force_delete = false ) {
		$post = WP_Post_Gateway::find_by_id( $wpdb, $post_id );

		if ( ! $post ) {
			return $post;
		}

		$post = WP_Post_Functions::get_post( $wp_dependency_post, $post );

		if ( 'attachment' !== $post->post_type ) {
			return false;
		}

		if ( ! $force_delete && EMPTY_TRASH_DAYS && MEDIA_TRASH && 'trash' !== $post->post_status ) {
			return WP_Post_Functions::wp_trash_post( $post_id );
		}

		/**
		 * Filters whether an attachment deletion should take place.
		 *
		 * @since 5.5.0
		 *
		 * @param WP_Post|false|null $delete       Whether to go forward with deletion.
		 * @param WP_Post            $post         Post object.
		 * @param bool               $force_delete Whether to bypass the Trash.
		 */
		$check = apply_filters( 'pre_delete_attachment', null, $post, $force_delete );
		if ( null !== $check ) {
			return $check;
		}

		WP_Post_Functions::delete_post_meta( $post_id, '_wp_trash_meta_status' );
		WP_Post_Functions::delete_post_meta( $post_id, '_wp_trash_meta_time' );

		$meta         = WP_Post_Functions::wp_get_attachment_metadata( $post_id );
		$backup_sizes = WP_Post_Functions::get_post_meta( $post->ID, '_wp_attachment_backup_sizes', true );
		$file         = WP_Post_Functions::get_attached_file( $post_id );

		if ( WP_Load_Functions::is_multisite() && is_string( $file ) && ! empty( $file ) ) {
			WP_Functions_Functions::clean_dirsize_cache( $file );
		}

		/**
		 * Fires before an attachment is deleted, at the start of wp_delete_attachment().
		 *
		 * @since 2.0.0
		 * @since 5.5.0 Added the `$post` parameter.
		 *
		 * @param int     $post_id Attachment ID.
		 * @param WP_Post $post    Post object.
		 */
		do_action( 'delete_attachment', $post_id, $post );

		WP_Taxonomy_Functions::wp_delete_object_term_relationships( $post_id, array( 'category', 'post_tag' ) );
		WP_Taxonomy_Functions::wp_delete_object_term_relationships( $post_id, \get_object_taxonomies( $post->post_type ) );

		// Delete all for any posts.
		\delete_metadata( 'post', 0, '_thumbnail_id', $post_id, true );

		WP_Comment_Functions::wp_defer_comment_counting( true );

		$comment_ids = WP_Comment_Gateway::find_post_comment_ids( $wpdb, $post_id );
		foreach ( $comment_ids as $comment_id ) {
			\wp_delete_comment( $comment_id, true );
		}

		WP_Comment_Functions::wp_defer_comment_counting( false );

		$post_meta_ids = WP_Post_Gateway::find_meta_ids( $wpdb, $post_id );
		foreach ( $post_meta_ids as $mid ) {
			\delete_metadata_by_mid( 'post', $mid );
		}

		/** This action is documented in wp-includes/post.php */
		do_action( 'delete_post', $post_id, $post );
		$result = WP_Post_Gateway::delete( $wpdb, $post_id );
		if ( ! $result ) {
			return false;
		}
		/** This action is documented in wp-includes/post.php */
		do_action( 'deleted_post', $post_id, $post );

		WP_Post_Functions::wp_delete_attachment_files( $wpdb, $post_id, $meta, $backup_sizes, $file );

		WP_Post_Functions::clean_post_cache( $_wp_suspend_cache_invalidation, $wp_dependency_post, $post );

		return $post;
	}

	public static function delete_attachment_files( &$wpdb, $post_id, $meta, $backup_sizes, $file ) {
		$uploadpath = WP_Functions_Functions::wp_get_upload_dir();
		$deleted    = true;

		if ( ! empty( $meta['thumb'] ) ) {
			// Don't delete the thumb if another attachment uses it.
			if ( ! WP_Post_Gateway::find_other_attachment_thumbnail( $wpdb, $post_id, $meta['thumb'] ) ) {
				$thumbfile = str_replace( WP_Formatting_Functions::wp_basename( $file ), $meta['thumb'], $file );

				if ( ! empty( $thumbfile ) ) {
					$thumbfile = WP_Functions_Functions::path_join( $uploadpath['basedir'], $thumbfile );
					$thumbdir  = WP_Functions_Functions::path_join( $uploadpath['basedir'], dirname( $file ) );

					if ( ! WP_Functions_Functions::wp_delete_file_from_directory( $thumbfile, $thumbdir ) ) {
						$deleted = false;
					}
				}
			}
		}

		// Remove intermediate and backup images if there are any.
		if ( isset( $meta['sizes'] ) && is_array( $meta['sizes'] ) ) {
			$intermediate_dir = WP_Functions_Functions::path_join( $uploadpath['basedir'], dirname( $file ) );

			foreach ( $meta['sizes'] as $size => $sizeinfo ) {
				$intermediate_file = str_replace( WP_Formatting_Functions::wp_basename( $file ), $sizeinfo['file'], $file );

				if ( ! empty( $intermediate_file ) ) {
					$intermediate_file = WP_Functions_Functions::path_join( $uploadpath['basedir'], $intermediate_file );

					if ( ! WP_Functions_Functions::wp_delete_file_from_directory( $intermediate_file, $intermediate_dir ) ) {
						$deleted = false;
					}
				}
			}
		}

		if ( ! empty( $meta['original_image'] ) ) {
			if ( empty( $intermediate_dir ) ) {
				$intermediate_dir = WP_Functions_Functions::path_join( $uploadpath['basedir'], dirname( $file ) );
			}

			$original_image = str_replace( WP_Formatting_Functions::wp_basename( $file ), $meta['original_image'], $file );

			if ( ! empty( $original_image ) ) {
				$original_image = WP_Functions_Functions::path_join( $uploadpath['basedir'], $original_image );

				if ( ! WP_Functions_Functions::wp_delete_file_from_directory( $original_image, $intermediate_dir ) ) {
					$deleted = false;
				}
			}
		}

		/*
		 * Delete the source-format companion file. The client-side media flow can
		 * sideload a source-format original (such as a HEIC file) alongside a
		 * web-viewable derivative, recording its filename under the 'source_image'
		 * key. This is kept separate from 'original_image', which continues to
		 * point at the derivative.
		 */
		if ( ! empty( $meta['source_image'] ) && is_string( $meta['source_image'] ) ) {
			if ( empty( $intermediate_dir ) ) {
				$intermediate_dir = WP_Functions_Functions::path_join( $uploadpath['basedir'], dirname( $file ) );
			}

			$source_image = str_replace( WP_Formatting_Functions::wp_basename( $file ), $meta['source_image'], $file );

			if ( ! empty( $source_image ) ) {
				$source_image = WP_Functions_Functions::path_join( $uploadpath['basedir'], $source_image );

				if ( ! WP_Functions_Functions::wp_delete_file_from_directory( $source_image, $intermediate_dir ) ) {
					$deleted = false;
				}
			}
		}

		/*
		 * Delete the animated-GIF video companions. When the client-side media flow
		 * converts an opaque animated GIF to a web-safe video, the converted MP4/WebM
		 * and a static first-frame JPEG poster are sideloaded alongside the GIF and
		 * recorded under the 'animated_video' and 'animated_video_poster' keys. These
		 * are kept separate from 'original_image', which continues to point at the GIF.
		 */
		foreach ( array( 'animated_video', 'animated_video_poster' ) as $companion_key ) {
			if ( empty( $meta[ $companion_key ] ) || ! is_string( $meta[ $companion_key ] ) ) {
				continue;
			}

			if ( empty( $intermediate_dir ) ) {
				$intermediate_dir = WP_Functions_Functions::path_join( $uploadpath['basedir'], dirname( $file ) );
			}

			$companion_file = str_replace( WP_Formatting_Functions::wp_basename( $file ), $meta[ $companion_key ], $file );

			if ( ! empty( $companion_file ) ) {
				$companion_file = WP_Functions_Functions::path_join( $uploadpath['basedir'], $companion_file );

				if ( ! WP_Functions_Functions::wp_delete_file_from_directory( $companion_file, $intermediate_dir ) ) {
					$deleted = false;
				}
			}
		}

		if ( is_array( $backup_sizes ) ) {
			$del_dir = WP_Functions_Functions::path_join( $uploadpath['basedir'], dirname( $meta['file'] ) );

			foreach ( $backup_sizes as $size ) {
				$del_file = WP_Functions_Functions::path_join( dirname( $meta['file'] ), $size['file'] );

				if ( ! empty( $del_file ) ) {
					$del_file = WP_Functions_Functions::path_join( $uploadpath['basedir'], $del_file );

					if ( ! WP_Functions_Functions::wp_delete_file_from_directory( $del_file, $del_dir ) ) {
						$deleted = false;
					}
				}
			}
		}

		if ( ! WP_Functions_Functions::wp_delete_file_from_directory( $file, $uploadpath['basedir'] ) ) {
			$deleted = false;
		}

		return $deleted;
	}
}
