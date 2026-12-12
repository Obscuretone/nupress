<?php
/**
 * Database access for multisite site records.
 *
 * @package WordPress
 */

class WP_Site_Gateway {
	public static function insert( $wpdb, $data ) {
		return $wpdb->insert( $wpdb->blogs, $data );
	}

	public static function update( $wpdb, $site_id, $data ) {
		return $wpdb->update( $wpdb->blogs, $data, array( 'blog_id' => $site_id ) );
	}

	public static function find_metadata_ids( $wpdb, $site_id ) {
		return $wpdb->get_col( $wpdb->prepare( "SELECT meta_id FROM $wpdb->blogmeta WHERE blog_id = %d ", $site_id ) );
	}

	public static function delete( $wpdb, $site_id ) {
		return $wpdb->delete( $wpdb->blogs, array( 'blog_id' => $site_id ) );
	}

	public static function find_by_ids( $wpdb, $site_ids ) {
		return $wpdb->get_results( sprintf( "SELECT * FROM $wpdb->blogs WHERE blog_id IN (%s)", implode( ',', array_map( 'intval', $site_ids ) ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	public static function has_posts_table( $wpdb ) {
		return (bool) $wpdb->get_results( "DESCRIBE {$wpdb->posts}" );
	}

	public static function find_by_id( $wpdb, $site_id ) {
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->blogs} WHERE blog_id = %d LIMIT 1", $site_id ) );
	}

	public static function find_registration_site_ids_by_ip( $wpdb, $ip, $wild ) {
		return $wpdb->get_col(
			$wpdb->prepare(
				"SELECT blog_id FROM {$wpdb->registration_log} WHERE {$wpdb->registration_log}.IP LIKE %s",
				$wpdb->esc_like( $ip ) . ( ! empty( $wild ) ? '%' : '' )
			)
		);
	}
}
