<?php
/**
 * Implements functions declared in page.php.
 *
 * @package WordPress
 */

class WP_Build_Pages_Options_Connectors_Page_Functions {
	/** @see wp_register_options_connectors_route() */
	public static function wp_register_options_connectors_route( &$wp_options_connectors_routes, $path, $content_module = null, $route_module = null ) {
		$route = array( 'path' => $path );
		if ( ! empty( $content_module ) ) {
			$route['content_module'] = $content_module;
		}
		if ( ! empty( $route_module ) ) {
			$route['route_module'] = $route_module;
		}

		$wp_options_connectors_routes[] = $route;
	}

	/** @see wp_register_options_connectors_menu_item() */
	public static function wp_register_options_connectors_menu_item( &$wp_options_connectors_menu_items, $id, $label, $to, $parent_id = '', $parent_type = '' ) {
		$menu_item = array(
			'id'    => $id,
			'label' => $label,
			'to'    => $to,
		);

		if ( ! empty( $parent_id ) ) {
			$menu_item['parent'] = $parent_id;
		}

		if ( ! empty( $parent_type ) && in_array( $parent_type, array( 'drilldown', 'dropdown' ), true ) ) {
			$menu_item['parent_type'] = $parent_type;
		}

		$wp_options_connectors_menu_items[] = $menu_item;
	}

	/** @see wp_get_options_connectors_routes() */
	public static function wp_get_options_connectors_routes( &$wp_options_connectors_routes ) {
		return $wp_options_connectors_routes ?? array();
	}

	/** @see wp_get_options_connectors_menu_items() */
	public static function wp_get_options_connectors_menu_items( &$wp_options_connectors_menu_items ) {
		return $wp_options_connectors_menu_items ?? array();
	}

	/** @see wp_options_connectors_preload_data() */
	public static function wp_options_connectors_preload_data() {
		// Define paths to preload - same for all pages
		// This must exactly match the _fields list in packages/core-data/src/entities.js,
		// same fields in the same order, or the preload is never consumed.
		$preload_paths = array(
			'/?_fields=description,generate_animated_image_subsizes,gmt_offset,home,image_max_bit_depth,image_sizes,image_size_threshold,image_strip_meta,name,site_icon,site_icon_url,site_logo,timezone_string,url,page_for_posts,page_on_front,show_on_front',
			array( '/wp/v2/settings', 'OPTIONS' ),
		);

		// Use rest_preload_api_request to gather the preloaded data
		$preload_data = array_reduce(
			$preload_paths,
			'rest_preload_api_request',
			array()
		);

		// Register the preloading middleware with wp-api-fetch
		WP_Functions_Wp_Scripts_Functions::wp_add_inline_script(
			'wp-api-fetch',
			sprintf(
				'wp.apiFetch.use( wp.apiFetch.createPreloadingMiddleware( %s ) );',
				WP_Functions_Functions::wp_json_encode( $preload_data )
			),
			'after'
		);
	}

	/** @see wp_options_connectors_render_page() */
	public static function wp_options_connectors_render_page( &$hook_suffix, &$wp_options_connectors_menu_items, &$wp_options_connectors_routes ) {
		// Load build constants
		$build_constants = require __DIR__ . '/../../constants.php';

		// Set current screen
		WP_Admin_Screen_Functions::set_current_screen();

		// Remove unwanted deprecated handler
		WP_Plugin_Functions::remove_action( 'admin_head', 'wp_admin_bar_header' );

		// Remove unwanted scripts and styles that were enqueued during `admin_init`
		foreach ( \wp_scripts()->queue as $script ) {
			WP_Functions_Wp_Scripts_Functions::wp_dequeue_script( $script );
		}
		foreach ( \wp_styles()->queue as $style ) {
			WP_Functions_Wp_Styles_Functions::wp_dequeue_style( $style );
		}

		/**
		 * Fires when the options-connectors page is initialized so extensions can register routes and menu items.
		 */
		do_action( 'options-connectors_init' );

		// Enqueue command palette assets for boot-based pages
		if ( function_exists( 'wp_enqueue_command_palette_assets' ) ) {
			WP_Script_Loader_Functions::wp_enqueue_command_palette_assets();
		}

		// Preload REST API data
		WP_Build_Pages_Options_Connectors_Page_Functions::wp_options_connectors_preload_data();

		// Get all registered routes and menu items
		$menu_items = WP_Build_Pages_Options_Connectors_Page_Functions::wp_get_options_connectors_menu_items( $wp_options_connectors_menu_items );
		$routes = WP_Build_Pages_Options_Connectors_Page_Functions::wp_get_options_connectors_routes( $wp_options_connectors_routes );

		// Get boot module asset file for dependencies. Plugins that build their own
		// boot module use it; everyone else falls back to the copy bundled with Core.
		$asset_file = ABSPATH . WPINC . '/js/dist/script-modules/boot/index.min.asset.php';
		if ( ! file_exists( $asset_file ) ) {
			$asset_file = ABSPATH . WPINC . '/js/dist/script-modules/boot/index.min.asset.php';
		}
		if ( file_exists( $asset_file ) ) {
			$asset = require $asset_file;

			// This script serves two purposes:
			// 1. It ensures all the globals that are made available to the modules are loaded.
			// 2. It initializes the boot module as an inline script.
			WP_Functions_Wp_Scripts_Functions::wp_register_script( 'options-connectors-prerequisites', '', $asset['dependencies'], $asset['version'], true );

			// Add inline script to initialize the app
			$init_modules = [];
			WP_Functions_Wp_Scripts_Functions::wp_add_inline_script(
				'options-connectors-prerequisites',
				sprintf(
					'import("@wordpress/boot").then(mod => mod.init({mountId: "%s", menuItems: %s, routes: %s, initModules: %s, dashboardLink: "%s"}));',
					'options-connectors-app',
					WP_Functions_Functions::wp_json_encode( $menu_items, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES ),
					WP_Functions_Functions::wp_json_encode( $routes, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES ),
					WP_Functions_Functions::wp_json_encode( $init_modules, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES ),
					WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::admin_url( '/' ) )
				)
			);

			// Register prerequisites style by filtering script dependencies to find registered styles
			$style_dependencies = array_filter(
				$asset['dependencies'],
				function ( $handle ) {
					return WP_Functions_Wp_Styles_Functions::wp_style_is( $handle, 'registered' );
				}
			);
			WP_Functions_Wp_Styles_Functions::wp_register_style( 'options-connectors-prerequisites', false, $style_dependencies, $asset['version'] );

			// Build dependencies for options-connectors module
			$boot_dependencies = array(
				array(
					'import' => 'static',
					'id'     => '@wordpress/boot',
				),
			);

			// Add init modules as static dependencies
				// No init modules configured

			// Add all registered routes as dependencies
			foreach ( $routes as $route ) {
				if ( isset( $route['route_module'] ) ) {
					$boot_dependencies[] = array(
						'import' => 'static',
						'id'     => $route['route_module'],
					);
				}
				if ( isset( $route['content_module'] ) ) {
					$boot_dependencies[] = array(
						'import' => 'dynamic',
						'id'     => $route['content_module'],
					);
				}
			}

			/**
			 * Filters the boot script-module dependencies for the
			 * options-connectors page.
			 *
			 * Surfaces extending this page can append entries to the boot
			 * dependency list. Each entry is an array with 'import' (string
			 * 'static' or 'dynamic') and 'id' (script-module handle) keys.
			 *
			 * @param array $boot_dependencies Boot dependencies for the page.
			 */
			$boot_dependencies = apply_filters(
				'options-connectors_boot_dependencies',
				$boot_dependencies
			);

			// Dummy script module to ensure dependencies are loaded
			WP_Script_Modules_Functions::wp_register_script_module(
				'options-connectors',
				$build_constants['build_url'] . 'pages/options-connectors/loader.js',
				$boot_dependencies
			);

			// Enqueue the boot scripts and styles
			WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'options-connectors-prerequisites' );
			WP_Script_Modules_Functions::wp_enqueue_script_module( 'options-connectors' );
			WP_Functions_Wp_Styles_Functions::wp_enqueue_style( 'options-connectors-prerequisites' );
		}

		// Output the HTML
		?>
	<!DOCTYPE html>
	<html <?php WP_General_Template_Functions::language_attributes(); ?>>
	<head>
		<meta charset="<?php WP_General_Template_Functions::bloginfo( 'charset' ); ?>">
		<meta name="viewport" content="width=device-width, initial-scale=1">
		<title><?php echo WP_Formatting_Functions::esc_html( WP_Admin_Plugin_Functions::get_admin_page_title() ); ?></title>
		<style>
			html {
				background: #f1f1f1;
				color: #444;
				font-family: -apple-system, system-ui, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
				font-size: 13px;
				line-height: 1.4em;
			}
			body {
				margin: 0;
			}
			#wpadminbar { display: none; }
		</style>
	<?php
		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$hook_suffix = 'options-connectors';

		// BEGIN see wp-admin/admin-header.php
		WP_Script_Loader_Functions::print_admin_styles();
		WP_Script_Loader_Functions::print_head_scripts();

		/** This action is documented in wp-admin/admin-header.php */
		do_action( "admin_head-{$hook_suffix}" ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores

		/** This action is documented in wp-admin/admin-header.php */
		do_action( 'admin_head' );
		// END see wp-admin/admin-header.php
		?>
	</head>
	<body class="options-connectors no-js">
	<?php
		// BEGIN see wp-admin/admin-header.php
		?>
	<script type="text/javascript">
		document.body.className = document.body.className.replace( 'no-js', 'js' );
	</script>
	<?php
		// END see wp-admin/admin-header.php
		?>
		<div class="wrap hide-if-js" style="margin: 20px;">
			<h1 class="wp-heading-inline"><?php echo WP_Formatting_Functions::esc_html( WP_Admin_Plugin_Functions::get_admin_page_title() ); ?></h1>
			<?php
				WP_Functions_Functions::wp_admin_notice(
					__( 'This screen requires JavaScript. Enable JavaScript in your browser settings and reload the page.' ),
					array( 'type' => 'error' )
				);
				?>
		</div>
		<div id="options-connectors-app" style="height: 100vh; box-sizing: border-box;"></div>
	<?php
		// BEGIN see wp-admin/admin-footer.php

		/** This action is documented in wp-admin/admin-footer.php */
		do_action( 'admin_footer', $hook_suffix );

		// Print import map first so it's available for inline scripts
		\wp_script_modules()->print_import_map();
		WP_Script_Loader_Functions::print_footer_scripts();
		\wp_script_modules()->print_enqueued_script_modules();
		\wp_script_modules()->print_script_module_preloads();
		\wp_script_modules()->print_script_module_data();

		/** This action is documented in wp-admin/admin-footer.php */
		do_action( "admin_footer-{$hook_suffix}" ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores
		// END see wp-admin/admin-footer.php
		?>
	</body>
	</html>
	<?php
		exit;
	}

	/** @see wp_options_connectors_intercept_render() */
	public static function wp_options_connectors_intercept_render( &$request_get, &$hook_suffix, &$wp_options_connectors_menu_items, &$wp_options_connectors_routes ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $request_get['page'] ) && 'options-connectors' === $request_get['page'] ) {
			// The page renders outside the menu page callback flow, so it must
			// enforce authentication and capability checks itself. Without this,
			// any admin entry point firing `admin_init` (such as admin-post.php,
			// which serves logged-out requests) would render the page for
			// unauthenticated visitors.
			if ( ! is_user_logged_in() ) {
				auth_redirect();
			}

			if ( ! WP_Capabilities_Functions::current_user_can( 'manage_options' ) ) {
				WP_Functions_Functions::wp_die(
					__( 'Sorry, you are not allowed to access this page.' ),
					403
				);
			}

			WP_Build_Pages_Options_Connectors_Page_Functions::wp_options_connectors_render_page( $hook_suffix, $wp_options_connectors_menu_items, $wp_options_connectors_routes );
			exit;
		}
	}
}
