<?php
/**
 * Database access for network options.
 *
 * @package WordPress
 */

class WP_Network_Option_Gateway {
	public static function find_values( $wpdb, $network_id, $options ) {
		$query_args   = $options;
		$query_args[] = $network_id;

		return $wpdb->get_results(
			$wpdb->prepare(
				sprintf(
					"SELECT meta_key, meta_value FROM $wpdb->sitemeta WHERE meta_key IN (%s) AND site_id = %s",
					implode( ',', array_fill( 0, count( $options ), '%s' ) ),
					'%d'
				),
				$query_args
			)
		);
	}

	public static function delete_expired_transients( $wpdb, $now ) {
		return $wpdb->query(
			$wpdb->prepare(
				"DELETE a, b FROM {$wpdb->sitemeta} a, {$wpdb->sitemeta} b
			WHERE a.meta_key LIKE %s
			AND a.meta_key NOT LIKE %s
			AND b.meta_key = CONCAT( '_site_transient_timeout_', SUBSTRING( a.meta_key, 17 ) )
			AND b.meta_value < %d",
				$wpdb->esc_like( '_site_transient_' ) . '%',
				$wpdb->esc_like( '_site_transient_timeout_' ) . '%',
				$now
			)
		);
	}

	public static function find_value_row( $wpdb, $network_id, $option ) {
		return $wpdb->get_row( $wpdb->prepare( "SELECT meta_value FROM $wpdb->sitemeta WHERE meta_key = %s AND site_id = %d", $option, $network_id ) );
	}

	public static function find_id_row( $wpdb, $network_id, $option ) {
		return $wpdb->get_row( $wpdb->prepare( "SELECT meta_id FROM {$wpdb->sitemeta} WHERE meta_key = %s AND site_id = %d", $option, $network_id ) );
	}

	public static function insert( $wpdb, $network_id, $option, $serialized_value ) {
		return $wpdb->insert(
			$wpdb->sitemeta,
			array(
				'site_id'    => $network_id,
				'meta_key'   => $option,
				'meta_value' => $serialized_value,
			)
		);
	}

	public static function delete( $wpdb, $network_id, $option ) {
		return $wpdb->delete(
			$wpdb->sitemeta,
			array(
				'meta_key' => $option,
				'site_id'  => $network_id,
			)
		);
	}

	public static function update( $wpdb, $network_id, $option, $serialized_value ) {
		return $wpdb->update(
			$wpdb->sitemeta,
			array( 'meta_value' => $serialized_value ),
			array(
				'site_id'  => $network_id,
				'meta_key' => $option,
			)
		);
	}

	public static function has_legacy_subdomain_install( $wpdb ) {
		return (bool) $wpdb->get_var( "SELECT meta_value FROM $wpdb->sitemeta WHERE site_id = 1 AND meta_key = 'subdomain_install'" );
	}
}
