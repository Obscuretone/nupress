<?php
/**
 * Database access for comments.
 *
 * @package WordPress
 */

class WP_Comment_Gateway {
	/**
	 * Checks whether a comment on a post already uses the supplied author URL.
	 *
	 * @param wpdb   $wpdb        WordPress database abstraction object.
	 * @param int    $post_id     Post ID.
	 * @param string $author_url  Comment author URL.
	 * @return bool Whether a matching comment exists.
	 */
	public static function has_comment_from_url( $wpdb, $post_id, $author_url ) {
		return (bool) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM $wpdb->comments WHERE comment_post_ID = %d AND comment_author_url = %s",
				$post_id,
				$author_url
			)
		);
	}
}
