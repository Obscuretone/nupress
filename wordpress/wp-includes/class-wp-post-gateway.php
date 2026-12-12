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

	public static function update( $wpdb, $post_id, $fields ) {
		return $wpdb->update( $wpdb->posts, $fields, array( 'ID' => $post_id ) );
	}

	public static function insert( $wpdb, $fields ) {
		return $wpdb->insert( $wpdb->posts, $fields );
	}

	public static function delete( $wpdb, $post_id ) {
		return $wpdb->delete( $wpdb->posts, array( 'ID' => $post_id ) );
	}

	public static function find_by_id( $wpdb, $post_id ) {
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $wpdb->posts WHERE ID = %d", $post_id ) );
	}

	public static function find_instance_row( $wpdb, $post_id ) {
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $wpdb->posts WHERE ID = %d LIMIT 1", $post_id ) );
	}

	public static function find_existing_id( $wpdb, $post_id ) {
		return $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM $wpdb->posts WHERE ID = %d", $post_id ) );
	}

	public static function find_children_by_type( $wpdb, $post_id, $post_type ) {
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $wpdb->posts WHERE post_parent = %d AND post_type = %s", $post_id, $post_type ) );
	}

	public static function reparent_children_by_type( $wpdb, $post_id, $parent_id, $post_type ) {
		return $wpdb->update(
			$wpdb->posts,
			array( 'post_parent' => $parent_id ),
			array( 'post_parent' => $post_id, 'post_type' => $post_type )
		);
	}

	public static function find_revision_ids( $wpdb, $post_id ) {
		return $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM $wpdb->posts WHERE post_parent = %d AND post_type = 'revision'", $post_id ) );
	}

	public static function find_meta_ids( $wpdb, $post_id ) {
		return $wpdb->get_col( $wpdb->prepare( "SELECT meta_id FROM $wpdb->postmeta WHERE post_id = %d ", $post_id ) );
	}

	public static function find_other_attachment_thumbnail( $wpdb, $post_id, $thumbnail ) {
		return $wpdb->get_row( $wpdb->prepare( "SELECT meta_id FROM $wpdb->postmeta WHERE meta_key = '_wp_attachment_metadata' AND meta_value LIKE %s AND post_id <> %d", '%' . $wpdb->esc_like( $thumbnail ) . '%', $post_id ) );
	}
}
