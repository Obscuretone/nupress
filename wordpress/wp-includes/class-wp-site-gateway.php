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

	public static function find_by_alternate_domain_and_path( $wpdb, $alternate_domain, $domain, $path ) {
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $wpdb->blogs WHERE domain IN (%s,%s) AND path = %s ORDER BY CHAR_LENGTH(domain) DESC", $alternate_domain, $domain, $path ) );
	}

	public static function find_by_domain_and_path( $wpdb, $domain, $path ) {
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $wpdb->blogs WHERE domain = %s AND path = %s", $domain, $path ) );
	}

	public static function find_by_alternate_domain( $wpdb, $alternate_domain, $domain ) {
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $wpdb->blogs WHERE domain IN (%s,%s) ORDER BY CHAR_LENGTH(domain) DESC", $alternate_domain, $domain ) );
	}

	public static function find_by_domain( $wpdb, $domain ) {
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $wpdb->blogs WHERE domain = %s", $domain ) );
	}

	public static function find_legacy_status_value( $wpdb, $pref, $id ) {
		return $wpdb->get_var( $wpdb->prepare( "SELECT %s FROM {$wpdb->blogs} WHERE blog_id = %d", $pref, $id ) );
	}

	public static function find_recent_public_sites( $wpdb, $network_id, $start, $quantity ) {
		return $wpdb->get_results( $wpdb->prepare( "SELECT blog_id, domain, path FROM $wpdb->blogs WHERE site_id = %d AND public = '1' AND archived = '0' AND mature = '0' AND spam = '0' AND deleted = '0' AND last_updated != '0000-00-00 00:00:00' ORDER BY last_updated DESC limit %d, %d", $network_id, $start, $quantity ), ARRAY_A );
	}

	public static function insert_registration_record( $wpdb, $data ) {
		return $wpdb->insert( $wpdb->registration_log, $data );
	}

	public static function find_legacy_public_sites( $wpdb, $network_id ) {
		return $wpdb->get_results( $wpdb->prepare( "SELECT blog_id, domain, path FROM $wpdb->blogs WHERE site_id = %d AND public = '1' AND archived = '0' AND mature = '0' AND spam = '0' AND deleted = '0' ORDER BY registered DESC", $network_id ), ARRAY_A );
	}

	public static function find_registered_domain( $wpdb, $domain ) {
		return $wpdb->get_var( $wpdb->prepare( "SELECT domain FROM $wpdb->blogs WHERE domain = %s LIMIT 1", $domain ) );
	}
}
