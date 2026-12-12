<?php
/**
 * Constructs user objects with the database dependency for the current request.
 *
 * @package WordPress
 */

/** @internal */
final class WP_User_Factory {
	public static function create( $id = 0, $name = '', $site_id = 0 ): WP_User {
		return new WP_User( $id, $name, $site_id, _wp_compose_instance_dependencies( array( 'wpdb' ) ) );
	}
}
