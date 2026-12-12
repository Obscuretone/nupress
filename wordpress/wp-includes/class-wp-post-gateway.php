<?php
/**
 * Database access for posts.
 *
 * @package WordPress
 */

class WP_Post_Gateway {
	public static function get_author_id( $wpdb, $post_id ) {
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT post_author FROM $wpdb->posts WHERE ID = %d LIMIT 1",
				$post_id
			)
		);
	}

	public static function clear_pending_pings( $wpdb, $post_id ) {
		return $wpdb->update( $wpdb->posts, array( 'to_ping' => '' ), array( 'ID' => $post_id ) );
	}

	public static function remove_pending_ping( $wpdb, $post_id, $url ) {
		return $wpdb->query( $wpdb->prepare( "UPDATE $wpdb->posts SET to_ping = TRIM(REPLACE(to_ping, %s, '')) WHERE ID = %d", $url, $post_id ) );
	}

	public static function append_sent_ping( $wpdb, $post_id, $url ) {
		return $wpdb->query( $wpdb->prepare( "UPDATE $wpdb->posts SET pinged = CONCAT(pinged, '\n', %s) WHERE ID = %d", $url, $post_id ) );
	}

	public static function update_comment_count( $wpdb, $post_id, $count ) {
		return $wpdb->update( $wpdb->posts, array( 'comment_count' => $count ), array( 'ID' => $post_id ) );
	}
}
