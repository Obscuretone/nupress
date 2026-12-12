<?php
/**
 * Bulk post lifecycle operations.
 *
 * @package WordPress
 */

class WP_Bulk_Post_Transaction {
	public static function find_delete_ids( $wpdb, $post_type, $post_status ) {
		$post_status = preg_replace( '/[^a-z0-9_-]+/i', '', $post_status );
		if ( ! \get_post_status_object( $post_status ) ) {
			return array();
		}

		return WP_Post_Gateway::find_ids_by_type_and_status( $wpdb, $post_type, $post_status );
	}

	public static function trash( $post_ids, $check_locks = true ) {
		$trashed = 0;
		$locked  = 0;

		foreach ( (array) $post_ids as $post_id ) {
			if ( ! WP_Capabilities_Functions::current_user_can( 'delete_post', $post_id ) ) {
				return WP_Error_Factory::create( 'bulk_post_trash', __( 'Sorry, you are not allowed to move this item to the Trash.' ) );
			}

			if ( $check_locks && WP_Admin_Post_Functions::wp_check_post_lock( $post_id ) ) {
				++$locked;
				continue;
			}

			if ( ! WP_Post_Functions::wp_trash_post( $post_id ) ) {
				return WP_Error_Factory::create( 'bulk_post_trash', __( 'Error in moving the item to Trash.' ) );
			}

			++$trashed;
		}

		$counts = array( 'trashed' => $trashed, 'ids' => implode( ',', $post_ids ) );
		if ( $check_locks ) {
			$counts['locked'] = $locked;
		}

		return $counts;
	}

	public static function untrash( $post_ids ) {
		$untrashed = 0;

		foreach ( (array) $post_ids as $post_id ) {
			if ( ! WP_Capabilities_Functions::current_user_can( 'delete_post', $post_id ) ) {
				return WP_Error_Factory::create( 'bulk_post_untrash', __( 'Sorry, you are not allowed to restore this item from the Trash.' ) );
			}

			if ( ! WP_Post_Functions::wp_untrash_post( $post_id ) ) {
				return WP_Error_Factory::create( 'bulk_post_untrash', __( 'Error in restoring the item from Trash.' ) );
			}

			++$untrashed;
		}

		return array( 'untrashed' => $untrashed );
	}

	public static function delete( $post_ids, $attachments_only = false ) {
		$deleted = 0;
		foreach ( (array) $post_ids as $post_id ) {
			$post_del = $attachments_only ? null : \get_post( $post_id );

			if ( ! WP_Capabilities_Functions::current_user_can( 'delete_post', $post_id ) ) {
				return WP_Error_Factory::create( 'bulk_post_delete', __( 'Sorry, you are not allowed to delete this item.' ) );
			}

			if ( $attachments_only || 'attachment' === $post_del->post_type ) {
				if ( ! \wp_delete_attachment( $post_id ) ) {
					return WP_Error_Factory::create( 'bulk_post_delete', __( 'Error in deleting the attachment.' ) );
				}
			} else {
				if ( ! \wp_delete_post( $post_id ) ) {
					return WP_Error_Factory::create( 'bulk_post_delete', __( 'Error in deleting the item.' ) );
				}
			}
			++$deleted;
		}

		return array( 'deleted' => $deleted );
	}
}
