<?php
/**
 * Scheduled expiration of content and stored transients.
 *
 * @package WordPress
 */

class WP_Expiration_Transaction {
	public static function purge_trash( $wpdb ) {
		$delete_timestamp = time() - ( DAY_IN_SECONDS * EMPTY_TRASH_DAYS );

		$posts_to_delete = WP_Metadata_Gateway::find_expired_trash_rows( $wpdb, $wpdb->postmeta, 'post_id', $delete_timestamp );

		foreach ( (array) $posts_to_delete as $post ) {
			$post_id = (int) $post['post_id'];
			if ( ! $post_id ) {
				continue;
			}

			$del_post = \get_post( $post_id );

			if ( ! $del_post || 'trash' !== $del_post->post_status ) {
				WP_Post_Functions::delete_post_meta( $post_id, '_wp_trash_meta_status' );
				WP_Post_Functions::delete_post_meta( $post_id, '_wp_trash_meta_time' );
			} else {
				\wp_delete_post( $post_id );
			}
		}

		$comments_to_delete = WP_Metadata_Gateway::find_expired_trash_rows( $wpdb, $wpdb->commentmeta, 'comment_id', $delete_timestamp );

		foreach ( (array) $comments_to_delete as $comment ) {
			$comment_id = (int) $comment['comment_id'];
			if ( ! $comment_id ) {
				continue;
			}

			$del_comment = \get_comment( $comment_id );

			if ( ! $del_comment || 'trash' !== $del_comment->comment_approved ) {
				WP_Comment_Functions::delete_comment_meta( $comment_id, '_wp_trash_meta_time' );
				WP_Comment_Functions::delete_comment_meta( $comment_id, '_wp_trash_meta_status' );
			} else {
				\wp_delete_comment( $del_comment );
			}
		}
	}

	public static function purge_transients( $wpdb, $force_db ) {
		if ( ! $force_db && \wp_using_ext_object_cache() ) {
			return;
		}

		WP_Option_Gateway::delete_expired_transients( $wpdb, time() );

		if ( ! WP_Load_Functions::is_multisite() ) {
			// Single site stores site transients in the options table.
			WP_Option_Gateway::delete_expired_site_transients( $wpdb, time() );
		} elseif ( WP_Functions_Functions::is_main_site() && WP_Functions_Functions::is_main_network() ) {
			// Multisite stores site transients in the sitemeta table.
			WP_Network_Option_Gateway::delete_expired_transients( $wpdb, time() );
		}
	}

	public static function purge_auto_drafts( &$wpdb, &$wp_dependency_post, &$_wp_suspend_cache_invalidation ) {
		// Cleanup old auto-drafts more than 7 days old.
		$old_posts = WP_Post_Gateway::find_expired_auto_draft_ids( $wpdb );
		foreach ( (array) $old_posts as $delete ) {
			// Force delete.
			WP_Post_Functions::wp_delete_post( $wpdb, $wp_dependency_post, $_wp_suspend_cache_invalidation, $delete, true );
		}
	}
}
