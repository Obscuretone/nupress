<?php
/**
 * Implements the functions in ms-network.php.
 *
 * @package WordPress
 */

class WP_MS_Network_Functions {
	/** @see get_network() */
	public static function get_network( &$current_site, $network = null, ?callable $create_network = null ) {
		$create_network ??= array( WP_Multisite_Factory::class, 'create_network' );

		if ( empty( $network ) && isset( $current_site ) ) {
			$network = $current_site;
		}

		if ( $network instanceof WP_Network ) {
			$_network = $network;
		} elseif ( is_object( $network ) ) {
			$_network = $create_network( $network );
		} else {
			$_network = WP_Network::get_instance( $network );
		}

		if ( ! $_network ) {
			return null;
		}

		/**
		 * Fires after a network is retrieved.
		 *
		 * @since 4.6.0
		 *
		 * @param WP_Network $_network Network data.
		 */
		$_network = apply_filters( 'get_network', $_network );

		return $_network;
	}

	/** @see get_networks() */
	public static function get_networks( $args = array(), ?callable $create_query = null ) {
		$create_query ??= array( WP_Query_Factory::class, 'create_network_query' );

		$query = $create_query( '' );

		return $query->query( $args );
	}

	/** @see clean_network_cache() */
	public static function clean_network_cache( &$_wp_suspend_cache_invalidation, $ids ) {
		if ( ! empty( $_wp_suspend_cache_invalidation ) ) {
			return;
		}

		$network_ids = (array) $ids;
		wp_cache_delete_multiple( $network_ids, 'networks' );

		foreach ( $network_ids as $id ) {
			/**
			 * Fires immediately after a network has been removed from the object cache.
			 *
			 * @since 4.6.0
			 *
			 * @param int $id Network ID.
			 */
			do_action( 'clean_network_cache', $id );
		}

		WP_Functions_Functions::wp_cache_set_last_changed( 'networks' );
	}

	/** @see update_network_cache() */
	public static function update_network_cache( $networks ) {
		$data = array();
		foreach ( (array) $networks as $network ) {
			$data[ $network->id ] = $network;
		}
		wp_cache_add_multiple( $data, 'networks' );
	}

	/** @see _prime_network_caches() */
	public static function _prime_network_caches( &$wpdb, $network_ids ) {
		$non_cached_ids = WP_Functions_Functions::_get_non_cached_ids( $network_ids, 'networks' );
		if ( ! empty( $non_cached_ids ) ) {
			$fresh_networks = $wpdb->get_results( sprintf( "SELECT $wpdb->site.* FROM $wpdb->site WHERE id IN (%s)", implode( ',', array_map( 'intval', $non_cached_ids ) ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

			WP_MS_Network_Functions::update_network_cache( $fresh_networks );
		}
	}

	/** Registers the public functions declared by ms-network.php. */
	public static function register_legacy_functions(): void {
		static $registered = false;

		if ( $registered ) {
			return;
		}

		$registered = true;

		/**
		 * Retrieves network data given a network ID or network object.
		 *
		 * Network data will be cached and returned after being passed through a filter.
		 * If the provided network is empty, the current network global will be used.
		 *
		 * @since 4.6.0
		 *
		 * @global WP_Network $current_site
		 *
		 * @param WP_Network|int|null $network Optional. Network to retrieve. Default is the current network.
		 * @return WP_Network|null The network object or null if not found.
		 */
		function get_network( $network = null ) {
			global $current_site;

			return WP_MS_Network_Functions::get_network( $current_site, $network );
		}

		/**
		 * Retrieves a list of networks.
		 *
		 * @since 4.6.0
		 *
		 * @param string|array $args Optional. Array or string of arguments. See WP_Network_Query::parse_query()
		 *                           for information on accepted arguments. Default empty array.
		 * @return WP_Network[]|int[]|int List of WP_Network objects, a list of network IDs when 'fields' is set
		 *                                to 'ids', or the number of networks when 'count' is passed as a query var.
		 *
		 * @phpstan-return (
		 *     $args is array{ count: true, ... } ? int : (
		 *         $args is array{ fields: 'ids', ... } ? int[] : array<int, WP_Network>
		 *     )
		 * )
		 */
		function get_networks( $args = array() ) {
			return WP_MS_Network_Functions::get_networks( $args );
		}

		/**
		 * Removes a network from the object cache.
		 *
		 * @since 4.6.0
		 *
		 * @global bool $_wp_suspend_cache_invalidation
		 *
		 * @param int|array $ids Network ID or an array of network IDs to remove from cache.
		 */
		function clean_network_cache( $ids ) {
			global $_wp_suspend_cache_invalidation;

			return WP_MS_Network_Functions::clean_network_cache( $_wp_suspend_cache_invalidation, $ids );
		}

		/**
		 * Updates the network cache of given networks.
		 *
		 * Will add the networks in $networks to the cache. If network ID already exists
		 * in the network cache then it will not be updated. The network is added to the
		 * cache using the network group with the key using the ID of the networks.
		 *
		 * @since 4.6.0
		 *
		 * @param array $networks Array of network row objects.
		 */
		function update_network_cache( $networks ) {
			return WP_MS_Network_Functions::update_network_cache( $networks );
		}

		/**
		 * Adds any networks from the given IDs to the cache that do not already exist in cache.
		 *
		 * @since 4.6.0
		 * @since 6.1.0 This function is no longer marked as "private".
		 *
		 * @see update_network_cache()
		 * @global wpdb $wpdb WordPress database abstraction object.
		 *
		 * @param array $network_ids Array of network IDs.
		 */
		function _prime_network_caches( $network_ids ) {
			global $wpdb;

			return WP_MS_Network_Functions::_prime_network_caches( $wpdb, $network_ids );
		}
	}
}
