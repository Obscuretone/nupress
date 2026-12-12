<?php
/**
 * Attach and detach media from posts.
 *
 * @package WordPress
 */

class WP_Media_Attachment_Transaction {
	public static function change_parent( $wpdb, $attachment_ids, $parent_id, $action = 'attach' ) {
		if ( ! $parent_id ) {
			return null;
		}

		if ( ! WP_Capabilities_Functions::current_user_can( 'edit_post', $parent_id ) ) {
			return WP_Error_Factory::create( 'media_parent_permission', __( 'Sorry, you are not allowed to edit this post.' ) );
		}

		$ids = array();

		foreach ( (array) $attachment_ids as $attachment_id ) {
			$attachment_id = (int) $attachment_id;

			if ( ! WP_Capabilities_Functions::current_user_can( 'edit_post', $attachment_id ) ) {
				continue;
			}

			$ids[] = $attachment_id;
		}

		if ( empty( $ids ) ) {
			return null;
		}

		$result = WP_Post_Gateway::set_attachment_parents( $wpdb, $ids, 'attach' === $action ? $parent_id : 0 );

		foreach ( $ids as $attachment_id ) {
			/**
			 * Fires when media is attached or detached from a post.
			 *
			 * @since 5.5.0
			 *
			 * @param string $action        Attach/detach action. Accepts 'attach' or 'detach'.
			 * @param int    $attachment_id The attachment ID.
			 * @param int    $parent_id     Attachment parent ID.
			 */
			do_action( 'wp_media_attach_action', $action, $attachment_id, $parent_id );

			\clean_attachment_cache( $attachment_id );
		}

		return $result;
	}
}
