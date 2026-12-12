<?php
/**
 * Hydrates site and network objects from database or cached rows.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Multisite_Factory {
	public static function create_site( $data ): WP_Site {
		return new WP_Site( $data );
	}

	public static function create_network( $data ): WP_Network {
		return new WP_Network( $data );
	}
}
