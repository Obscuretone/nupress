<?php
/**
 * Database access for network records.
 *
 * @package WordPress
 */

class WP_Network_Gateway {
	public static function find_by_id( $wpdb, $network_id ) {
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->site} WHERE id = %d LIMIT 1", $network_id ) );
	}

	public static function find_by_ids( $wpdb, $network_ids ) {
		return $wpdb->get_results( sprintf( "SELECT $wpdb->site.* FROM $wpdb->site WHERE id IN (%s)", implode( ',', array_map( 'intval', $network_ids ) ) ) );
	}

	public static function insert( $wpdb, $data ) {
		return $wpdb->insert( $wpdb->site, $data );
	}
}
