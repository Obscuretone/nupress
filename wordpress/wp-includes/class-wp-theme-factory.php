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

	/** @param class-string<Walker> $class */
	public static function create_walker( string $class ): Walker {
		return new $class();
	}

	public static function create_comment_walker(): Walker_Comment {
		return new Walker_Comment( _wp_compose_instance_dependencies( array( '@set' ) ) );
	}

	public static function create_custom_image_header( $admin_head_callback, $admin_preview_callback ): Custom_Image_Header {
		return new Custom_Image_Header( $admin_head_callback, $admin_preview_callback, _wp_compose_instance_dependencies( array( '@request', '_wp_default_headers' ) ) );
	}

	public static function create_custom_background( $admin_head_callback, $admin_preview_callback ): Custom_Background {
		return new Custom_Background( $admin_head_callback, $admin_preview_callback, _wp_request_environment() );
	}
}
