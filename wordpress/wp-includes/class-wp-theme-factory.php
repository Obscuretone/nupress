<?php
/**
 * Constructs WordPress theme objects.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Theme_Factory {
	public static function create( $theme_dir, $theme_root, $child = null, ?callable $create_error = null ): WP_Theme {
		return new WP_Theme( $theme_dir, $theme_root, $child, _wp_compose_instance_dependencies( array( 'wp_theme_directories' ) ), $create_error );
	}
}
