<?php
/**
 * Constructs REST server and route registration components.
 *
 * @package WordPress
 */

/** @internal */
final class WP_REST_Bootstrap_Factory {
	public static function create( $class, ...$args ): object {
		return new $class( ...$args );
	}

	public static function create_posts_controller( $post_type ): WP_REST_Posts_Controller {
		return new WP_REST_Posts_Controller( $post_type, _wp_compose_instance_dependencies( array( '@set' ) ) );
	}
}
