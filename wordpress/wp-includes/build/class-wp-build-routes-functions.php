<?php
/**
 * Implements functions declared in routes.php.
 *
 * @package WordPress
 */

class WP_Build_Routes_Functions {
	/** Returns the version and URL from the generated build metadata. */
	public static function get_build_constants(): array {
		return _wp_read_generated_manifest( __DIR__ . '/constants.php' );
	}

	/** @see wp_register_page_routes() */
	public static function wp_register_page_routes( $page_routes, $register_function_name ) {
		// Load build constants
		$build_constants = self::get_build_constants();

		foreach ( $page_routes as $route ) {
			$content_handle = null;
			$route_handle = null;

			// Register content module if exists
			if ( $route['has_content'] ) {
				$content_asset_path = __DIR__ . "/routes/{$route['name']}/content.min.asset.php";
				if ( file_exists( $content_asset_path ) ) {
					$content_asset = _wp_read_generated_manifest( $content_asset_path );
					$content_handle = 'wp/routes/' . $route['name'] . '/content';
					$extension = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '.js' : '.min.js';
					// Deregister first to override any previously registered version
					// (e.g., Core's default modules when running as a plugin).
					WP_Script_Modules_Functions::wp_deregister_script_module( $content_handle );
					WP_Script_Modules_Functions::wp_register_script_module(
						$content_handle,
						$build_constants['build_url'] . 'routes/' . $route['name'] . '/content' . $extension,
						$content_asset['module_dependencies'] ?? array(),
						$content_asset['version'] ?? false
					);
				}
			}

			// Register route module if exists
			if ( $route['has_route'] ) {
				$route_asset_path = __DIR__ . "/routes/{$route['name']}/route.min.asset.php";
				if ( file_exists( $route_asset_path ) ) {
					$route_asset = _wp_read_generated_manifest( $route_asset_path );
					$route_handle = 'wp/routes/' . $route['name'] . '/route';
					$extension = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '.js' : '.min.js';
					// Deregister first to override any previously registered version
					// (e.g., Core's default modules when running as a plugin).
					WP_Script_Modules_Functions::wp_deregister_script_module( $route_handle );
					WP_Script_Modules_Functions::wp_register_script_module(
						$route_handle,
						$build_constants['build_url'] . 'routes/' . $route['name'] . '/route' . $extension,
						$route_asset['module_dependencies'] ?? array(),
						$route_asset['version'] ?? false
					);
				}
			}

			// Register route with page
			if ( function_exists( $register_function_name ) ) {
				call_user_func( $register_function_name, $route['path'], $content_handle, $route_handle );
			}
		}
	}

	/** @see wp_register_options_connectors_page_routes() */
	public static function wp_register_options_connectors_page_routes( &$wp_options_connectors_routes_data ) {
		WP_Build_Routes_Functions::wp_register_page_routes( $wp_options_connectors_routes_data, 'wp_register_options_connectors_route' );
	}

	/** @see wp_register_options_connectors_wp_admin_page_routes() */
	public static function wp_register_options_connectors_wp_admin_page_routes( &$wp_options_connectors_routes_data ) {
		WP_Build_Routes_Functions::wp_register_page_routes( $wp_options_connectors_routes_data, 'wp_register_options_connectors_wp_admin_route' );
	}

	/** @see wp_register_font_library_page_routes() */
	public static function wp_register_font_library_page_routes( &$wp_font_library_routes_data ) {
		WP_Build_Routes_Functions::wp_register_page_routes( $wp_font_library_routes_data, 'wp_register_font_library_route' );
	}

	/** @see wp_register_font_library_wp_admin_page_routes() */
	public static function wp_register_font_library_wp_admin_page_routes( &$wp_font_library_routes_data ) {
		WP_Build_Routes_Functions::wp_register_page_routes( $wp_font_library_routes_data, 'wp_register_font_library_wp_admin_route' );
	}
}
