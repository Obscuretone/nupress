<?php
/**
 * Database access for bookmarks.
 *
 * @package WordPress
 */

class WP_Bookmark_Gateway {
	public static function find_owner_link_ids( $wpdb, $user_id ) {
		return $wpdb->get_col( $wpdb->prepare( "SELECT link_id FROM $wpdb->links WHERE link_owner = %d", $user_id ) );
	}

	public static function reassign_owner_links( $wpdb, $user_id, $new_owner_id ) {
		return $wpdb->update( $wpdb->links, array( 'link_owner' => $new_owner_id ), array( 'link_owner' => $user_id ) );
	}

	public static function update( $wpdb, $link_id, $fields ) {
		return $wpdb->update( $wpdb->links, $fields, array( 'link_id' => $link_id ) );
	}

	public static function has_owner_links( $wpdb, $user_id ) {
		return (bool) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT link_id FROM {$wpdb->links}
				WHERE link_owner = %d
				LIMIT 1",
				$user_id
			)
		);
	}

	public static function insert( $wpdb, $fields ) {
		return $wpdb->insert( $wpdb->links, $fields );
	}

	public static function delete( $wpdb, $link_id ) {
		return $wpdb->delete( $wpdb->links, array( 'link_id' => $link_id ) );
	}
}
