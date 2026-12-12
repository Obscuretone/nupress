<?php
/**
 * Implements functions declared in rest-api.php.
 *
 * @package WordPress
 */

class WP_REST_Api_Functions {
	/** @see register_rest_field() */
	public static function register_rest_field( &$wp_rest_additional_fields, $object_type, $attribute, $args = array() ) {
		$defaults = array(
			'get_callback'    => null,
			'update_callback' => null,
			'schema'          => null,
		);

		$args = WP_Functions_Functions::wp_parse_args( $args, $defaults );

		$object_types = (array) $object_type;

		foreach ( $object_types as $object_type ) {
			$wp_rest_additional_fields[ $object_type ][ $attribute ] = $args;
		}
	}

	/** @see rest_api_init() */
	public static function rest_api_init( &$wp, &$wp_rewrite ) {
		WP_REST_Api_Functions::rest_api_register_rewrites( $wp_rewrite );

		$wp->add_query_var( 'rest_route' );
	}

	/** @see rest_api_register_rewrites() */
	public static function rest_api_register_rewrites( &$wp_rewrite ) {
		\add_rewrite_rule( '^' . WP_REST_Api_Functions::rest_get_url_prefix() . '/?$', 'index.php?rest_route=/', 'top' );
		\add_rewrite_rule( '^' . WP_REST_Api_Functions::rest_get_url_prefix() . '/(.*)?', 'index.php?rest_route=/$matches[1]', 'top' );
		\add_rewrite_rule( '^' . $wp_rewrite->index . '/' . WP_REST_Api_Functions::rest_get_url_prefix() . '/?$', 'index.php?rest_route=/', 'top' );
		\add_rewrite_rule( '^' . $wp_rewrite->index . '/' . WP_REST_Api_Functions::rest_get_url_prefix() . '/(.*)?', 'index.php?rest_route=/$matches[1]', 'top' );
	}

	/** @see rest_api_default_filters() */
	public static function rest_api_default_filters() {
		if ( WP_Functions_Functions::wp_is_serving_rest_request() ) {
			// Deprecated reporting.
			WP_Plugin_Functions::add_action( 'deprecated_function_run', 'rest_handle_deprecated_function', 10, 3 );
			\add_filter( 'deprecated_function_trigger_error', '__return_false' );
			WP_Plugin_Functions::add_action( 'deprecated_argument_run', 'rest_handle_deprecated_argument', 10, 3 );
			\add_filter( 'deprecated_argument_trigger_error', '__return_false' );
			WP_Plugin_Functions::add_action( 'doing_it_wrong_run', 'rest_handle_doing_it_wrong', 10, 3 );
			\add_filter( 'doing_it_wrong_trigger_error', '__return_false' );
		}

		// Default serving.
		\add_filter( 'rest_pre_serve_request', 'rest_send_cors_headers', 10, 4 );
		\add_filter( 'rest_post_dispatch', 'rest_send_allow_header', 10, 3 );
		\add_filter( 'rest_post_dispatch', 'rest_filter_response_fields', 10, 3 );

		\add_filter( 'rest_pre_dispatch', 'rest_handle_options_request', 10, 3 );
		\add_filter( 'rest_index', 'rest_add_application_passwords_to_index' );
	}

	/** @see create_initial_rest_routes() */
	public static function create_initial_rest_routes( ?callable $create_component = null ) {
		$create_component ??= array( WP_REST_Bootstrap_Factory::class, 'create' );

		foreach ( \get_post_types( array( 'show_in_rest' => true ), 'objects' ) as $post_type ) {
			$controller = $post_type->get_rest_controller();

			if ( ! $controller ) {
				continue;
			}

			if ( ! $post_type->late_route_registration ) {
				$controller->register_routes();
			}

			$revisions_controller = $post_type->get_revisions_rest_controller();
			if ( $revisions_controller ) {
				$revisions_controller->register_routes();
			}

			$autosaves_controller = $post_type->get_autosave_rest_controller();
			if ( $autosaves_controller ) {
				$autosaves_controller->register_routes();
			}

			if ( $post_type->late_route_registration ) {
				$controller->register_routes();
			}
		}

		// Post types.
		$controller = $create_component( WP_REST_Post_Types_Controller::class );
		$controller->register_routes();

		// Post statuses.
		$controller = $create_component( WP_REST_Post_Statuses_Controller::class );
		$controller->register_routes();

		// Taxonomies.
		$controller = $create_component( WP_REST_Taxonomies_Controller::class );
		$controller->register_routes();

		// Terms.
		foreach ( \get_taxonomies( array( 'show_in_rest' => true ), 'object' ) as $taxonomy ) {
			$controller = $taxonomy->get_rest_controller();

			if ( ! $controller ) {
				continue;
			}

			$controller->register_routes();
		}

		// Users.
		$controller = $create_component( WP_REST_Users_Controller::class, _wp_compose_instance_dependencies( array( 'wp_roles' ) ) );
		$controller->register_routes();

		// Application Passwords
		$controller = $create_component( WP_REST_Application_Passwords_Controller::class );
		$controller->register_routes();

		// Comments.
		$controller = $create_component( WP_REST_Comments_Controller::class, _wp_compose_instance_dependencies( array( '@request', 'wpdb' ) ) );
		$controller->register_routes();

		$search_handlers = array(
			$create_component( WP_REST_Post_Search_Handler::class ),
			$create_component( WP_REST_Term_Search_Handler::class ),
			$create_component( WP_REST_Post_Format_Search_Handler::class ),
		);

		/**
		 * Filters the search handlers to use in the REST search controller.
		 *
		 * @since 5.0.0
		 *
		 * @param array $search_handlers List of search handlers to use in the controller. Each search
		 *                               handler instance must extend the `WP_REST_Search_Handler` class.
		 *                               Default is only a handler for posts.
		 */
		$search_handlers = apply_filters( 'wp_rest_search_handlers', $search_handlers );

		$controller = $create_component( WP_REST_Search_Controller::class, $search_handlers );
		$controller->register_routes();

		// Block Renderer.
		$controller = $create_component( WP_REST_Block_Renderer_Controller::class, _wp_compose_instance_dependencies( array( 'post' ) ) );
		$controller->register_routes();

		// Block Types.
		$controller = $create_component( WP_REST_Block_Types_Controller::class );
		$controller->register_routes();

		// Settings.
		$controller = $create_component( WP_REST_Settings_Controller::class );
		$controller->register_routes();

		// Themes.
		$controller = $create_component( WP_REST_Themes_Controller::class );
		$controller->register_routes();

		// Plugins.
		$controller = $create_component( WP_REST_Plugins_Controller::class, _wp_compose_instance_dependencies( array( 'wp_filesystem' ) ) );
		$controller->register_routes();

		// Sidebars.
		$controller = $create_component( WP_REST_Sidebars_Controller::class, _wp_compose_instance_dependencies( array( 'wp_registered_sidebars', 'wp_registered_widgets' ) ) );
		$controller->register_routes();

		// Widget Types.
		$controller = $create_component( WP_REST_Widget_Types_Controller::class, _wp_compose_instance_dependencies( array( 'wp_registered_widgets', 'wp_widget_factory' ) ) );
		$controller->register_routes();

		// Widgets.
		$controller = $create_component( WP_REST_Widgets_Controller::class, _wp_compose_instance_dependencies( array( '@request', 'wp_registered_widget_updates', 'wp_registered_widgets', 'wp_widget_factory' ) ) );
		$controller->register_routes();

		// Block Directory.
		$controller = $create_component( WP_REST_Block_Directory_Controller::class );
		$controller->register_routes();

		// Pattern Directory.
		$controller = $create_component( WP_REST_Pattern_Directory_Controller::class );
		$controller->register_routes();

		// Block Patterns.
		$controller = $create_component( WP_REST_Block_Patterns_Controller::class );
		$controller->register_routes();

		// Block Pattern Categories.
		$controller = $create_component( WP_REST_Block_Pattern_Categories_Controller::class );
		$controller->register_routes();

		// Site Health.
		$site_health = WP_Site_Health::get_instance();
		$controller  = $create_component( WP_REST_Site_Health_Controller::class, $site_health );
		$controller->register_routes();

		// URL Details.
		$controller = $create_component( WP_REST_URL_Details_Controller::class );
		$controller->register_routes();

		// Menu Locations.
		$controller = $create_component( WP_REST_Menu_Locations_Controller::class );
		$controller->register_routes();

		// Site Editor Export.
		$controller = $create_component( WP_REST_Edit_Site_Export_Controller::class );
		$controller->register_routes();

		// Navigation Fallback.
		$controller = $create_component( WP_REST_Navigation_Fallback_Controller::class );
		$controller->register_routes();

		// Font Collections.
		$font_collections_controller = $create_component( WP_REST_Font_Collections_Controller::class );
		$font_collections_controller->register_routes();

		// Abilities.
		$abilities_categories_controller = $create_component( WP_REST_Abilities_V1_Categories_Controller::class );
		$abilities_categories_controller->register_routes();
		$abilities_run_controller = $create_component( WP_REST_Abilities_V1_Run_Controller::class );
		$abilities_run_controller->register_routes();
		$abilities_list_controller = $create_component( WP_REST_Abilities_V1_List_Controller::class );
		$abilities_list_controller->register_routes();

		// Icons.
		$icons_controller = $create_component( WP_REST_Icons_Controller::class );
		$icons_controller->register_routes();

		// Icon Collections.
		$icon_collections_controller = $create_component( WP_REST_Icon_Collections_Controller::class );
		$icon_collections_controller->register_routes();

		// View Config.
		$view_config_controller = $create_component( WP_REST_View_Config_Controller::class );
		$view_config_controller->register_routes();

		// Entity Actions.
		$entity_actions_controller = $create_component( WP_REST_Entity_Actions_Controller::class );
		$entity_actions_controller->register_routes();

		// Entity Fields.
		$entity_fields_controller = $create_component( WP_REST_Entity_Fields_Controller::class );
		$entity_fields_controller->register_routes();
	}

	/** @see rest_api_loaded() */
	public static function rest_api_loaded( &$wp_dependency_wp, &$wp_dependency_wp_rest_server, &$wp_rest_server, ?callable $create_error = null ) {
		$create_error ??= array( WP_Error_Factory::class, 'create' );

		/*
		 * Admin screens call wp() for list queries; they are never REST entry points.
		 * Check WP_ADMIN rather than is_admin(), which follows the current screen.
		 */
		if ( empty( $wp_dependency_wp->query_vars['rest_route'] ) || defined( 'WP_ADMIN' ) ) {
			return;
		}

		// Short-circuit before define()/die() if a REST dispatch is already in flight.
		// serve_request() enforces this too; guarding here avoids the trailing die().
		if ( isset( $wp_dependency_wp_rest_server )
			&& $wp_dependency_wp_rest_server instanceof WP_REST_Server
			&& $wp_dependency_wp_rest_server->is_dispatching()
		) {
			return;
		}

		// Return an error message if query_var is not a string.
		if ( ! is_string( $wp_dependency_wp->query_vars['rest_route'] ) ) {
			$rest_type_error = $create_error(
				'rest_path_invalid_type',
				__( 'The REST route parameter must be a string.' ),
				array( 'status' => 400 )
			);
			\wp_die( $rest_type_error );
		}

		/**
		 * Whether this is a REST Request.
		 *
		 * @since 4.4.0
		 * @var bool
		 */
		define( 'REST_REQUEST', true );

		// Initialize the server.
		$server = WP_REST_Api_Functions::rest_get_server( $wp_rest_server );

		// Fire off the request.
		$route = WP_Formatting_Functions::untrailingslashit( $wp_dependency_wp->query_vars['rest_route'] );
		if ( empty( $route ) ) {
			$route = '/';
		}
		$server->serve_request( $route );

		// We're done.
		die();
	}

	/** @see rest_get_url_prefix() */
	public static function rest_get_url_prefix() {
		/**
		 * Filters the REST URL prefix.
		 *
		 * @since 4.4.0
		 *
		 * @param string $prefix URL prefix. Default 'wp-json'.
		 */
		return apply_filters( 'rest_url_prefix', 'wp-json' );
	}

	/** @see get_rest_url() */
	public static function get_rest_url( &$wp_dependency_wp_rewrite, &$request_server, $blog_id = null, $path = '/', $scheme = 'rest' ) {
		if ( empty( $path ) ) {
			$path = '/';
		}

		$path = '/' . ltrim( $path, '/' );

		if ( WP_Load_Functions::is_multisite() && WP_MS_Blogs_Functions::get_blog_option( $blog_id, 'permalink_structure' ) || \get_option( 'permalink_structure' ) ) {
			$wp_rewrite =& $wp_dependency_wp_rewrite;

			if ( $wp_rewrite->using_index_permalinks() ) {
				$url = WP_Link_Template_Functions::get_home_url( $blog_id, $wp_rewrite->index . '/' . WP_REST_Api_Functions::rest_get_url_prefix(), $scheme );
			} else {
				$url = WP_Link_Template_Functions::get_home_url( $blog_id, WP_REST_Api_Functions::rest_get_url_prefix(), $scheme );
			}

			$url .= $path;
		} else {
			$url = WP_Formatting_Functions::trailingslashit( WP_Link_Template_Functions::get_home_url( $blog_id, '', $scheme ) );
			/*
			 * nginx only allows HTTP/1.0 methods when redirecting from / to /index.php.
			 * To work around this, we manually add index.php to the URL, avoiding the redirect.
			 */
			if ( ! str_ends_with( $url, 'index.php' ) ) {
				$url .= 'index.php';
			}

			$url = \add_query_arg( 'rest_route', $path, $url );
		}

		if ( \is_ssl() && isset( $request_server['SERVER_NAME'] ) ) {
			// If the current host is the same as the REST URL host, force the REST URL scheme to HTTPS.
			if ( parse_url( WP_Link_Template_Functions::get_home_url( $blog_id ), PHP_URL_HOST ) === $request_server['SERVER_NAME'] ) {
				$url = WP_Link_Template_Functions::set_url_scheme( $url, 'https' );
			}
		}

		if ( \is_admin() && WP_Functions_Functions::force_ssl_admin() ) {
			/*
			 * In this situation the home URL may be http:, and `is_ssl()` may be false,
			 * but the admin is served over https: (one way or another), so REST API usage
			 * will be blocked by browsers unless it is also served over HTTPS.
			 */
			$url = WP_Link_Template_Functions::set_url_scheme( $url, 'https' );
		}

		/**
		 * Filters the REST URL.
		 *
		 * Use this filter to adjust the url returned by the get_rest_url() function.
		 *
		 * @since 4.4.0
		 *
		 * @param string   $url     REST URL.
		 * @param string   $path    REST route.
		 * @param int|null $blog_id Blog ID.
		 * @param string   $scheme  Sanitization scheme.
		 *
		 * @phpstan-param non-falsy-string $url
		 */
		return apply_filters( 'rest_url', $url, $path, $blog_id, $scheme );
	}

	/** @see rest_url() */
	public static function rest_url( $path = '', $scheme = 'rest' ) {
		return \get_rest_url( null, $path, $scheme );
	}

	/** @see rest_do_request() */
	public static function rest_do_request( $request ) {
		$request = WP_REST_Api_Functions::rest_ensure_request( $request );
		return \rest_get_server()->dispatch( $request );
	}

	/** @see rest_get_server() */
	public static function rest_get_server( &$wp_rest_server, ?callable $create_server = null ) {
		/* @var WP_REST_Server $wp_rest_server */
		if ( empty( $wp_rest_server ) ) {
			/**
			 * Filters the REST Server Class.
			 *
			 * This filter allows you to adjust the server class used by the REST API, using a
			 * different class to handle requests.
			 *
			 * @since 4.4.0
			 *
			 * @param string $class_name The name of the server class. Default 'WP_REST_Server'.
			 */
			$wp_rest_server_class = apply_filters( 'wp_rest_server_class', 'WP_REST_Server' );
			$create_server       ??= array( WP_REST_Bootstrap_Factory::class, 'create' );
			$wp_rest_server       = $create_server( $wp_rest_server_class );

			/**
			 * Fires when preparing to serve a REST API request.
			 *
			 * Endpoint objects should be created and register their hooks on this action rather
			 * than another action to ensure they're only loaded when needed.
			 *
			 * @since 4.4.0
			 *
			 * @param WP_REST_Server $wp_rest_server Server object.
			 */
			do_action( 'rest_api_init', $wp_rest_server );
		}

		return $wp_rest_server;
	}

	/** @see rest_ensure_request() */
	public static function rest_ensure_request( $request, ?callable $create_request = null ) {
		$create_request ??= array( WP_REST_Request_Factory::class, 'create' );

		if ( $request instanceof WP_REST_Request ) {
			return $request;
		}

		if ( is_string( $request ) ) {
			return $create_request( 'GET', $request );
		}

		return $create_request( 'GET', '', $request );
	}

	/** @see rest_ensure_response() */
	public static function rest_ensure_response( $response, ?callable $create_response = null ) {
		$create_response ??= array( WP_REST_Response_Factory::class, 'create' );

		if ( WP_Load_Functions::is_wp_error( $response ) ) {
			return $response;
		}

		if ( $response instanceof WP_REST_Response ) {
			return $response;
		}

		/*
		 * While WP_HTTP_Response is the base class of WP_REST_Response, it doesn't provide
		 * all the required methods used in WP_REST_Server::dispatch().
		 */
		if ( $response instanceof WP_HTTP_Response ) {
			return $create_response(
				$response->get_data(),
				$response->get_status(),
				$response->get_headers()
			);
		}

		return $create_response( $response );
	}

	/** @see rest_handle_deprecated_function() */
	public static function rest_handle_deprecated_function( $function_name, $replacement, $version ) {
		if ( ! WP_DEBUG || headers_sent() ) {
			return;
		}
		if ( ! empty( $replacement ) ) {
			/* translators: 1: Function name, 2: WordPress version number, 3: New function name. */
			$string = sprintf( __( '%1$s (since %2$s; use %3$s instead)' ), $function_name, $version, $replacement );
		} else {
			/* translators: 1: Function name, 2: WordPress version number. */
			$string = sprintf( __( '%1$s (since %2$s; no alternative available)' ), $function_name, $version );
		}

		header( sprintf( 'X-WP-DeprecatedFunction: %s', $string ) );
	}

	/** @see rest_handle_deprecated_argument() */
	public static function rest_handle_deprecated_argument( $function_name, $message, $version ) {
		if ( ! WP_DEBUG || headers_sent() ) {
			return;
		}
		if ( $message ) {
			/* translators: 1: Function name, 2: WordPress version number, 3: Error message. */
			$string = sprintf( __( '%1$s (since %2$s; %3$s)' ), $function_name, $version, $message );
		} else {
			/* translators: 1: Function name, 2: WordPress version number. */
			$string = sprintf( __( '%1$s (since %2$s; no alternative available)' ), $function_name, $version );
		}

		header( sprintf( 'X-WP-DeprecatedParam: %s', $string ) );
	}

	/** @see rest_handle_doing_it_wrong() */
	public static function rest_handle_doing_it_wrong( $function_name, $message, $version ) {
		if ( ! WP_DEBUG || headers_sent() ) {
			return;
		}

		if ( $version ) {
			/* translators: Developer debugging message. 1: PHP function name, 2: WordPress version number, 3: Explanatory message. */
			$string = __( '%1$s (since %2$s; %3$s)' );
			$string = sprintf( $string, $function_name, $version, $message );
		} else {
			/* translators: Developer debugging message. 1: PHP function name, 2: Explanatory message. */
			$string = __( '%1$s (%2$s)' );
			$string = sprintf( $string, $function_name, $message );
		}

		header( sprintf( 'X-WP-DoingItWrong: %s', $string ) );
	}

	/** @see rest_handle_options_request() */
	public static function rest_handle_options_request( $response, $handler, $request, ?callable $create_response = null ) {
		$create_response ??= array( WP_REST_Response_Factory::class, 'create' );

		if ( ! empty( $response ) || $request->get_method() !== 'OPTIONS' ) {
			return $response;
		}

		$response = $create_response();
		$data     = array();

		foreach ( $handler->get_routes() as $route => $endpoints ) {
			$match = preg_match( '@^' . $route . '$@i', $request->get_route(), $matches );

			if ( ! $match ) {
				continue;
			}

			$args = array();
			foreach ( $matches as $param => $value ) {
				if ( ! is_int( $param ) ) {
					$args[ $param ] = $value;
				}
			}

			foreach ( $endpoints as $endpoint ) {
				$request->set_url_params( $args );
				$request->set_attributes( $endpoint );
			}

			$data = $handler->get_data_for_route( $route, $endpoints, 'help' );
			$response->set_matched_route( $route );
			break;
		}

		$response->set_data( $data );
		return $response;
	}

	/** @see rest_send_allow_header() */
	public static function rest_send_allow_header( $response, $server, $request ) {
		$matched_route = $response->get_matched_route();

		if ( ! $matched_route ) {
			return $response;
		}

		$routes = $server->get_routes();

		$allowed_methods = array();

		// Get the allowed methods across the routes.
		foreach ( $routes[ $matched_route ] as $_handler ) {
			foreach ( $_handler['methods'] as $handler_method => $value ) {

				if ( ! empty( $_handler['permission_callback'] ) ) {

					$permission = call_user_func( $_handler['permission_callback'], $request );

					$allowed_methods[ $handler_method ] = true === $permission;
				} else {
					$allowed_methods[ $handler_method ] = true;
				}
			}
		}

		// Strip out all the methods that are not allowed (false values).
		$allowed_methods = array_filter( $allowed_methods );

		if ( $allowed_methods ) {
			$response->header( 'Allow', implode( ', ', array_map( 'strtoupper', array_keys( $allowed_methods ) ) ) );
		}

		return $response;
	}

	/** @see _rest_array_intersect_key_recursive() */
	public static function _rest_array_intersect_key_recursive( $array1, $array2 ) {
		$array1 = array_intersect_key( $array1, $array2 );
		foreach ( $array1 as $key => $value ) {
			if ( is_array( $value ) && is_array( $array2[ $key ] ) ) {
				$array1[ $key ] = WP_REST_Api_Functions::_rest_array_intersect_key_recursive( $value, $array2[ $key ] );
			}
		}
		return $array1;
	}

	/** @see rest_filter_response_fields() */
	public static function rest_filter_response_fields( $response, $server, $request ) {
		if ( ! isset( $request['_fields'] ) || $response->is_error() ) {
			return $response;
		}

		$processing = $response->get_data_processing();
		if ( ! $processing['fields'] ) {
			return $response;
		}

		$data = $response->get_data();

		// Only arrays have fields to filter.
		if ( ! is_array( $data ) ) {
			return $response;
		}

		$fields = WP_Functions_Functions::wp_parse_list( $request['_fields'] );

		if ( 0 === count( $fields ) ) {
			return $response;
		}

		// Trim off outside whitespace from the comma delimited list.
		$fields = array_map( 'trim', $fields );

		// Create nested array of accepted field hierarchy.
		/** @var array<string, mixed> $fields_as_keyed */
		$fields_as_keyed = array();
		foreach ( $fields as $field ) {
			$parts = explode( '.', $field );
			$ref   = &$fields_as_keyed;
			while ( count( $parts ) > 1 ) {
				$next = array_shift( $parts );
				if ( isset( $ref[ $next ] ) && true === $ref[ $next ] ) {
					// Skip any sub-properties if their parent prop is already marked for inclusion.
					break 2;
				}
				$ref[ $next ] ??= array();
				$ref            = &$ref[ $next ];
			}
			$last         = array_shift( $parts );
			$ref[ $last ] = true;
		}

		if ( WP_Functions_Functions::wp_is_numeric_array( $data ) ) {
			$new_data = array();
			foreach ( $data as $item ) {
				$new_data[] = is_array( $item ) ? WP_REST_Api_Functions::_rest_array_intersect_key_recursive( $item, $fields_as_keyed ) : $item;
			}
		} else {
			$new_data = WP_REST_Api_Functions::_rest_array_intersect_key_recursive( $data, $fields_as_keyed );
		}

		$response->set_data( $new_data );

		return $response;
	}

	/** @see rest_is_field_included() */
	public static function rest_is_field_included( $field, $fields ) {
		if ( in_array( $field, $fields, true ) ) {
			return true;
		}

		foreach ( $fields as $accepted_field ) {
			/*
			 * Check to see if $field is the parent of any item in $fields.
			 * A field "parent" should be accepted if "parent.child" is accepted.
			 */
			if ( str_starts_with( $accepted_field, "$field." ) ) {
				return true;
			}
			/*
			 * Conversely, if "parent" is accepted, all "parent.child" fields
			 * should also be accepted.
			 */
			if ( str_starts_with( $field, "$accepted_field." ) ) {
				return true;
			}
		}

		return false;
	}

	/** @see rest_output_link_wp_head() */
	public static function rest_output_link_wp_head() {
		$api_root = \get_rest_url();

		if ( empty( $api_root ) ) {
			return;
		}

		printf( '<link rel="https://api.w.org/" href="%s" />', WP_Formatting_Functions::esc_url( $api_root ) );

		$resource = WP_REST_Api_Functions::rest_get_queried_resource_route();

		if ( $resource ) {
			printf(
				'<link rel="alternate" title="%1$s" type="application/json" href="%2$s" />',
				_x( 'JSON', 'REST API resource link name' ),
				WP_Formatting_Functions::esc_url( WP_REST_Api_Functions::rest_url( $resource ) )
			);
		}
	}

	/** @see rest_output_link_header() */
	public static function rest_output_link_header() {
		if ( headers_sent() ) {
			return;
		}

		$api_root = \get_rest_url();

		if ( empty( $api_root ) ) {
			return;
		}

		header( sprintf( 'Link: <%s>; rel="https://api.w.org/"', WP_Formatting_Functions::sanitize_url( $api_root ) ), false );

		$resource = WP_REST_Api_Functions::rest_get_queried_resource_route();

		if ( $resource ) {
			header(
				sprintf(
					'Link: <%1$s>; rel="alternate"; title="%2$s"; type="application/json"',
					WP_Formatting_Functions::sanitize_url( WP_REST_Api_Functions::rest_url( $resource ) ),
					_x( 'JSON', 'REST API resource link name' )
				),
				false
			);
		}
	}

	/** @see rest_cookie_check_errors() */
	public static function rest_cookie_check_errors( &$wp_rest_auth_cookie, &$request_parameters, &$request_server, &$wp_rest_server, $result, ?callable $create_error = null ) {
		$create_error ??= array( WP_Error_Factory::class, 'create' );

		if ( ! empty( $result ) ) {
			return $result;
		}

		/*
		 * Is cookie authentication being used? (If we get an auth
		 * error, but we're still logged in, another authentication
		 * must have been used).
		 */
		if ( true !== $wp_rest_auth_cookie && is_user_logged_in() ) {
			return $result;
		}

		// Determine if there is a nonce.
		$nonce = null;

		if ( isset( $request_parameters['_wpnonce'] ) ) {
			$nonce = $request_parameters['_wpnonce'];
		} elseif ( isset( $request_server['HTTP_X_WP_NONCE'] ) ) {
			$nonce = $request_server['HTTP_X_WP_NONCE'];
		}

		if ( null === $nonce ) {
			// No nonce at all, so act as if it's an unauthenticated request.
			wp_set_current_user( 0 );
			return true;
		}

		// Check the nonce.
		$result = wp_verify_nonce( $nonce, 'wp_rest' );

		if ( ! $result ) {
			\add_filter( 'rest_send_nocache_headers', '__return_true', 20 );
			return $create_error( 'rest_cookie_invalid_nonce', __( 'Cookie check failed' ), array( 'status' => 403 ) );
		}

		// Send a refreshed nonce in header.
		WP_REST_Api_Functions::rest_get_server( $wp_rest_server )->send_header( 'X-WP-Nonce', wp_create_nonce( 'wp_rest' ) );

		return true;
	}

	/** @see rest_cookie_collect_status() */
	public static function rest_cookie_collect_status( &$wp_rest_auth_cookie ) {
		$status_type = WP_Plugin_Functions::current_action();

		if ( 'auth_cookie_valid' !== $status_type ) {
			$wp_rest_auth_cookie = substr( $status_type, 12 );
			return;
		}

		$wp_rest_auth_cookie = true;
	}

	/** @see rest_application_password_collect_status() */
	public static function rest_application_password_collect_status( &$wp_rest_application_password_status, &$wp_rest_application_password_uuid, $user_or_error, $app_password = array() ) {
		$wp_rest_application_password_status = $user_or_error;

		if ( empty( $app_password['uuid'] ) ) {
			$wp_rest_application_password_uuid = null;
		} else {
			$wp_rest_application_password_uuid = $app_password['uuid'];
		}
	}

	/** @see rest_get_authenticated_app_password() */
	public static function rest_get_authenticated_app_password( &$wp_rest_application_password_uuid ) {
		return $wp_rest_application_password_uuid;
	}

	/** @see rest_application_password_check_errors() */
	public static function rest_application_password_check_errors( &$wp_rest_application_password_status, $result ) {
		if ( ! empty( $result ) ) {
			return $result;
		}

		if ( WP_Load_Functions::is_wp_error( $wp_rest_application_password_status ) ) {
			$data = $wp_rest_application_password_status->get_error_data();

			if ( ! isset( $data['status'] ) ) {
				$data['status'] = 401;
			}

			$wp_rest_application_password_status->add_data( $data );

			return $wp_rest_application_password_status;
		}

		if ( $wp_rest_application_password_status instanceof WP_User ) {
			return true;
		}

		return $result;
	}

	/** @see rest_add_application_passwords_to_index() */
	public static function rest_add_application_passwords_to_index( $response ) {
		if ( ! WP_User_Functions::wp_is_application_passwords_available() ) {
			return $response;
		}

		$response->data['authentication']['application-passwords'] = array(
			'endpoints' => array(
				'authorization' => WP_Link_Template_Functions::admin_url( 'authorize-application.php' ),
			),
		);

		return $response;
	}

	/** @see rest_get_avatar_urls() */
	public static function rest_get_avatar_urls( $id_or_email ) {
		$avatar_sizes = WP_REST_Api_Functions::rest_get_avatar_sizes();

		$urls = array();
		foreach ( $avatar_sizes as $size ) {
			$urls[ $size ] = WP_Link_Template_Functions::get_avatar_url( $id_or_email, array( 'size' => $size ) );
		}

		return $urls;
	}

	/** @see rest_get_avatar_sizes() */
	public static function rest_get_avatar_sizes() {
		/**
		 * Filters the REST avatar sizes.
		 *
		 * Use this filter to adjust the array of sizes returned by the
		 * `rest_get_avatar_sizes` function.
		 *
		 * @since 4.4.0
		 *
		 * @param int[] $sizes An array of int values that are the pixel sizes for avatars.
		 *                     Default `[ 24, 48, 96 ]`.
		 */
		return apply_filters( 'rest_avatar_sizes', array( 24, 48, 96 ) );
	}

	/** @see rest_parse_date() */
	public static function rest_parse_date( $date, $force_utc = false ) {
		if ( $force_utc ) {
			$date = preg_replace( '/[+-]\d+:?\d+$/', '+00:00', $date );
		}

		$regex = '#^\d{4}-\d{2}-\d{2}[Tt ]\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}(?::\d{2})?)?$#';

		if ( ! preg_match( $regex, $date, $matches ) ) {
			return false;
		}

		return strtotime( $date );
	}

	/** @see rest_parse_hex_color() */
	public static function rest_parse_hex_color( $color ) {
		$regex = '|^#([A-Fa-f0-9]{3}){1,2}$|';
		if ( ! preg_match( $regex, $color, $matches ) ) {
			return false;
		}

		return $color;
	}

	/** @see rest_get_date_with_gmt() */
	public static function rest_get_date_with_gmt( $date, $is_utc = false ) {
		/*
		 * Whether or not the original date actually has a timezone string
		 * changes the way we need to do timezone conversion.
		 * Store this info before parsing the date, and use it later.
		 */
		$has_timezone = preg_match( '#(Z|[+-]\d{2}(:\d{2})?)$#', $date );

		$date = WP_REST_Api_Functions::rest_parse_date( $date );

		if ( false === $date ) {
			return null;
		}

		/*
		 * At this point $date could either be a local date (if we were passed
		 * a *local* date without a timezone offset) or a UTC date (otherwise).
		 * Timezone conversion needs to be handled differently between these two cases.
		 */
		if ( ! $is_utc && ! $has_timezone ) {
			$local = gmdate( 'Y-m-d H:i:s', $date );
			$utc   = WP_Formatting_Functions::get_gmt_from_date( $local );
		} else {
			$utc   = gmdate( 'Y-m-d H:i:s', $date );
			$local = WP_Formatting_Functions::get_date_from_gmt( $utc );
		}

		return array( $local, $utc );
	}

	/** @see rest_authorization_required_code() */
	public static function rest_authorization_required_code() {
		return is_user_logged_in() ? 403 : 401;
	}

	/** @see rest_validate_request_arg() */
	public static function rest_validate_request_arg( $value, $request, $param ) {
		$attributes = $request->get_attributes();
		if ( ! isset( $attributes['args'][ $param ] ) || ! is_array( $attributes['args'][ $param ] ) ) {
			return true;
		}
		$args = $attributes['args'][ $param ];

		return WP_REST_Api_Functions::rest_validate_value_from_schema( $value, $args, $param );
	}

	/** @see rest_sanitize_request_arg() */
	public static function rest_sanitize_request_arg( $value, $request, $param ) {
		$attributes = $request->get_attributes();
		if ( ! isset( $attributes['args'][ $param ] ) || ! is_array( $attributes['args'][ $param ] ) ) {
			return $value;
		}
		$args = $attributes['args'][ $param ];

		return WP_REST_Api_Functions::rest_sanitize_value_from_schema( $value, $args, $param );
	}

	/** @see rest_parse_request_arg() */
	public static function rest_parse_request_arg( $value, $request, $param ) {
		$is_valid = WP_REST_Api_Functions::rest_validate_request_arg( $value, $request, $param );

		if ( WP_Load_Functions::is_wp_error( $is_valid ) ) {
			return $is_valid;
		}

		$value = WP_REST_Api_Functions::rest_sanitize_request_arg( $value, $request, $param );

		return $value;
	}

	/** @see rest_is_ip_address() */
	public static function rest_is_ip_address( $ip ) {
		$ipv4_pattern = '/^(?:(?:25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)\.){3}(?:25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)$/';

		if ( ! preg_match( $ipv4_pattern, $ip ) && ! WpOrg\Requests\Ipv6::check_ipv6( $ip ) ) {
			return false;
		}

		return $ip;
	}

	/** @see rest_sanitize_boolean() */
	public static function rest_sanitize_boolean( $value ) {
		// String values are translated to `true`; make sure 'false' is false.
		if ( is_string( $value ) ) {
			$value = strtolower( $value );
			if ( in_array( $value, array( 'false', '0' ), true ) ) {
				$value = false;
			}
		}

		// Everything else will map nicely to boolean.
		return (bool) $value;
	}

	/** @see rest_is_boolean() */
	public static function rest_is_boolean( $maybe_bool ) {
		if ( is_bool( $maybe_bool ) ) {
			return true;
		}

		if ( is_string( $maybe_bool ) ) {
			$maybe_bool = strtolower( $maybe_bool );

			$valid_boolean_values = array(
				'false',
				'true',
				'0',
				'1',
			);

			return in_array( $maybe_bool, $valid_boolean_values, true );
		}

		if ( is_int( $maybe_bool ) ) {
			return in_array( $maybe_bool, array( 0, 1 ), true );
		}

		return false;
	}

	/** @see rest_is_array() */
	public static function rest_is_array( $maybe_array ) {
		if ( is_scalar( $maybe_array ) ) {
			$maybe_array = WP_Functions_Functions::wp_parse_list( $maybe_array );
		}

		return WP_Functions_Functions::wp_is_numeric_array( $maybe_array );
	}

	/** @see rest_sanitize_array() */
	public static function rest_sanitize_array( $maybe_array ) {
		if ( is_scalar( $maybe_array ) ) {
			return WP_Functions_Functions::wp_parse_list( $maybe_array );
		}

		if ( ! is_array( $maybe_array ) ) {
			return array();
		}

		// Normalize to numeric array so nothing unexpected is in the keys.
		return array_values( $maybe_array );
	}

	/** @see rest_is_object() */
	public static function rest_is_object( $maybe_object ) {
		if ( '' === $maybe_object ) {
			return true;
		}

		if ( $maybe_object instanceof stdClass ) {
			return true;
		}

		if ( $maybe_object instanceof JsonSerializable ) {
			$maybe_object = $maybe_object->jsonSerialize();
		}

		return is_array( $maybe_object );
	}

	/** @see rest_sanitize_object() */
	public static function rest_sanitize_object( $maybe_object ) {
		if ( '' === $maybe_object ) {
			return array();
		}

		if ( $maybe_object instanceof stdClass ) {
			return (array) $maybe_object;
		}

		if ( $maybe_object instanceof JsonSerializable ) {
			$maybe_object = $maybe_object->jsonSerialize();
		}

		if ( ! is_array( $maybe_object ) ) {
			return array();
		}

		return $maybe_object;
	}

	/** @see rest_get_best_type_for_value() */
	public static function rest_get_best_type_for_value( $value, $types ) {
		static $checks = array(
			'array'   => 'rest_is_array',
			'object'  => 'rest_is_object',
			'integer' => 'rest_is_integer',
			'number'  => 'is_numeric',
			'boolean' => 'rest_is_boolean',
			'string'  => 'is_string',
			'null'    => 'is_null',
		);

		/*
		 * Both arrays and objects allow empty strings to be converted to their types.
		 * But the best answer for this type is a string.
		 */
		if ( '' === $value && in_array( 'string', $types, true ) ) {
			return 'string';
		}

		foreach ( $types as $type ) {
			if ( isset( $checks[ $type ] ) && $checks[ $type ]( $value ) ) {
				return $type;
			}
		}

		return '';
	}

	/** @see rest_validate_array_contains_unique_items() */
	public static function rest_validate_array_contains_unique_items( $input_array ) {
		$seen = array();

		foreach ( $input_array as $item ) {
			$stabilized = WP_REST_Api_Functions::rest_stabilize_value( $item );
			$key        = serialize( $stabilized );

			if ( ! isset( $seen[ $key ] ) ) {
				$seen[ $key ] = true;

				continue;
			}

			return false;
		}

		return true;
	}

	/** @see rest_validate_json_schema_pattern() */
	public static function rest_validate_json_schema_pattern( $pattern, $value ) {
		$escaped_pattern = str_replace( '#', '\\#', $pattern );

		return 1 === preg_match( '#' . $escaped_pattern . '#u', $value );
	}

	/** @see rest_find_matching_pattern_property_schema() */
	public static function rest_find_matching_pattern_property_schema( $property, $args ) {
		if ( isset( $args['patternProperties'] ) ) {
			foreach ( $args['patternProperties'] as $pattern => $child_schema ) {
				if ( WP_REST_Api_Functions::rest_validate_json_schema_pattern( $pattern, $property ) ) {
					return $child_schema;
				}
			}
		}

		return null;
	}

	/** @see rest_format_combining_operation_error() */
	public static function rest_format_combining_operation_error( $param, $error, ?callable $create_error = null ) {
		$create_error ??= array( WP_Error_Factory::class, 'create' );

		$position = $error['index'];
		$reason   = $error['error_object']->get_error_message();

		if ( isset( $error['schema']['title'] ) ) {
			$title = $error['schema']['title'];

			return $create_error(
				'rest_no_matching_schema',
				/* translators: 1: Parameter, 2: Schema title, 3: Reason. */
				sprintf( __( '%1$s is not a valid %2$s. Reason: %3$s' ), $param, $title, $reason ),
				array( 'position' => $position )
			);
		}

		return $create_error(
			'rest_no_matching_schema',
			/* translators: 1: Parameter, 2: Reason. */
			sprintf( __( '%1$s does not match the expected format. Reason: %2$s' ), $param, $reason ),
			array( 'position' => $position )
		);
	}

	/** @see rest_get_combining_operation_error() */
	public static function rest_get_combining_operation_error( $value, $param, $errors, ?callable $create_error = null ) {
		$create_error ??= array( WP_Error_Factory::class, 'create' );

		// If there is only one error, simply return it.
		if ( 1 === count( $errors ) ) {
			return WP_REST_Api_Functions::rest_format_combining_operation_error( $param, $errors[0], create_error: $create_error );
		}

		// Filter out all errors related to type validation.
		$filtered_errors = array();
		foreach ( $errors as $error ) {
			$error_code = $error['error_object']->get_error_code();
			$error_data = $error['error_object']->get_error_data();

			if ( 'rest_invalid_type' !== $error_code || ( isset( $error_data['param'] ) && $param !== $error_data['param'] ) ) {
				$filtered_errors[] = $error;
			}
		}

		// If there is only one error left, simply return it.
		if ( 1 === count( $filtered_errors ) ) {
			return WP_REST_Api_Functions::rest_format_combining_operation_error( $param, $filtered_errors[0], create_error: $create_error );
		}

		// If there are only errors related to object validation, try choosing the most appropriate one.
		if ( count( $filtered_errors ) > 1 && 'object' === $filtered_errors[0]['schema']['type'] ) {
			$result = null;
			$number = 0;

			foreach ( $filtered_errors as $error ) {
				if ( isset( $error['schema']['properties'] ) ) {
					$n = count( array_intersect_key( $error['schema']['properties'], $value ) );
					if ( $n > $number ) {
						$result = $error;
						$number = $n;
					}
				}
			}

			if ( null !== $result ) {
				return WP_REST_Api_Functions::rest_format_combining_operation_error( $param, $result, create_error: $create_error );
			}
		}

		// If each schema has a title, include those titles in the error message.
		$schema_titles = array();
		foreach ( $errors as $error ) {
			if ( isset( $error['schema']['title'] ) ) {
				$schema_titles[] = $error['schema']['title'];
			}
		}

		if ( count( $schema_titles ) === count( $errors ) ) {
			/* translators: 1: Parameter, 2: Schema titles. */
			return $create_error( 'rest_no_matching_schema', WP_Formatting_Functions::wp_sprintf( __( '%1$s is not a valid %2$l.' ), $param, $schema_titles ) );
		}

		/* translators: %s: Parameter. */
		return $create_error( 'rest_no_matching_schema', sprintf( __( '%s does not match any of the expected formats.' ), $param ) );
	}

	/** @see rest_find_any_matching_schema() */
	public static function rest_find_any_matching_schema( $value, $args, $param, ?callable $create_error = null ) {
		$create_error ??= array( WP_Error_Factory::class, 'create' );

		$errors = array();

		foreach ( $args['anyOf'] as $index => $schema ) {
			if ( ! isset( $schema['type'] ) && isset( $args['type'] ) ) {
				$schema['type'] = $args['type'];
			}

			$is_valid = WP_REST_Api_Functions::rest_validate_value_from_schema( $value, $schema, $param, create_error: $create_error );
			if ( ! WP_Load_Functions::is_wp_error( $is_valid ) ) {
				return $schema;
			}

			$errors[] = array(
				'error_object' => $is_valid,
				'schema'       => $schema,
				'index'        => $index,
			);
		}

		return WP_REST_Api_Functions::rest_get_combining_operation_error( $value, $param, $errors, create_error: $create_error );
	}

	/** @see rest_find_one_matching_schema() */
	public static function rest_find_one_matching_schema( $value, $args, $param, $stop_after_first_match = false, ?callable $create_error = null ) {
		$create_error ??= array( WP_Error_Factory::class, 'create' );

		$matching_schemas = array();
		$errors           = array();

		foreach ( $args['oneOf'] as $index => $schema ) {
			if ( ! isset( $schema['type'] ) && isset( $args['type'] ) ) {
				$schema['type'] = $args['type'];
			}

			$is_valid = WP_REST_Api_Functions::rest_validate_value_from_schema( $value, $schema, $param, create_error: $create_error );
			if ( ! WP_Load_Functions::is_wp_error( $is_valid ) ) {
				if ( $stop_after_first_match ) {
					return $schema;
				}

				$matching_schemas[] = array(
					'schema_object' => $schema,
					'index'         => $index,
				);
			} else {
				$errors[] = array(
					'error_object' => $is_valid,
					'schema'       => $schema,
					'index'        => $index,
				);
			}
		}

		if ( ! $matching_schemas ) {
			return WP_REST_Api_Functions::rest_get_combining_operation_error( $value, $param, $errors, create_error: $create_error );
		}

		if ( count( $matching_schemas ) > 1 ) {
			$schema_positions = array();
			$schema_titles    = array();

			foreach ( $matching_schemas as $schema ) {
				$schema_positions[] = $schema['index'];

				if ( isset( $schema['schema_object']['title'] ) ) {
					$schema_titles[] = $schema['schema_object']['title'];
				}
			}

			// If each schema has a title, include those titles in the error message.
			if ( count( $schema_titles ) === count( $matching_schemas ) ) {
				return $create_error(
					'rest_one_of_multiple_matches',
					/* translators: 1: Parameter, 2: Schema titles. */
					WP_Formatting_Functions::wp_sprintf( __( '%1$s matches %2$l, but should match only one.' ), $param, $schema_titles ),
					array( 'positions' => $schema_positions )
				);
			}

			return $create_error(
				'rest_one_of_multiple_matches',
				/* translators: %s: Parameter. */
				sprintf( __( '%s matches more than one of the expected formats.' ), $param ),
				array( 'positions' => $schema_positions )
			);
		}

		return $matching_schemas[0]['schema_object'];
	}

	/** @see rest_validate_enum() */
	public static function rest_validate_enum( $value, $args, $param, ?callable $create_error = null ) {
		$create_error ??= array( WP_Error_Factory::class, 'create' );

		$sanitized_value = WP_REST_Api_Functions::rest_sanitize_value_from_schema( $value, $args, $param, create_error: $create_error );
		if ( WP_Load_Functions::is_wp_error( $sanitized_value ) ) {
			return $sanitized_value;
		}

		foreach ( $args['enum'] as $enum_value ) {
			if ( WP_REST_Api_Functions::rest_are_values_equal( $sanitized_value, $enum_value ) ) {
				return true;
			}
		}

		$encoded_enum_values = array();
		foreach ( $args['enum'] as $enum_value ) {
			$encoded_enum_values[] = is_scalar( $enum_value ) ? $enum_value : WP_Functions_Functions::wp_json_encode( $enum_value );
		}

		if ( count( $encoded_enum_values ) === 1 ) {
			/* translators: 1: Parameter, 2: Valid values. */
			return $create_error( 'rest_not_in_enum', WP_Formatting_Functions::wp_sprintf( __( '%1$s is not %2$s.' ), $param, $encoded_enum_values[0] ) );
		}

		/* translators: 1: Parameter, 2: List of valid values. */
		return $create_error( 'rest_not_in_enum', WP_Formatting_Functions::wp_sprintf( __( '%1$s is not one of %2$l.' ), $param, $encoded_enum_values ) );
	}

	/** @see rest_get_allowed_schema_keywords() */
	public static function rest_get_allowed_schema_keywords() {
		return array(
			'title',
			'description',
			'default',
			'type',
			'format',
			'enum',
			'items',
			'properties',
			'additionalProperties',
			'patternProperties',
			'minProperties',
			'maxProperties',
			'minimum',
			'maximum',
			'exclusiveMinimum',
			'exclusiveMaximum',
			'multipleOf',
			'minLength',
			'maxLength',
			'pattern',
			'minItems',
			'maxItems',
			'uniqueItems',
			'anyOf',
			'oneOf',
		);
	}

	/** @see rest_validate_null_value_from_schema() */
	public static function rest_validate_null_value_from_schema( $value, $param, ?callable $create_error = null ) {
		$create_error ??= array( WP_Error_Factory::class, 'create' );

		if ( null !== $value ) {
			return $create_error(
				'rest_invalid_type',
				/* translators: 1: Parameter, 2: Type name. */
				sprintf( __( '%1$s is not of type %2$s.' ), $param, 'null' ),
				array( 'param' => $param )
			);
		}

		return true;
	}

	/** @see rest_validate_boolean_value_from_schema() */
	public static function rest_validate_boolean_value_from_schema( $value, $param, ?callable $create_error = null ) {
		$create_error ??= array( WP_Error_Factory::class, 'create' );

		if ( ! WP_REST_Api_Functions::rest_is_boolean( $value ) ) {
			return $create_error(
				'rest_invalid_type',
				/* translators: 1: Parameter, 2: Type name. */
				sprintf( __( '%1$s is not of type %2$s.' ), $param, 'boolean' ),
				array( 'param' => $param )
			);
		}

		return true;
	}

	/** @see rest_validate_object_value_from_schema() */
	public static function rest_validate_object_value_from_schema( $value, $args, $param, ?callable $create_error = null ) {
		$create_error ??= array( WP_Error_Factory::class, 'create' );

		if ( ! WP_REST_Api_Functions::rest_is_object( $value ) ) {
			return $create_error(
				'rest_invalid_type',
				/* translators: 1: Parameter, 2: Type name. */
				sprintf( __( '%1$s is not of type %2$s.' ), $param, 'object' ),
				array( 'param' => $param )
			);
		}

		$value = WP_REST_Api_Functions::rest_sanitize_object( $value );

		if ( isset( $args['required'] ) && is_array( $args['required'] ) ) { // schema version 4
			foreach ( $args['required'] as $name ) {
				if ( ! array_key_exists( $name, $value ) ) {
					return $create_error(
						'rest_property_required',
						/* translators: 1: Property of an object, 2: Parameter. */
						sprintf( __( '%1$s is a required property of %2$s.' ), $name, $param )
					);
				}
			}
		} elseif ( isset( $args['properties'] ) ) { // schema version 3
			foreach ( $args['properties'] as $name => $property ) {
				if ( isset( $property['required'] ) && true === $property['required'] && ! array_key_exists( $name, $value ) ) {
					return $create_error(
						'rest_property_required',
						/* translators: 1: Property of an object, 2: Parameter. */
						sprintf( __( '%1$s is a required property of %2$s.' ), $name, $param )
					);
				}
			}
		}

		foreach ( $value as $property => $v ) {
			if ( isset( $args['properties'][ $property ] ) ) {
				$is_valid = WP_REST_Api_Functions::rest_validate_value_from_schema( $v, $args['properties'][ $property ], $param . '[' . $property . ']', create_error: $create_error );
				if ( WP_Load_Functions::is_wp_error( $is_valid ) ) {
					return $is_valid;
				}
				continue;
			}

			$pattern_property_schema = WP_REST_Api_Functions::rest_find_matching_pattern_property_schema( $property, $args );
			if ( null !== $pattern_property_schema ) {
				$is_valid = WP_REST_Api_Functions::rest_validate_value_from_schema( $v, $pattern_property_schema, $param . '[' . $property . ']', create_error: $create_error );
				if ( WP_Load_Functions::is_wp_error( $is_valid ) ) {
					return $is_valid;
				}
				continue;
			}

			if ( isset( $args['additionalProperties'] ) ) {
				if ( false === $args['additionalProperties'] ) {
					return $create_error(
						'rest_additional_properties_forbidden',
						/* translators: %s: Property of an object. */
						sprintf( __( '%1$s is not a valid property of Object.' ), $property )
					);
				}

				if ( is_array( $args['additionalProperties'] ) ) {
					$is_valid = WP_REST_Api_Functions::rest_validate_value_from_schema( $v, $args['additionalProperties'], $param . '[' . $property . ']', create_error: $create_error );
					if ( WP_Load_Functions::is_wp_error( $is_valid ) ) {
						return $is_valid;
					}
				}
			}
		}

		if ( isset( $args['minProperties'] ) && count( $value ) < $args['minProperties'] ) {
			return $create_error(
				'rest_too_few_properties',
				sprintf(
					/* translators: 1: Parameter, 2: Number. */
					_n(
						'%1$s must contain at least %2$s property.',
						'%1$s must contain at least %2$s properties.',
						$args['minProperties']
					),
					$param,
					\number_format_i18n( $args['minProperties'] )
				)
			);
		}

		if ( isset( $args['maxProperties'] ) && count( $value ) > $args['maxProperties'] ) {
			return $create_error(
				'rest_too_many_properties',
				sprintf(
					/* translators: 1: Parameter, 2: Number. */
					_n(
						'%1$s must contain at most %2$s property.',
						'%1$s must contain at most %2$s properties.',
						$args['maxProperties']
					),
					$param,
					\number_format_i18n( $args['maxProperties'] )
				)
			);
		}

		return true;
	}

	/** @see rest_validate_array_value_from_schema() */
	public static function rest_validate_array_value_from_schema( $value, $args, $param, ?callable $create_error = null ) {
		$create_error ??= array( WP_Error_Factory::class, 'create' );

		if ( ! WP_REST_Api_Functions::rest_is_array( $value ) ) {
			return $create_error(
				'rest_invalid_type',
				/* translators: 1: Parameter, 2: Type name. */
				sprintf( __( '%1$s is not of type %2$s.' ), $param, 'array' ),
				array( 'param' => $param )
			);
		}

		$value = WP_REST_Api_Functions::rest_sanitize_array( $value );

		if ( isset( $args['items'] ) ) {
			foreach ( $value as $index => $v ) {
				$is_valid = WP_REST_Api_Functions::rest_validate_value_from_schema( $v, $args['items'], $param . '[' . $index . ']', create_error: $create_error );
				if ( WP_Load_Functions::is_wp_error( $is_valid ) ) {
					return $is_valid;
				}
			}
		}

		if ( isset( $args['minItems'] ) && count( $value ) < $args['minItems'] ) {
			return $create_error(
				'rest_too_few_items',
				sprintf(
					/* translators: 1: Parameter, 2: Number. */
					_n(
						'%1$s must contain at least %2$s item.',
						'%1$s must contain at least %2$s items.',
						$args['minItems']
					),
					$param,
					\number_format_i18n( $args['minItems'] )
				)
			);
		}

		if ( isset( $args['maxItems'] ) && count( $value ) > $args['maxItems'] ) {
			return $create_error(
				'rest_too_many_items',
				sprintf(
					/* translators: 1: Parameter, 2: Number. */
					_n(
						'%1$s must contain at most %2$s item.',
						'%1$s must contain at most %2$s items.',
						$args['maxItems']
					),
					$param,
					\number_format_i18n( $args['maxItems'] )
				)
			);
		}

		if ( ! empty( $args['uniqueItems'] ) && ! WP_REST_Api_Functions::rest_validate_array_contains_unique_items( $value ) ) {
			/* translators: %s: Parameter. */
			return $create_error( 'rest_duplicate_items', sprintf( __( '%s has duplicate items.' ), $param ) );
		}

		return true;
	}

	/** @see rest_validate_number_value_from_schema() */
	public static function rest_validate_number_value_from_schema( $value, $args, $param, ?callable $create_error = null ) {
		$create_error ??= array( WP_Error_Factory::class, 'create' );

		if ( ! is_numeric( $value ) ) {
			return $create_error(
				'rest_invalid_type',
				/* translators: 1: Parameter, 2: Type name. */
				sprintf( __( '%1$s is not of type %2$s.' ), $param, $args['type'] ),
				array( 'param' => $param )
			);
		}

		if ( isset( $args['multipleOf'] ) && fmod( $value, $args['multipleOf'] ) !== 0.0 ) {
			return $create_error(
				'rest_invalid_multiple',
				/* translators: 1: Parameter, 2: Multiplier. */
				sprintf( __( '%1$s must be a multiple of %2$s.' ), $param, $args['multipleOf'] )
			);
		}

		if ( isset( $args['minimum'] ) && ! isset( $args['maximum'] ) ) {
			if ( ! empty( $args['exclusiveMinimum'] ) && $value <= $args['minimum'] ) {
				return $create_error(
					'rest_out_of_bounds',
					/* translators: 1: Parameter, 2: Minimum number. */
					sprintf( __( '%1$s must be greater than %2$d' ), $param, $args['minimum'] )
				);
			}

			if ( empty( $args['exclusiveMinimum'] ) && $value < $args['minimum'] ) {
				return $create_error(
					'rest_out_of_bounds',
					/* translators: 1: Parameter, 2: Minimum number. */
					sprintf( __( '%1$s must be greater than or equal to %2$d' ), $param, $args['minimum'] )
				);
			}
		}

		if ( isset( $args['maximum'] ) && ! isset( $args['minimum'] ) ) {
			if ( ! empty( $args['exclusiveMaximum'] ) && $value >= $args['maximum'] ) {
				return $create_error(
					'rest_out_of_bounds',
					/* translators: 1: Parameter, 2: Maximum number. */
					sprintf( __( '%1$s must be less than %2$d' ), $param, $args['maximum'] )
				);
			}

			if ( empty( $args['exclusiveMaximum'] ) && $value > $args['maximum'] ) {
				return $create_error(
					'rest_out_of_bounds',
					/* translators: 1: Parameter, 2: Maximum number. */
					sprintf( __( '%1$s must be less than or equal to %2$d' ), $param, $args['maximum'] )
				);
			}
		}

		if ( isset( $args['minimum'], $args['maximum'] ) ) {
			if ( ! empty( $args['exclusiveMinimum'] ) && ! empty( $args['exclusiveMaximum'] ) ) {
				if ( $value >= $args['maximum'] || $value <= $args['minimum'] ) {
					return $create_error(
						'rest_out_of_bounds',
						sprintf(
							/* translators: 1: Parameter, 2: Minimum number, 3: Maximum number. */
							__( '%1$s must be between %2$d (exclusive) and %3$d (exclusive)' ),
							$param,
							$args['minimum'],
							$args['maximum']
						)
					);
				}
			}

			if ( ! empty( $args['exclusiveMinimum'] ) && empty( $args['exclusiveMaximum'] ) ) {
				if ( $value > $args['maximum'] || $value <= $args['minimum'] ) {
					return $create_error(
						'rest_out_of_bounds',
						sprintf(
							/* translators: 1: Parameter, 2: Minimum number, 3: Maximum number. */
							__( '%1$s must be between %2$d (exclusive) and %3$d (inclusive)' ),
							$param,
							$args['minimum'],
							$args['maximum']
						)
					);
				}
			}

			if ( ! empty( $args['exclusiveMaximum'] ) && empty( $args['exclusiveMinimum'] ) ) {
				if ( $value >= $args['maximum'] || $value < $args['minimum'] ) {
					return $create_error(
						'rest_out_of_bounds',
						sprintf(
							/* translators: 1: Parameter, 2: Minimum number, 3: Maximum number. */
							__( '%1$s must be between %2$d (inclusive) and %3$d (exclusive)' ),
							$param,
							$args['minimum'],
							$args['maximum']
						)
					);
				}
			}

			if ( empty( $args['exclusiveMinimum'] ) && empty( $args['exclusiveMaximum'] ) ) {
				if ( $value > $args['maximum'] || $value < $args['minimum'] ) {
					return $create_error(
						'rest_out_of_bounds',
						sprintf(
							/* translators: 1: Parameter, 2: Minimum number, 3: Maximum number. */
							__( '%1$s must be between %2$d (inclusive) and %3$d (inclusive)' ),
							$param,
							$args['minimum'],
							$args['maximum']
						)
					);
				}
			}
		}

		return true;
	}

	/** @see rest_validate_string_value_from_schema() */
	public static function rest_validate_string_value_from_schema( $value, $args, $param, ?callable $create_error = null ) {
		$create_error ??= array( WP_Error_Factory::class, 'create' );

		if ( ! is_string( $value ) ) {
			return $create_error(
				'rest_invalid_type',
				/* translators: 1: Parameter, 2: Type name. */
				sprintf( __( '%1$s is not of type %2$s.' ), $param, 'string' ),
				array( 'param' => $param )
			);
		}

		if ( isset( $args['minLength'] ) && mb_strlen( $value ) < $args['minLength'] ) {
			return $create_error(
				'rest_too_short',
				sprintf(
					/* translators: 1: Parameter, 2: Number of characters. */
					_n(
						'%1$s must be at least %2$s character long.',
						'%1$s must be at least %2$s characters long.',
						$args['minLength']
					),
					$param,
					\number_format_i18n( $args['minLength'] )
				)
			);
		}

		if ( isset( $args['maxLength'] ) && mb_strlen( $value ) > $args['maxLength'] ) {
			return $create_error(
				'rest_too_long',
				sprintf(
					/* translators: 1: Parameter, 2: Number of characters. */
					_n(
						'%1$s must be at most %2$s character long.',
						'%1$s must be at most %2$s characters long.',
						$args['maxLength']
					),
					$param,
					\number_format_i18n( $args['maxLength'] )
				)
			);
		}

		if ( isset( $args['pattern'] ) && ! WP_REST_Api_Functions::rest_validate_json_schema_pattern( $args['pattern'], $value ) ) {
			return $create_error(
				'rest_invalid_pattern',
				/* translators: 1: Parameter, 2: Pattern. */
				sprintf( __( '%1$s does not match pattern %2$s.' ), $param, $args['pattern'] )
			);
		}

		return true;
	}

	/** @see rest_validate_integer_value_from_schema() */
	public static function rest_validate_integer_value_from_schema( $value, $args, $param, ?callable $create_error = null ) {
		$create_error ??= array( WP_Error_Factory::class, 'create' );

		$is_valid_number = WP_REST_Api_Functions::rest_validate_number_value_from_schema( $value, $args, $param, create_error: $create_error );
		if ( WP_Load_Functions::is_wp_error( $is_valid_number ) ) {
			return $is_valid_number;
		}

		if ( ! WP_REST_Api_Functions::rest_is_integer( $value ) ) {
			return $create_error(
				'rest_invalid_type',
				/* translators: 1: Parameter, 2: Type name. */
				sprintf( __( '%1$s is not of type %2$s.' ), $param, 'integer' ),
				array( 'param' => $param )
			);
		}

		return true;
	}

	/** @see rest_preload_api_request() */
	public static function rest_preload_api_request( $memo, $path, ?callable $create_request = null ) {
		$create_request ??= array( WP_REST_Request_Factory::class, 'create' );

		/*
		 * array_reduce() doesn't support passing an array in PHP 5.2,
		 * so we need to make sure we start with one.
		 */
		if ( ! is_array( $memo ) ) {
			$memo = array();
		}

		if ( empty( $path ) ) {
			return $memo;
		}

		$method = 'GET';
		if ( is_array( $path ) && 2 === count( $path ) ) {
			$method = end( $path );
			$path   = reset( $path );

			if ( ! in_array( $method, array( 'GET', 'OPTIONS' ), true ) ) {
				$method = 'GET';
			}
		}

		// Remove trailing slashes at the end of the REST API path (query part).
		$path = WP_Formatting_Functions::untrailingslashit( $path );
		if ( empty( $path ) ) {
			$path = '/';
		}

		$path_parts = parse_url( $path );
		if ( false === $path_parts ) {
			return $memo;
		}

		if ( isset( $path_parts['path'] ) && '/' !== $path_parts['path'] ) {
			// Remove trailing slashes from the "path" part of the REST API path.
			$path_parts['path'] = WP_Formatting_Functions::untrailingslashit( $path_parts['path'] );
			$path               = str_contains( $path, '?' ) ?
				$path_parts['path'] . '?' . ( $path_parts['query'] ?? '' ) :
				$path_parts['path'];
		}

		$request = $create_request( $method, $path_parts['path'] );
		if ( ! empty( $path_parts['query'] ) ) {
			parse_str( $path_parts['query'], $query_params );
			$request->set_query_params( $query_params );
		}

		$response = WP_REST_Api_Functions::rest_do_request( $request );
		if ( 200 === $response->status ) {
			$server = \rest_get_server();
			/** This filter is documented in wp-includes/rest-api/class-wp-rest-server.php */
			$response = apply_filters( 'rest_post_dispatch', WP_REST_Api_Functions::rest_ensure_response( $response ), $server, $request );
			$embed    = $request->has_param( '_embed' ) ? WP_REST_Api_Functions::rest_parse_embed_param( $request['_embed'] ) : false;
			$data     = $server->response_to_data( $response, $embed );

			if ( 'OPTIONS' === $method ) {
				$memo[ $method ][ $path ] = array(
					'body'    => $data,
					'headers' => $response->headers,
				);
			} else {
				$memo[ $path ] = array(
					'body'    => $data,
					'headers' => $response->headers,
				);
			}
		}

		return $memo;
	}

	/** @see rest_parse_embed_param() */
	public static function rest_parse_embed_param( $embed ) {
		if ( ! $embed || 'true' === $embed || '1' === $embed ) {
			return true;
		}

		$rels = WP_Functions_Functions::wp_parse_list( $embed );

		if ( ! $rels ) {
			return true;
		}

		return $rels;
	}

	/** @see rest_filter_response_by_context() */
	public static function rest_filter_response_by_context( $response_data, $schema, $context ) {
		if ( isset( $schema['anyOf'] ) ) {
			$matching_schema = WP_REST_Api_Functions::rest_find_any_matching_schema( $response_data, $schema, '' );
			if ( ! WP_Load_Functions::is_wp_error( $matching_schema ) ) {
				if ( ! isset( $schema['type'] ) ) {
					$schema['type'] = $matching_schema['type'];
				}

				$response_data = WP_REST_Api_Functions::rest_filter_response_by_context( $response_data, $matching_schema, $context );
			}
		}

		if ( isset( $schema['oneOf'] ) ) {
			$matching_schema = WP_REST_Api_Functions::rest_find_one_matching_schema( $response_data, $schema, '', true );
			if ( ! WP_Load_Functions::is_wp_error( $matching_schema ) ) {
				if ( ! isset( $schema['type'] ) ) {
					$schema['type'] = $matching_schema['type'];
				}

				$response_data = WP_REST_Api_Functions::rest_filter_response_by_context( $response_data, $matching_schema, $context );
			}
		}

		if ( ! is_array( $response_data ) && ! is_object( $response_data ) ) {
			return $response_data;
		}

		if ( isset( $schema['type'] ) ) {
			$type = $schema['type'];
		} elseif ( isset( $schema['properties'] ) ) {
			$type = 'object'; // Back compat if a developer accidentally omitted the type.
		} else {
			return $response_data;
		}

		$is_array_type  = 'array' === $type || ( is_array( $type ) && in_array( 'array', $type, true ) );
		$is_object_type = 'object' === $type || ( is_array( $type ) && in_array( 'object', $type, true ) );

		if ( $is_array_type && $is_object_type ) {
			if ( WP_REST_Api_Functions::rest_is_array( $response_data ) ) {
				$is_object_type = false;
			} else {
				$is_array_type = false;
			}
		}

		$has_additional_properties = $is_object_type && isset( $schema['additionalProperties'] ) && is_array( $schema['additionalProperties'] );

		foreach ( $response_data as $key => $value ) {
			$check = array();

			if ( $is_array_type ) {
				$check = $schema['items'] ?? array();
			} elseif ( $is_object_type ) {
				if ( isset( $schema['properties'][ $key ] ) ) {
					$check = $schema['properties'][ $key ];
				} else {
					$pattern_property_schema = WP_REST_Api_Functions::rest_find_matching_pattern_property_schema( $key, $schema );
					if ( null !== $pattern_property_schema ) {
						$check = $pattern_property_schema;
					} elseif ( $has_additional_properties ) {
						$check = $schema['additionalProperties'];
					}
				}
			}

			if ( ! isset( $check['context'] ) ) {
				continue;
			}

			if ( ! in_array( $context, $check['context'], true ) ) {
				if ( $is_array_type ) {
					// All array items share schema, so there's no need to check each one.
					$response_data = array();
					break;
				}

				if ( is_object( $response_data ) ) {
					unset( $response_data->$key );
				} else {
					unset( $response_data[ $key ] );
				}
			} elseif ( is_array( $value ) || is_object( $value ) ) {
				$new_value = WP_REST_Api_Functions::rest_filter_response_by_context( $value, $check, $context );

				if ( is_object( $response_data ) ) {
					$response_data->$key = $new_value;
				} else {
					$response_data[ $key ] = $new_value;
				}
			}
		}

		return $response_data;
	}

	/** @see rest_default_additional_properties_to_false() */
	public static function rest_default_additional_properties_to_false( $schema ) {
		$type = (array) $schema['type'];

		if ( in_array( 'object', $type, true ) ) {
			if ( isset( $schema['properties'] ) ) {
				foreach ( $schema['properties'] as $key => $child_schema ) {
					$schema['properties'][ $key ] = WP_REST_Api_Functions::rest_default_additional_properties_to_false( $child_schema );
				}
			}

			if ( isset( $schema['patternProperties'] ) ) {
				foreach ( $schema['patternProperties'] as $key => $child_schema ) {
					$schema['patternProperties'][ $key ] = WP_REST_Api_Functions::rest_default_additional_properties_to_false( $child_schema );
				}
			}

			if ( ! isset( $schema['additionalProperties'] ) ) {
				$schema['additionalProperties'] = false;
			}
		}

		if ( in_array( 'array', $type, true ) ) {
			if ( isset( $schema['items'] ) ) {
				$schema['items'] = WP_REST_Api_Functions::rest_default_additional_properties_to_false( $schema['items'] );
			}
		}

		return $schema;
	}

	/** @see rest_get_route_for_post() */
	public static function rest_get_route_for_post( $post ) {
		$post = \get_post( $post );

		if ( ! $post instanceof WP_Post ) {
			return '';
		}

		$post_type_route = WP_REST_Api_Functions::rest_get_route_for_post_type_items( $post->post_type );
		if ( ! $post_type_route ) {
			return '';
		}

		$route = sprintf( '%s/%d', $post_type_route, $post->ID );

		/**
		 * Filters the REST API route for a post.
		 *
		 * @since 5.5.0
		 *
		 * @param string  $route The route path.
		 * @param WP_Post $post  The post object.
		 */
		return apply_filters( 'rest_route_for_post', $route, $post );
	}

	/** @see rest_get_route_for_post_type_items() */
	public static function rest_get_route_for_post_type_items( $post_type ) {
		$post_type = \get_post_type_object( $post_type );
		if ( ! $post_type ) {
			return '';
		}

		if ( ! $post_type->show_in_rest ) {
			return '';
		}

		$namespace = ! empty( $post_type->rest_namespace ) ? $post_type->rest_namespace : 'wp/v2';
		$rest_base = ! empty( $post_type->rest_base ) ? $post_type->rest_base : $post_type->name;
		$route     = sprintf( '/%s/%s', $namespace, $rest_base );

		/**
		 * Filters the REST API route for a post type.
		 *
		 * @since 5.9.0
		 *
		 * @param string       $route      The route path.
		 * @param WP_Post_Type $post_type  The post type object.
		 */
		return apply_filters( 'rest_route_for_post_type_items', $route, $post_type );
	}

	/** @see rest_get_route_for_term() */
	public static function rest_get_route_for_term( $term ) {
		$term = WP_Taxonomy_Functions::get_term( $term );

		if ( ! $term instanceof WP_Term ) {
			return '';
		}

		$taxonomy_route = WP_REST_Api_Functions::rest_get_route_for_taxonomy_items( $term->taxonomy );
		if ( ! $taxonomy_route ) {
			return '';
		}

		$route = sprintf( '%s/%d', $taxonomy_route, $term->term_id );

		/**
		 * Filters the REST API route for a term.
		 *
		 * @since 5.5.0
		 *
		 * @param string  $route The route path.
		 * @param WP_Term $term  The term object.
		 */
		return apply_filters( 'rest_route_for_term', $route, $term );
	}

	/** @see rest_get_route_for_taxonomy_items() */
	public static function rest_get_route_for_taxonomy_items( $taxonomy ) {
		$taxonomy = \get_taxonomy( $taxonomy );
		if ( ! $taxonomy ) {
			return '';
		}

		if ( ! $taxonomy->show_in_rest ) {
			return '';
		}

		$namespace = ! empty( $taxonomy->rest_namespace ) ? $taxonomy->rest_namespace : 'wp/v2';
		$rest_base = ! empty( $taxonomy->rest_base ) ? $taxonomy->rest_base : $taxonomy->name;
		$route     = sprintf( '/%s/%s', $namespace, $rest_base );

		/**
		 * Filters the REST API route for a taxonomy.
		 *
		 * @since 5.9.0
		 *
		 * @param string      $route    The route path.
		 * @param WP_Taxonomy $taxonomy The taxonomy object.
		 */
		return apply_filters( 'rest_route_for_taxonomy_items', $route, $taxonomy );
	}

	/** @see rest_get_queried_resource_route() */
	public static function rest_get_queried_resource_route() {
		if ( \is_singular() ) {
			$route = WP_REST_Api_Functions::rest_get_route_for_post( \get_queried_object() );
		} elseif ( \is_category() || \is_tag() || \is_tax() ) {
			$route = WP_REST_Api_Functions::rest_get_route_for_term( \get_queried_object() );
		} elseif ( \is_author() ) {
			$route = '/wp/v2/users/' . \get_queried_object_id();
		} else {
			$route = '';
		}

		/**
		 * Filters the REST route for the currently queried object.
		 *
		 * @since 5.5.0
		 *
		 * @param string $link The route with a leading slash, or an empty string.
		 */
		return apply_filters( 'rest_queried_resource_route', $route );
	}

	/** @see rest_get_endpoint_args_for_schema() */
	public static function rest_get_endpoint_args_for_schema( $schema, $method = WP_REST_Server::CREATABLE ) {

		$schema_properties       = ! empty( $schema['properties'] ) ? $schema['properties'] : array();
		$endpoint_args           = array();
		$valid_schema_properties = WP_REST_Api_Functions::rest_get_allowed_schema_keywords();
		$valid_schema_properties = array_diff( $valid_schema_properties, array( 'default', 'required' ) );

		foreach ( $schema_properties as $field_id => $params ) {

			// Arguments specified as `readonly` are not allowed to be set.
			if ( ! empty( $params['readonly'] ) ) {
				continue;
			}

			$endpoint_args[ $field_id ] = array(
				'validate_callback' => 'rest_validate_request_arg',
				'sanitize_callback' => 'rest_sanitize_request_arg',
			);

			if ( WP_REST_Server::CREATABLE === $method && isset( $params['default'] ) ) {
				$endpoint_args[ $field_id ]['default'] = $params['default'];
			}

			if ( WP_REST_Server::CREATABLE === $method && ! empty( $params['required'] ) ) {
				$endpoint_args[ $field_id ]['required'] = true;
			}

			foreach ( $valid_schema_properties as $schema_prop ) {
				if ( isset( $params[ $schema_prop ] ) ) {
					$endpoint_args[ $field_id ][ $schema_prop ] = $params[ $schema_prop ];
				}
			}

			// Merge in any options provided by the schema property.
			if ( isset( $params['arg_options'] ) ) {

				// Only use required / default from arg_options on CREATABLE endpoints.
				if ( WP_REST_Server::CREATABLE !== $method ) {
					$params['arg_options'] = array_diff_key(
						$params['arg_options'],
						array(
							'required' => '',
							'default'  => '',
						)
					);
				}

				$endpoint_args[ $field_id ] = array_merge( $endpoint_args[ $field_id ], $params['arg_options'] );
			}
		}

		return $endpoint_args;
	}

	/** @see rest_restrict_privacy_policy_page_setting_update() */
	public static function rest_restrict_privacy_policy_page_setting_update( $updated, $name ) {
		if ( 'page_for_privacy_policy' === $name && ! WP_Capabilities_Functions::current_user_can( 'manage_privacy_options' ) ) {
			return true;
		}
		return $updated;
	}

	/** @see wp_is_rest_endpoint() */
	public static function wp_is_rest_endpoint( &$wp_rest_server ) {
		/* @var WP_REST_Server $wp_rest_server */
		// Check whether this is a standalone REST request.
		$is_rest_endpoint = WP_Functions_Functions::wp_is_serving_rest_request();
		if ( ! $is_rest_endpoint ) {
			// Otherwise, check whether an internal REST request is currently being handled.
			$is_rest_endpoint = isset( $wp_rest_server )
				&& $wp_rest_server->is_dispatching();
		}

		/**
		 * Filters whether a REST endpoint request is currently being handled.
		 *
		 * This may be a standalone REST API request, or an internal request dispatched from within a regular page load.
		 *
		 * @since 6.5.0
		 *
		 * @param bool $is_request_endpoint Whether a REST endpoint request is currently being handled.
		 */
		return (bool) apply_filters( 'wp_is_rest_endpoint', $is_rest_endpoint );
	}

	/** @see register_rest_route() */
	public static function register_rest_route( $route_namespace, $route, $args = array(), $override = false ) {
		if ( empty( $route_namespace ) ) {
			/*
			 * Non-namespaced routes are not allowed, with the exception of the main
			 * and namespace indexes. If you really need to register a
			 * non-namespaced route, call `WP_REST_Server::register_route` directly.
			 */
			WP_Functions_Functions::_doing_it_wrong(
				'register_rest_route',
				sprintf(
					/* translators: 1: string value of the namespace, 2: string value of the route. */
					__( 'Routes must be namespaced with plugin or theme name and version. Instead there seems to be an empty namespace \'%1$s\' for route \'%2$s\'.' ),
					'<code>' . $route_namespace . '</code>',
					'<code>' . $route . '</code>'
				),
				'4.4.0'
			);
			return false;
		} elseif ( empty( $route ) ) {
			WP_Functions_Functions::_doing_it_wrong(
				'register_rest_route',
				sprintf(
					/* translators: 1: string value of the namespace, 2: string value of the route. */
					__( 'Route must be specified. Instead within the namespace \'%1$s\', there seems to be an empty route \'%2$s\'.' ),
					'<code>' . $route_namespace . '</code>',
					'<code>' . $route . '</code>'
				),
				'4.4.0'
			);
			return false;
		}

		$clean_namespace = trim( $route_namespace, '/' );

		if ( $clean_namespace !== $route_namespace ) {
			WP_Functions_Functions::_doing_it_wrong(
				'register_rest_route',
				sprintf(
					/* translators: 1: string value of the namespace, 2: string value of the route. */
					__( 'Namespace must not start or end with a slash. Instead namespace \'%1$s\' for route \'%2$s\' seems to contain a slash.' ),
					'<code>' . $route_namespace . '</code>',
					'<code>' . $route . '</code>'
				),
				'5.4.2'
			);
		}

		if ( ! \did_action( 'rest_api_init' ) ) {
			WP_Functions_Functions::_doing_it_wrong(
				'register_rest_route',
				sprintf(
					/* translators: 1: rest_api_init, 2: string value of the route, 3: string value of the namespace. */
					__( 'REST API routes must be registered on the %1$s action. Instead route \'%2$s\' with namespace \'%3$s\' was not registered on this action.' ),
					'<code>rest_api_init</code>',
					'<code>' . $route . '</code>',
					'<code>' . $route_namespace . '</code>'
				),
				'5.1.0'
			);
		}

		if ( isset( $args['args'] ) ) {
			$common_args = $args['args'];
			unset( $args['args'] );
		} else {
			$common_args = array();
		}

		if ( isset( $args['callback'] ) ) {
			// Upgrade a single set to multiple.
			$args = array( $args );
		}

		$defaults = array(
			'methods'  => 'GET',
			'callback' => null,
			'args'     => array(),
		);

		foreach ( $args as $key => &$arg_group ) {
			if ( ! is_numeric( $key ) ) {
				// Route option, skip here.
				continue;
			}

			$arg_group         = array_merge( $defaults, $arg_group );
			$arg_group['args'] = array_merge( $common_args, $arg_group['args'] );

			if ( ! isset( $arg_group['permission_callback'] ) ) {
				WP_Functions_Functions::_doing_it_wrong(
					'register_rest_route',
					sprintf(
						/* translators: 1: The REST API route being registered, 2: The argument name, 3: The suggested function name. */
						__( 'The REST API route definition for %1$s is missing the required %2$s argument. For REST API routes that are intended to be public, use %3$s as the permission callback.' ),
						'<code>' . $clean_namespace . '/' . trim( $route, '/' ) . '</code>',
						'<code>permission_callback</code>',
						'<code>__return_true</code>'
					),
					'5.5.0'
				);
			}

			foreach ( $arg_group['args'] as $arg ) {
				if ( ! is_array( $arg ) ) {
					WP_Functions_Functions::_doing_it_wrong(
						'register_rest_route',
						sprintf(
							/* translators: 1: $args, 2: The REST API route being registered. */
							__( 'REST API %1$s should be an array of arrays. Non-array value detected for %2$s.' ),
							'<code>$args</code>',
							'<code>' . $clean_namespace . '/' . trim( $route, '/' ) . '</code>'
						),
						'6.1.0'
					);
					break; // Leave the foreach loop once a non-array argument was found.
				}
			}
		}

		$full_route = '/' . $clean_namespace . '/' . trim( $route, '/' );
		\rest_get_server()->register_route( $clean_namespace, $full_route, $args, $override );
		return true;
	}

	/** @see rest_send_cors_headers() */
	public static function rest_send_cors_headers( &$request_server, $value, $result = null, $request = null, $server = null ) {
		$origin = \get_http_origin();

		if ( $origin ) {
			// Requests from file:// and data: URLs send "Origin: null".
			if ( 'null' !== $origin ) {
				$origin = WP_Formatting_Functions::sanitize_url( $origin );
			}

			/*
			 * Send through the server when serving a REST request. A direct call without one
			 * sends the headers itself, so that it does not set up the REST server.
			 */
			if ( ! $server instanceof WP_REST_Server ) {
				$server = null;
			}
			$send_header = static function ( string $key, string $header_value ) use ( $server ): void {
				if ( $server ) {
					$server->send_header( $key, $header_value );
				} elseif ( ! headers_sent() ) {
					header( "{$key}: {$header_value}" );
				}
			};

			$send_header( 'Access-Control-Allow-Origin', $origin );

			/*
			 * The response's own headers have already been sent, and header() replaces them,
			 * so seed the list from any value the response set rather than discarding it.
			 */
			$response_headers = ( $result instanceof WP_HTTP_Response ) ? $result->get_headers() : array();
			$response_headers = array_change_key_case( $response_headers );

			/**
			 * Parses a list of methods, keeping only syntactically valid method tokens (RFC 9110, section 9.1).
			 *
			 * @phpstan-var Closure(mixed): list<non-empty-string> $parse_methods
			 */
			$parse_methods = static function ( $methods ): array {
				if ( is_array( $methods ) ) {
					// Join the entries so that each one is split like a string value, as in array( 'GET, POST' ).
					$methods = implode( ',', array_filter( $methods, 'is_string' ) );
				} elseif ( ! is_string( $methods ) ) {
					return array();
				}
				$methods = preg_grep( '/^[!#$%&\'*+.^_`|~0-9A-Za-z-]+$/D', array_unique( WP_Functions_Functions::wp_parse_list( $methods ) ) );
				return is_array( $methods ) ? array_values( $methods ) : array();
			};

			// Fall back to the default list when the response names no valid methods.
			$allow_methods = $parse_methods( $response_headers['access-control-allow-methods'] ?? null );
			if ( empty( $allow_methods ) ) {
				$allow_methods = array( 'OPTIONS', 'GET', 'POST', 'PUT', 'PATCH', 'DELETE' );
			}

			/**
			 * Filters the list of HTTP methods advertised to REST API CORS requests.
			 *
			 * The allowed methods are passed to the browser to specify which methods
			 * may be used in a cross-origin request to the REST API. The list is a
			 * fixed default and is not derived from the registered routes, so a site
			 * serving routes that accept other methods can advertise them here.
			 *
			 * If the response already set its own `Access-Control-Allow-Methods` header
			 * naming valid methods, `$allow_methods` is those methods instead of the default list.
			 * Entries that are not valid method tokens are dropped, and an empty list
			 * omits the header. A value that is neither an array nor a string is ignored.
			 *
			 * @since 7.2.0
			 *
			 * @param string[]             $allow_methods The list of HTTP methods to allow.
			 * @param WP_REST_Request|null $request       The request in context, if available.
			 */
			$filtered_methods = apply_filters( 'rest_allowed_cors_methods', $allow_methods, $request instanceof WP_REST_Request ? $request : null );

			// Keep the unfiltered list for a callback that does not return one, rather than omitting the header.
			if ( is_array( $filtered_methods ) || is_string( $filtered_methods ) ) {
				$allow_methods = $parse_methods( $filtered_methods );
			}

			if ( ! empty( $allow_methods ) ) {
				$send_header( 'Access-Control-Allow-Methods', implode( ', ', $allow_methods ) );
			} elseif ( $server ) {
				// Remove a value the response already sent.
				$server->remove_header( 'Access-Control-Allow-Methods' );
			} elseif ( ! headers_sent() ) {
				header_remove( 'Access-Control-Allow-Methods' );
			}

			$send_header( 'Access-Control-Allow-Credentials', 'true' );

			// WP_REST_Server::send_header() replaces a header, and Vary must be appended to.
			if ( ! headers_sent() ) {
				header( 'Vary: Origin', false );
			}
		} elseif ( ! headers_sent() && 'GET' === $request_server['REQUEST_METHOD'] && ! is_user_logged_in() ) {
			header( 'Vary: Origin', false );
		}

		return $value;
	}

	/** @see rest_is_integer() */
	public static function rest_is_integer( $maybe_integer ): bool {
		if ( is_int( $maybe_integer ) ) {
			return true;
		}

		// A canonical integer string of any magnitude — verified without float conversion.
		if ( is_string( $maybe_integer ) && preg_match( '/^\s*[+-]?[0-9]+\s*$/', $maybe_integer ) ) {
			return true;
		}

		// Decimal and scientific-notation strings (and floats) keep their historical behavior.
		if ( ! is_numeric( $maybe_integer ) ) {
			return false;
		}
		$float_value = (float) $maybe_integer;

		/*
		 * The strict equality here is not the unreliable "are two computed floats equal" comparison
		 * (e.g. 0.1 + 0.2 === 0.3, which is false). It compares a float to its own floor() to ask
		 * "does this float have a fractional part?". A float is whole exactly when it equals its floor,
		 * so the comparison is exact and safe regardless of floating-point representation error.
		 */
		return floor( $float_value ) === $float_value;
	}

	/** @see rest_handle_multi_type_schema() */
	public static function rest_handle_multi_type_schema( $value, $args, $param = '' ) {
		$allowed_types = array( 'array', 'object', 'string', 'number', 'integer', 'boolean', 'null' );
		$invalid_types = array_diff( $args['type'], $allowed_types );

		if ( $invalid_types ) {
			WP_Functions_Functions::_doing_it_wrong(
				'rest_handle_multi_type_schema',
				/* translators: 1: Parameter, 2: List of allowed types. */
				WP_Formatting_Functions::wp_sprintf( __( 'The "type" schema keyword for %1$s can only contain the built-in types: %2$l.' ), $param, $allowed_types ),
				'5.5.0'
			);
		}

		$best_type = WP_REST_Api_Functions::rest_get_best_type_for_value( $value, $args['type'] );

		if ( ! $best_type ) {
			if ( ! $invalid_types ) {
				return '';
			}

			// Backward compatibility for previous behavior which allowed the value if there was an invalid type used.
			$best_type = reset( $invalid_types );
		}

		return $best_type;
	}

	/** @see rest_stabilize_value() */
	public static function rest_stabilize_value( $value ) {
		if ( is_scalar( $value ) || is_null( $value ) ) {
			return $value;
		}

		if ( is_object( $value ) ) {
			WP_Functions_Functions::_doing_it_wrong( 'rest_stabilize_value', __( 'Cannot stabilize objects. Convert the object to an array first.' ), '5.5.0' );

			return $value;
		}

		ksort( $value );

		foreach ( $value as $k => $v ) {
			$value[ $k ] = WP_REST_Api_Functions::rest_stabilize_value( $v );
		}

		return $value;
	}

	/** @see rest_are_values_equal() */
	public static function rest_are_values_equal( $value1, $value2 ) {
		if ( is_array( $value1 ) && is_array( $value2 ) ) {
			if ( count( $value1 ) !== count( $value2 ) ) {
				return false;
			}

			return array_all(
				$value1,
				fn( $value, $index ) => array_key_exists( $index, $value2 ) && WP_REST_Api_Functions::rest_are_values_equal( $value, $value2[ $index ] )
			);
		}

		if ( is_int( $value1 ) && is_float( $value2 )
			|| is_float( $value1 ) && is_int( $value2 )
		) {
			return (float) $value1 === (float) $value2;
		}

		return $value1 === $value2;
	}

	/** @see rest_validate_value_from_schema() */
	public static function rest_validate_value_from_schema( $value, $args, $param = '', ?callable $create_error = null ) {
		$create_error ??= array( WP_Error_Factory::class, 'create' );

		if ( isset( $args['anyOf'] ) ) {
			$matching_schema = WP_REST_Api_Functions::rest_find_any_matching_schema( $value, $args, $param, create_error: $create_error );
			if ( WP_Load_Functions::is_wp_error( $matching_schema ) ) {
				return $matching_schema;
			}

			if ( ! isset( $args['type'] ) && isset( $matching_schema['type'] ) ) {
				$args['type'] = $matching_schema['type'];
			}
		}

		if ( isset( $args['oneOf'] ) ) {
			$matching_schema = WP_REST_Api_Functions::rest_find_one_matching_schema( $value, $args, $param, create_error: $create_error );
			if ( WP_Load_Functions::is_wp_error( $matching_schema ) ) {
				return $matching_schema;
			}

			if ( ! isset( $args['type'] ) && isset( $matching_schema['type'] ) ) {
				$args['type'] = $matching_schema['type'];
			}
		}

		$allowed_types = array( 'array', 'object', 'string', 'number', 'integer', 'boolean', 'null' );

		if ( ! isset( $args['type'] ) ) {
			/* translators: %s: Parameter. */
			WP_Functions_Functions::_doing_it_wrong( 'rest_validate_value_from_schema', sprintf( __( 'The "type" schema keyword for %s is required.' ), $param ), '5.5.0' );
		}

		if ( is_array( $args['type'] ) ) {
			$best_type = WP_REST_Api_Functions::rest_handle_multi_type_schema( $value, $args, $param );

			if ( ! $best_type ) {
				return $create_error(
					'rest_invalid_type',
					/* translators: 1: Parameter, 2: List of types. */
					sprintf( __( '%1$s is not of type %2$s.' ), $param, implode( ',', $args['type'] ) ),
					array( 'param' => $param )
				);
			}

			$args['type'] = $best_type;
		}

		if ( ! in_array( $args['type'], $allowed_types, true ) ) {
			WP_Functions_Functions::_doing_it_wrong(
				'rest_validate_value_from_schema',
				/* translators: 1: Parameter, 2: The list of allowed types. */
				WP_Formatting_Functions::wp_sprintf( __( 'The "type" schema keyword for %1$s can only be one of the built-in types: %2$l.' ), $param, $allowed_types ),
				'5.5.0'
			);
		}

		switch ( $args['type'] ) {
			case 'null':
				$is_valid = WP_REST_Api_Functions::rest_validate_null_value_from_schema( $value, $param, create_error: $create_error );
				break;
			case 'boolean':
				$is_valid = WP_REST_Api_Functions::rest_validate_boolean_value_from_schema( $value, $param, create_error: $create_error );
				break;
			case 'object':
				$is_valid = WP_REST_Api_Functions::rest_validate_object_value_from_schema( $value, $args, $param, create_error: $create_error );
				break;
			case 'array':
				$is_valid = WP_REST_Api_Functions::rest_validate_array_value_from_schema( $value, $args, $param, create_error: $create_error );
				break;
			case 'number':
				$is_valid = WP_REST_Api_Functions::rest_validate_number_value_from_schema( $value, $args, $param, create_error: $create_error );
				break;
			case 'string':
				$is_valid = WP_REST_Api_Functions::rest_validate_string_value_from_schema( $value, $args, $param, create_error: $create_error );
				break;
			case 'integer':
				$is_valid = WP_REST_Api_Functions::rest_validate_integer_value_from_schema( $value, $args, $param, create_error: $create_error );
				break;
			default:
				$is_valid = true;
				break;
		}

		if ( WP_Load_Functions::is_wp_error( $is_valid ) ) {
			return $is_valid;
		}

		if ( ! empty( $args['enum'] ) ) {
			$enum_contains_value = WP_REST_Api_Functions::rest_validate_enum( $value, $args, $param, create_error: $create_error );
			if ( WP_Load_Functions::is_wp_error( $enum_contains_value ) ) {
				return $enum_contains_value;
			}
		}

		/*
		 * The "format" keyword should only be applied to strings. However, for backward compatibility,
		 * we allow the "format" keyword if the type keyword was not specified, or was set to an invalid value.
		 */
		if ( isset( $args['format'] )
			&& ( ! isset( $args['type'] ) || 'string' === $args['type'] || ! in_array( $args['type'], $allowed_types, true ) )
		) {
			switch ( $args['format'] ) {
				case 'hex-color':
					if ( ! WP_REST_Api_Functions::rest_parse_hex_color( $value ) ) {
						return $create_error( 'rest_invalid_hex_color', __( 'Invalid hex color.' ) );
					}
					break;

				case 'date-time':
					if ( false === WP_REST_Api_Functions::rest_parse_date( $value ) ) {
						return $create_error( 'rest_invalid_date', __( 'Invalid date.' ) );
					}
					break;

				case 'email':
					if ( ! WP_Formatting_Functions::is_email( $value ) ) {
						return $create_error( 'rest_invalid_email', __( 'Invalid email address.' ) );
					}
					break;
				case 'ip':
					if ( ! WP_REST_Api_Functions::rest_is_ip_address( $value ) ) {
						/* translators: %s: IP address. */
						return $create_error( 'rest_invalid_ip', sprintf( __( '%s is not a valid IP address.' ), $param ) );
					}
					break;
				case 'uuid':
					if ( ! WP_Functions_Functions::wp_is_uuid( $value ) ) {
						/* translators: %s: The name of a JSON field expecting a valid UUID. */
						return $create_error( 'rest_invalid_uuid', sprintf( __( '%s is not a valid UUID.' ), $param ) );
					}
					break;
			}
		}

		return true;
	}

	/** @see rest_sanitize_value_from_schema() */
	public static function rest_sanitize_value_from_schema( $value, $args, $param = '', ?callable $create_error = null ) {
		$create_error ??= array( WP_Error_Factory::class, 'create' );

		if ( isset( $args['anyOf'] ) ) {
			$matching_schema = WP_REST_Api_Functions::rest_find_any_matching_schema( $value, $args, $param, create_error: $create_error );
			if ( WP_Load_Functions::is_wp_error( $matching_schema ) ) {
				return $matching_schema;
			}

			if ( ! isset( $args['type'] ) ) {
				$args['type'] = $matching_schema['type'];
			}

			$value = WP_REST_Api_Functions::rest_sanitize_value_from_schema( $value, $matching_schema, $param, create_error: $create_error );
		}

		if ( isset( $args['oneOf'] ) ) {
			$matching_schema = WP_REST_Api_Functions::rest_find_one_matching_schema( $value, $args, $param, create_error: $create_error );
			if ( WP_Load_Functions::is_wp_error( $matching_schema ) ) {
				return $matching_schema;
			}

			if ( ! isset( $args['type'] ) ) {
				$args['type'] = $matching_schema['type'];
			}

			$value = WP_REST_Api_Functions::rest_sanitize_value_from_schema( $value, $matching_schema, $param, create_error: $create_error );
		}

		$allowed_types = array( 'array', 'object', 'string', 'number', 'integer', 'boolean', 'null' );

		if ( ! isset( $args['type'] ) ) {
			/* translators: %s: Parameter. */
			WP_Functions_Functions::_doing_it_wrong( 'rest_sanitize_value_from_schema', sprintf( __( 'The "type" schema keyword for %s is required.' ), $param ), '5.5.0' );
		}

		if ( is_array( $args['type'] ) ) {
			$best_type = WP_REST_Api_Functions::rest_handle_multi_type_schema( $value, $args, $param );

			if ( ! $best_type ) {
				return null;
			}

			$args['type'] = $best_type;
		}

		if ( ! in_array( $args['type'], $allowed_types, true ) ) {
			WP_Functions_Functions::_doing_it_wrong(
				'rest_sanitize_value_from_schema',
				/* translators: 1: Parameter, 2: The list of allowed types. */
				WP_Formatting_Functions::wp_sprintf( __( 'The "type" schema keyword for %1$s can only be one of the built-in types: %2$l.' ), $param, $allowed_types ),
				'5.5.0'
			);
		}

		if ( 'array' === $args['type'] ) {
			$value = WP_REST_Api_Functions::rest_sanitize_array( $value );

			if ( ! empty( $args['items'] ) ) {
				foreach ( $value as $index => $v ) {
					$value[ $index ] = WP_REST_Api_Functions::rest_sanitize_value_from_schema( $v, $args['items'], $param . '[' . $index . ']', create_error: $create_error );
				}
			}

			if ( ! empty( $args['uniqueItems'] ) && ! WP_REST_Api_Functions::rest_validate_array_contains_unique_items( $value ) ) {
				/* translators: %s: Parameter. */
				return $create_error( 'rest_duplicate_items', sprintf( __( '%s has duplicate items.' ), $param ) );
			}

			return $value;
		}

		if ( 'object' === $args['type'] ) {
			$value = WP_REST_Api_Functions::rest_sanitize_object( $value );

			foreach ( $value as $property => $v ) {
				if ( isset( $args['properties'][ $property ] ) ) {
					$value[ $property ] = WP_REST_Api_Functions::rest_sanitize_value_from_schema( $v, $args['properties'][ $property ], $param . '[' . $property . ']', create_error: $create_error );
					continue;
				}

				$pattern_property_schema = WP_REST_Api_Functions::rest_find_matching_pattern_property_schema( $property, $args );
				if ( null !== $pattern_property_schema ) {
					$value[ $property ] = WP_REST_Api_Functions::rest_sanitize_value_from_schema( $v, $pattern_property_schema, $param . '[' . $property . ']', create_error: $create_error );
					continue;
				}

				if ( isset( $args['additionalProperties'] ) ) {
					if ( false === $args['additionalProperties'] ) {
						unset( $value[ $property ] );
					} elseif ( is_array( $args['additionalProperties'] ) ) {
						$value[ $property ] = WP_REST_Api_Functions::rest_sanitize_value_from_schema( $v, $args['additionalProperties'], $param . '[' . $property . ']', create_error: $create_error );
					}
				}
			}

			return $value;
		}

		if ( 'null' === $args['type'] ) {
			return null;
		}

		if ( 'integer' === $args['type'] ) {
			return (int) $value;
		}

		if ( 'number' === $args['type'] ) {
			return (float) $value;
		}

		if ( 'boolean' === $args['type'] ) {
			return WP_REST_Api_Functions::rest_sanitize_boolean( $value );
		}

		// This behavior matches rest_validate_value_from_schema().
		if ( isset( $args['format'] )
			&& ( ! isset( $args['type'] ) || 'string' === $args['type'] || ! in_array( $args['type'], $allowed_types, true ) )
		) {
			switch ( $args['format'] ) {
				case 'hex-color':
					return (string) WP_Formatting_Functions::sanitize_hex_color( $value );

				case 'date-time':
					return WP_Formatting_Functions::sanitize_text_field( $value );

				case 'email':
					// sanitize_email() validates, which would be unexpected.
					return WP_Formatting_Functions::sanitize_text_field( $value );

				case 'uri':
					return WP_Formatting_Functions::sanitize_url( $value );

				case 'ip':
					return WP_Formatting_Functions::sanitize_text_field( $value );

				case 'uuid':
					return WP_Formatting_Functions::sanitize_text_field( $value );

				case 'text-field':
					return WP_Formatting_Functions::sanitize_text_field( $value );

				case 'textarea-field':
					return WP_Formatting_Functions::sanitize_textarea_field( $value );
			}
		}

		if ( 'string' === $args['type'] ) {
			return (string) $value;
		}

		return $value;
	}

	/** @see rest_convert_error_to_response() */
	public static function rest_convert_error_to_response( $error, ?callable $create_response = null ) {
		$create_response ??= array( WP_REST_Response_Factory::class, 'create' );

		$status = array_reduce(
			$error->get_all_error_data(),
			/**
			 * @param int   $status     Status.
			 * @param mixed $error_data Error data.
			 */
			static function ( int $status, $error_data ): int {
				if ( is_array( $error_data ) && isset( $error_data['status'] ) && is_numeric( $error_data['status'] ) ) {
					$status = (int) $error_data['status'];
				}
				return $status;
			},
			500
		);

		$errors = array();

		foreach ( (array) $error->errors as $code => $messages ) {
			$all_data  = $error->get_all_error_data( $code );
			$last_data = array_pop( $all_data );

			foreach ( (array) $messages as $message ) {
				$formatted = array(
					'code'    => $code,
					'message' => $message,
					'data'    => $last_data,
				);

				if ( $all_data ) {
					$formatted['additional_data'] = $all_data;
				}

				$errors[] = $formatted;
			}
		}

		$data = $errors[0];
		if ( count( $errors ) > 1 ) {
			// Remove the primary error.
			array_shift( $errors );
			$data['additional_errors'] = $errors;
		}

		return $create_response( $data, $status );
	}

	/** @see rest_output_rsd() */
	public static function rest_output_rsd() {
		$api_root = \get_rest_url();

		if ( empty( $api_root ) ) {
			return;
		}
		?>
	<api name="WP-API" blogID="1" preferred="false" apiLink="<?php echo WP_Formatting_Functions::esc_url( $api_root ); ?>" />
	<?php
	}
}
