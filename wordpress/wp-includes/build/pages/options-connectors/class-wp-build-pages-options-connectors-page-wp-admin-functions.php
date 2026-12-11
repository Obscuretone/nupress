<?php
/**
 * Implements functions declared in page-wp-admin.php.
 *
 * @package WordPress
 */

class WP_Build_Pages_Options_Connectors_Page_Wp_Admin_Functions {
	/** @see wp_register_options_connectors_wp_admin_route() */
	public static function wp_register_options_connectors_wp_admin_route( &$wp_options_connectors_wp_admin_routes, $path, $content_module = null, $route_module = null ) {
		$route = array( 'path' => $path );
		if ( ! empty( $content_module ) ) {
			$route['content_module'] = $content_module;
		}
		if ( ! empty( $route_module ) ) {
			$route['route_module'] = $route_module;
		}

		$wp_options_connectors_wp_admin_routes[] = $route;
	}

	/** @see wp_register_options_connectors_wp_admin_menu_item() */
	public static function wp_register_options_connectors_wp_admin_menu_item( &$wp_options_connectors_wp_admin_menu_items, $id, $label, $to, $parent_id = '' ) {
		$menu_item = array(
			'id'    => $id,
			'label' => $label,
			'to'    => $to,
		);

		if ( ! empty( $parent_id ) ) {
			$menu_item['parent'] = $parent_id;
		}

		$wp_options_connectors_wp_admin_menu_items[] = $menu_item;
	}

	/** @see wp_get_options_connectors_wp_admin_routes() */
	public static function wp_get_options_connectors_wp_admin_routes( &$wp_options_connectors_wp_admin_routes ) {
		return $wp_options_connectors_wp_admin_routes ?? array();
	}

	/** @see wp_get_options_connectors_wp_admin_menu_items() */
	public static function wp_get_options_connectors_wp_admin_menu_items( &$wp_options_connectors_wp_admin_menu_items ) {
		return $wp_options_connectors_wp_admin_menu_items ?? array();
	}

	/** @see wp_options_connectors_wp_admin_preload_data() */
	public static function wp_options_connectors_wp_admin_preload_data() {
		// Define paths to preload - same for all pages
		// This must exactly match the _fields list in packages/core-data/src/entities.js,
		// same fields in the same order, or the preload is never consumed.
		$preload_paths = array(
			'/?_fields=description,generate_animated_image_subsizes,gmt_offset,home,image_max_bit_depth,image_sizes,image_size_threshold,image_strip_meta,name,site_icon,site_icon_url,site_logo,timezone_string,url,page_for_posts,page_on_front,show_on_front',
			array( '/wp/v2/settings', 'OPTIONS' ),
		);

		/**
		 * Filters the REST API paths preloaded for this page.
		 *
		 * Each entry is either a string path (GET) or a `[ path, method ]` tuple.
		 * Pages that know which requests their JS will issue on mount can add
		 * them here so the responses are embedded in the initial HTML rather
		 * than fetched over the network after hydration.
		 *
		 * @param array<string|string[]> $preload_paths Paths to preload.
		 */
		$preload_paths = apply_filters( 'wp_options_connectors_wp_admin_preload_paths', $preload_paths );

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

	/** @see wp_options_connectors_wp_admin_enqueue_scripts() */
	public static function wp_options_connectors_wp_admin_enqueue_scripts( &$request_get, &$wp_options_connectors_wp_admin_routes, $hook_suffix ) {
		// Check all possible ways this page can be accessed:
		// 1. Menu page via admin.php?page=options-connectors-wp-admin (plugin)
		// 2. Direct file via options-connectors.php (Core) - screen ID will be 'options-connectors'
		$current_screen = \get_current_screen();
		$is_our_page = (
			( isset( $request_get['page'] ) && 'options-connectors-wp-admin' === $request_get['page'] ) || // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			( $current_screen && 'options-connectors' === $current_screen->id )
		);

		if ( ! $is_our_page ) {
			return;
		}

		// Load build constants
		$build_constants = require __DIR__ . '/../../constants.php';

		/**
		 * Fires when the options-connectors admin page is initialized so extensions can register routes and menu items.
		 */
		do_action( 'options-connectors-wp-admin_init' );

		// Preload REST API data
		WP_Build_Pages_Options_Connectors_Page_Wp_Admin_Functions::wp_options_connectors_wp_admin_preload_data();

		// Get all registered routes
		$routes = WP_Build_Pages_Options_Connectors_Page_Wp_Admin_Functions::wp_get_options_connectors_wp_admin_routes( $wp_options_connectors_wp_admin_routes );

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
			WP_Functions_Wp_Scripts_Functions::wp_register_script( 'options-connectors-wp-admin-prerequisites', '', $asset['dependencies'], $asset['version'], true );

			$init_modules = [];

			/*
			 * Add inline script to initialize the app using initSinglePage (no menuItems).
			 * The dynamic import is deferred until DOMContentLoaded so that all classic
			 * script dependencies of @wordpress/boot (wp-private-apis, wp-components,
			 * wp-theme, etc.) have finished parsing and executing before the boot module
			 * evaluates. Otherwise, a modulepreloaded @wordpress/boot can win the race
			 * against the classic-script-printing pass on fast CDN-fronted hosts in
			 * Chrome, evaluating before wp.theme.privateApis is defined and throwing
			 * "Cannot unlock an undefined object". See <https://core.trac.wordpress.org/ticket/65103>.
			 */
			$init_js_function = <<<'JS'
			( mountId, routes, initModules ) => {
			const run = async () => {
				const mod = await import( "@wordpress/boot" );
				mod.initSinglePage( { mountId, routes, initModules } );
			};
			if ( document.readyState === "loading" ) {
				document.addEventListener( "DOMContentLoaded", run );
			} else {
				run();
			}
		}
		JS;
			WP_Functions_Wp_Scripts_Functions::wp_add_inline_script(
				'options-connectors-wp-admin-prerequisites',
				sprintf(
					'( %s )( %s, %s, %s );',
					$init_js_function,
					WP_Functions_Functions::wp_json_encode( 'options-connectors-wp-admin-app', JSON_HEX_TAG | JSON_UNESCAPED_SLASHES ),
					WP_Functions_Functions::wp_json_encode( $routes, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES ),
					WP_Functions_Functions::wp_json_encode( $init_modules, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES )
				)
			);

			// Register prerequisites style by filtering script dependencies to find registered styles
			$style_dependencies = array_filter(
				$asset['dependencies'],
				function ( $handle ) {
					return WP_Functions_Wp_Styles_Functions::wp_style_is( $handle, 'registered' );
				}
			);
			WP_Functions_Wp_Styles_Functions::wp_register_style( 'options-connectors-wp-admin-prerequisites', false, $style_dependencies, $asset['version'] );

			// Build dependencies for options-connectors-wp-admin module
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
			 * options-connectors-wp-admin page.
			 *
			 * Surfaces extending this page can append entries to the boot
			 * dependency list. Each entry is an array with 'import' (string
			 * 'static' or 'dynamic') and 'id' (script-module handle) keys.
			 *
			 * @param array $boot_dependencies Boot dependencies for the page.
			 */
			$boot_dependencies = apply_filters(
				'options-connectors-wp-admin_boot_dependencies',
				$boot_dependencies
			);

			// Dummy script module to ensure dependencies are loaded
			WP_Script_Modules_Functions::wp_register_script_module(
				'options-connectors-wp-admin',
				$build_constants['build_url'] . 'pages/options-connectors/loader.js',
				$boot_dependencies
			);

			// Enqueue the boot scripts and styles
			WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'options-connectors-wp-admin-prerequisites' );
			WP_Script_Modules_Functions::wp_enqueue_script_module( 'options-connectors-wp-admin' );
			WP_Functions_Wp_Styles_Functions::wp_enqueue_style( 'options-connectors-wp-admin-prerequisites' );
		}
	}

	/** @see wp_options_connectors_wp_admin_render_page() */
	public static function wp_options_connectors_wp_admin_render_page() {
		?>
	<style>
		/* Critical styles to prevent layout shifts - inlined for immediate application */

		#wpwrap {
			overflow-y: auto;
		}
		body.js {
			background: #fff;
		}

		/* Reset wp-admin padding */
		body.js #wpcontent {
			padding-inline-start: 0;
		}
		body.js #wpbody-content {
			padding-bottom: 0;
		}

		/* Hide legacy admin elements */
		body.js #wpbody-content > div:not(#options-connectors-wp-admin-app):not(#screen-meta) {
			display: none;
		}
		body.js #wpfooter {
			display: none;
		}

		/* Accessibility regions */
		.a11y-speak-region {
			inset-inline-start: -1px;
			top: -1px;
		}

		/* Admin menu indicators */
		ul#adminmenu a.wp-has-current-submenu::after,
		ul#adminmenu > li.current > a.current::after {
			border-inline-end-color: #fff;
		}

		/* Media frame fix */
		.media-frame select.attachment-filters:last-of-type {
			width: auto;
			max-width: 100%;
		}

		/* Responsive overflow fix for #wpwrap */
		@media (min-width: 782px) {
			#wpwrap {
				overflow-y: initial;
			}
		}
	</style>
	<div class="wrap hide-if-js">
		<h1 class="wp-heading-inline"><?php echo WP_Formatting_Functions::esc_html( WP_Admin_Plugin_Functions::get_admin_page_title() ); ?></h1>
		<?php
			WP_Functions_Functions::wp_admin_notice(
				__( 'This screen requires JavaScript. Enable JavaScript in your browser settings and reload the page.' ),
				array( 'type' => 'error' )
			);
			?>
	</div>
	<?php
		// Core's pre-CSS Modules Boot layout uses this class for viewport sizing.
		// Remove it when the minimum supported WordPress version includes the Boot
		// changes from Gutenberg #81756.
		?>
	<div id="options-connectors-wp-admin-app" class="boot-layout-container"></div>
	<?php
	}
}
