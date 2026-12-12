<?php
/**
 * Constructs the default WordPress database instance.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Database_Factory {
	public static function create( $user, #[\SensitiveParameter] $password, $name, $host ): wpdb {
		return new wpdb( $user, $password, $name, $host, _wp_compose_instance_dependencies( array( 'EZSQL_ERROR', 'required_mysql_version' ) ) );
	}
}
