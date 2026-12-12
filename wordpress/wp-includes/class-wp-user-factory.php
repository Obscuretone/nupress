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

	public static function create_session_manager( $class, $user_id ): object {
		// Preserve access to protected constructors on custom session managers.
		static $create = null;
		$create ??= Closure::bind(
			static function ( $class, $user_id ): object {
				return new $class( $user_id );
			},
			null,
			WP_Session_Tokens::class
		);

		return $create( $class, $user_id );
	}

	public static function create_user_request( $post ): WP_User_Request {
		return new WP_User_Request( $post );
	}
}
