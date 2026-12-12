<?php
/**
 * Bulk comment moderation operations.
 *
 * @package WordPress
 */

class WP_Comment_Moderation_Transaction {
	public static function find_bulk_delete_ids( $wpdb, $status, $before ) {
		return WP_Comment_Gateway::find_ids_by_status_before( $wpdb, $status, $before );
	}

	public static function apply( $action, $comment_ids ) {
		$approved   = 0;
		$unapproved = 0;
		$spammed    = 0;
		$unspammed  = 0;
		$trashed    = 0;
		$untrashed  = 0;
		$deleted    = 0;

		foreach ( $comment_ids as $comment_id ) { // Check the permissions on each.
			if ( ! WP_Capabilities_Functions::current_user_can( 'edit_comment', $comment_id ) ) {
				continue;
			}

			switch ( $action ) {
				case 'approve':
					\wp_set_comment_status( $comment_id, 'approve' );
					++$approved;
					break;
				case 'unapprove':
					\wp_set_comment_status( $comment_id, 'hold' );
					++$unapproved;
					break;
				case 'spam':
					WP_Comment_Functions::wp_spam_comment( $comment_id );
					++$spammed;
					break;
				case 'unspam':
					WP_Comment_Functions::wp_unspam_comment( $comment_id );
					++$unspammed;
					break;
				case 'trash':
					WP_Comment_Functions::wp_trash_comment( $comment_id );
					++$trashed;
					break;
				case 'untrash':
					WP_Comment_Functions::wp_untrash_comment( $comment_id );
					++$untrashed;
					break;
				case 'delete':
					\wp_delete_comment( $comment_id );
					++$deleted;
					break;
			}
		}

		return compact( 'approved', 'unapproved', 'spammed', 'unspammed', 'trashed', 'untrashed', 'deleted' );
	}
}
