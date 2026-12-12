<?php
/**
 * Constructs Customizer managers, components, and controls.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Customize_Factory {
	public static function create( $class, ...$args ): object {
		return new $class( ...$args );
	}

	public static function create_manager( array $args ): WP_Customize_Manager {
		return new WP_Customize_Manager( $args, _wp_compose_instance_dependencies( array( '@request', '_registered_pages', 'pagenow', 'wpdb' ) ) );
	}
}
