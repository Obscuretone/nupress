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

	public static function find_child_ids( $wpdb, $comment_id ) {
		return $wpdb->get_col( $wpdb->prepare( "SELECT comment_ID FROM $wpdb->comments WHERE comment_parent = %d", $comment_id ) );
	}

	public static function reparent_children( $wpdb, $comment_id, $parent_id ) {
		return $wpdb->update( $wpdb->comments, array( 'comment_parent' => $parent_id ), array( 'comment_parent' => $comment_id ) );
	}

	public static function find_meta_ids( $wpdb, $comment_id ) {
		return $wpdb->get_col( $wpdb->prepare( "SELECT meta_id FROM $wpdb->commentmeta WHERE comment_id = %d", $comment_id ) );
	}

	public static function delete( $wpdb, $comment_id ) {
		return $wpdb->delete( $wpdb->comments, array( 'comment_ID' => $comment_id ) );
	}

	public static function insert( $wpdb, $fields ) {
		return $wpdb->insert( $wpdb->comments, $fields );
	}

	public static function update( $wpdb, $comment_id, $fields ) {
		return $wpdb->update( $wpdb->comments, $fields, array( 'comment_ID' => $comment_id ) );
	}

	public static function find_by_ids( $wpdb, $comment_ids ) {
		return $wpdb->get_results( sprintf( "SELECT $wpdb->comments.* FROM $wpdb->comments WHERE comment_ID IN (%s)", implode( ',', array_map( 'intval', $comment_ids ) ) ) );
	}

	public static function count_approved_for_post( $wpdb, $post_id ) {
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $wpdb->comments WHERE comment_post_ID = %d AND comment_approved = '1' AND comment_type NOT IN ( 'note', 'reaction' )", $post_id ) );
	}
}
