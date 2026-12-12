<?php
/**
 * Constructs role managers and individual roles.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Role_Factory {
	public static function create_roles(): WP_Roles {
		return new WP_Roles( null, _wp_compose_instance_dependencies( array( 'wp_user_roles', 'wpdb' ) ) );
	}

	public static function create_role( $role, $capabilities ): WP_Role {
		return new WP_Role( $role, $capabilities );
	}
}
