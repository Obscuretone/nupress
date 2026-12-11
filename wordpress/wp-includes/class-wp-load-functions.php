<?php
/**
 * Implements functions declared in load.php.
 *
 * @package WordPress
 */

class WP_Load_Functions {
	/** @see wp_get_server_protocol() */
	public static function wp_get_server_protocol( &$request_server ) {
		$protocol = $request_server['SERVER_PROTOCOL'] ?? '';

		if ( ! in_array( $protocol, array( 'HTTP/1.1', 'HTTP/2', 'HTTP/2.0', 'HTTP/3' ), true ) ) {
			$protocol = 'HTTP/1.0';
		}

		return $protocol;
	}

	/** @see wp_fix_server_vars() */
	public static function wp_fix_server_vars( &$PHP_SELF, &$request_server ) {
		$default_server_values = array(
			'SERVER_SOFTWARE' => '',
			'REQUEST_URI'     => '',
		);

		$request_server = array_merge( $default_server_values, $request_server );

		// Fix for IIS when running with PHP ISAPI.
		if ( empty( $request_server['REQUEST_URI'] )
			|| ( 'cgi-fcgi' !== PHP_SAPI && preg_match( '/^Microsoft-IIS\//', $request_server['SERVER_SOFTWARE'] ) )
		) {

			if ( isset( $request_server['HTTP_X_ORIGINAL_URL'] ) ) {
				// IIS Mod-Rewrite.
				$request_server['REQUEST_URI'] = $request_server['HTTP_X_ORIGINAL_URL'];
			} elseif ( isset( $request_server['HTTP_X_REWRITE_URL'] ) ) {
				// IIS Isapi_Rewrite.
				$request_server['REQUEST_URI'] = $request_server['HTTP_X_REWRITE_URL'];
			} else {
				// Use ORIG_PATH_INFO if there is no PATH_INFO.
				if ( ! isset( $request_server['PATH_INFO'] ) && isset( $request_server['ORIG_PATH_INFO'] ) ) {
					$request_server['PATH_INFO'] = $request_server['ORIG_PATH_INFO'];
				}

				// Some IIS + PHP configurations put the script-name in the path-info (no need to append it twice).
				if ( isset( $request_server['PATH_INFO'] ) ) {
					if ( $request_server['PATH_INFO'] === $request_server['SCRIPT_NAME'] ) {
						$request_server['REQUEST_URI'] = $request_server['PATH_INFO'];
					} else {
						$request_server['REQUEST_URI'] = $request_server['SCRIPT_NAME'] . $request_server['PATH_INFO'];
					}
				}

				// Append the query string if it exists and isn't null.
				if ( ! empty( $request_server['QUERY_STRING'] ) ) {
					$request_server['REQUEST_URI'] .= '?' . $request_server['QUERY_STRING'];
				}
			}
		}

		// Fix for PHP as CGI hosts that set SCRIPT_FILENAME to something ending in php.cgi for all requests.
		if ( isset( $request_server['SCRIPT_FILENAME'] ) && str_ends_with( $request_server['SCRIPT_FILENAME'], 'php.cgi' ) ) {
			$request_server['SCRIPT_FILENAME'] = $request_server['PATH_TRANSLATED'];
		}

		// Fix for Dreamhost and other PHP as CGI hosts.
		if ( isset( $request_server['SCRIPT_NAME'] ) && str_contains( $request_server['SCRIPT_NAME'], 'php.cgi' ) ) {
			unset( $request_server['PATH_INFO'] );
		}

		// Fix empty PHP_SELF.
		$PHP_SELF = $request_server['PHP_SELF'];
		if ( empty( $PHP_SELF ) ) {
			$request_server['PHP_SELF'] = preg_replace( '/(\?.*)?$/', '', $request_server['REQUEST_URI'] );
			$PHP_SELF            = $request_server['PHP_SELF'];
		}

		WP_Load_Functions::wp_populate_basic_auth_from_authorization_header( $request_server );
	}

	/** @see wp_populate_basic_auth_from_authorization_header() */
	public static function wp_populate_basic_auth_from_authorization_header( &$request_server ) {
		// If we don't have anything to pull from, return early.
		if ( ! isset( $request_server['HTTP_AUTHORIZATION'] ) && ! isset( $request_server['REDIRECT_HTTP_AUTHORIZATION'] ) ) {
			return;
		}

		// If either PHP_AUTH key is already set, do nothing.
		if ( isset( $request_server['PHP_AUTH_USER'] ) || isset( $request_server['PHP_AUTH_PW'] ) ) {
			return;
		}

		// From our prior conditional, one of these must be set.
		$header = $request_server['HTTP_AUTHORIZATION'] ?? $request_server['REDIRECT_HTTP_AUTHORIZATION'];

		// Test to make sure the pattern matches expected.
		if ( ! preg_match( '%^Basic [a-z\d/+]*={0,2}$%i', $header ) ) {
			return;
		}

		// Removing `Basic ` the token would start six characters in.
		$token    = substr( $header, 6 );
		$userpass = base64_decode( $token );

		// There must be at least one colon in the string.
		if ( ! str_contains( $userpass, ':' ) ) {
			return;
		}

		list( $user, $pass ) = explode( ':', $userpass, 2 );

		// Now shove them in the proper keys where we're expecting later on.
		$request_server['PHP_AUTH_USER'] = $user;
		$request_server['PHP_AUTH_PW']   = $pass;
	}

	/** @see wp_get_environment_type() */
	public static function wp_get_environment_type() {
		static $current_env = '';

		if ( ! defined( 'WP_RUN_CORE_TESTS' ) && $current_env ) {
			return $current_env;
		}

		$wp_environments = array(
			'local',
			'development',
			'staging',
			'production',
		);

		// Add a note about the deprecated WP_ENVIRONMENT_TYPES constant.
		if ( defined( 'WP_ENVIRONMENT_TYPES' ) && function_exists( '_deprecated_argument' ) ) {
			if ( function_exists( '__' ) ) {
				/* translators: %s: WP_ENVIRONMENT_TYPES */
				$message = sprintf( __( 'The %s constant is no longer supported.' ), 'WP_ENVIRONMENT_TYPES' );
			} else {
				$message = sprintf( 'The %s constant is no longer supported.', 'WP_ENVIRONMENT_TYPES' );
			}

			WP_Functions_Functions::_deprecated_argument(
				'define()',
				'5.5.1',
				$message
			);
		}

		// Check if the environment variable has been set, if `getenv` is available on the system.
		if ( function_exists( 'getenv' ) ) {
			$has_env = getenv( 'WP_ENVIRONMENT_TYPE' );
			if ( false !== $has_env ) {
				$current_env = $has_env;
			}
		}

		// Fetch the environment from a constant, this overrides the global system variable.
		if ( defined( 'WP_ENVIRONMENT_TYPE' ) && WP_ENVIRONMENT_TYPE ) {
			$current_env = WP_ENVIRONMENT_TYPE;
		}

		// Make sure the environment is an allowed one, and not accidentally set to an invalid value.
		if ( ! in_array( $current_env, $wp_environments, true ) ) {
			$current_env = 'production';
		}

		return $current_env;
	}

	/** @see wp_get_development_mode() */
	public static function wp_get_development_mode( &$wp_dependency__wp_tests_development_mode ) {
		static $current_mode = null;

		if ( ! defined( 'WP_RUN_CORE_TESTS' ) && null !== $current_mode ) {
			return $current_mode;
		}

		$development_mode = WP_DEVELOPMENT_MODE;

		// Exclusively for core tests, rely on the `$_wp_tests_development_mode` global.
		if ( defined( 'WP_RUN_CORE_TESTS' ) && isset( $wp_dependency__wp_tests_development_mode ) ) {
			$development_mode = $wp_dependency__wp_tests_development_mode;
		}

		$valid_modes = array(
			'core',
			'plugin',
			'theme',
			'all',
			'',
		);

		if ( ! in_array( $development_mode, $valid_modes, true ) ) {
			$development_mode = '';
		}

		$current_mode = $development_mode;

		return $current_mode;
	}

	/** @see wp_is_development_mode() */
	public static function wp_is_development_mode( $mode ) {
		$current_mode = \wp_get_development_mode();
		if ( empty( $current_mode ) ) {
			return false;
		}

		// Return true if the current mode encompasses all modes.
		if ( 'all' === $current_mode ) {
			return true;
		}

		// Return true if the current mode is the given mode.
		return $mode === $current_mode;
	}

	/** @see wp_favicon_request() */
	public static function wp_favicon_request( &$request_server ) {
		if ( '/favicon.ico' === $request_server['REQUEST_URI'] ) {
			header( 'Content-Type: image/vnd.microsoft.icon' );
			exit;
		}
	}

	/** @see timer_float() */
	public static function timer_float( &$request_server ) {
		return microtime( true ) - $request_server['REQUEST_TIME_FLOAT'];
	}

	/** @see timer_start() */
	public static function timer_start( &$timestart ) {
		$timestart = microtime( true );

		return true;
	}

	/** @see timer_stop() */
	public static function timer_stop( &$timestart, &$timeend, $display = 0, $precision = 3 ) {
		$timeend   = microtime( true );
		$timetotal = $timeend - $timestart;

		if ( function_exists( 'number_format_i18n' ) ) {
			$r = \number_format_i18n( $timetotal, $precision );
		} else {
			$r = number_format( $timetotal, $precision );
		}

		if ( $display ) {
			echo $r;
		}

		return $r;
	}

	/** @see wp_debug_mode() */
	public static function wp_debug_mode() {
		/**
		 * Filters whether to allow the debug mode check to occur.
		 *
		 * This filter runs before it can be used by plugins. It is designed for
		 * non-web runtimes. Returning false causes the `WP_DEBUG` and related
		 * constants to not be checked and the default PHP values for errors
		 * will be used unless you take care to update them yourself.
		 *
		 * To use this filter you must define a `$wp_filter` global before
		 * WordPress loads, usually in `wp-config.php`.
		 *
		 * Example:
		 *
		 *     $GLOBALS['wp_filter'] = array(
		 *         'enable_wp_debug_mode_checks' => array(
		 *             10 => array(
		 *                 array(
		 *                     'accepted_args' => 0,
		 *                     'function'      => function() {
		 *                         return false;
		 *                     },
		 *                 ),
		 *             ),
		 *         ),
		 *     );
		 *
		 * @since 4.6.0
		 *
		 * @param bool $enable_debug_mode Whether to enable debug mode checks to occur. Default true.
		 */
		if ( ! apply_filters( 'enable_wp_debug_mode_checks', true ) ) {
			return;
		}

		if ( WP_DEBUG ) {
			error_reporting( E_ALL );

			if ( WP_DEBUG_DISPLAY ) {
				ini_set( 'display_errors', 1 );
			} elseif ( null !== WP_DEBUG_DISPLAY ) {
				ini_set( 'display_errors', 0 );
			}

			if ( in_array( strtolower( (string) WP_DEBUG_LOG ), array( 'true', '1' ), true ) ) {
				$log_path = WP_CONTENT_DIR . '/debug.log';
			} elseif ( is_string( WP_DEBUG_LOG ) ) {
				$log_path = WP_DEBUG_LOG;
			} else {
				$log_path = false;
			}

			if ( $log_path ) {
				ini_set( 'log_errors', 1 );
				ini_set( 'error_log', $log_path );
			}
		} else {
			error_reporting( E_CORE_ERROR | E_CORE_WARNING | E_COMPILE_ERROR | E_ERROR | E_WARNING | E_PARSE | E_USER_ERROR | E_USER_WARNING | E_RECOVERABLE_ERROR );
		}

		/*
		 * The 'REST_REQUEST' check here is optimistic as the constant is most
		 * likely not set at this point even if it is in fact a REST request.
		 */
		if ( defined( 'XMLRPC_REQUEST' ) || defined( 'REST_REQUEST' ) || defined( 'MS_FILES_REQUEST' )
			|| ( defined( 'WP_INSTALLING' ) && WP_INSTALLING )
			|| WP_Load_Functions::wp_doing_ajax() || \wp_is_json_request()
		) {
			ini_set( 'display_errors', 0 );
		}
	}

	/** @see wp_set_lang_dir() */
	public static function wp_set_lang_dir() {
		if ( ! defined( 'WP_LANG_DIR' ) ) {
			if ( file_exists( WP_CONTENT_DIR . '/languages' ) && @is_dir( WP_CONTENT_DIR . '/languages' )
				|| ! @is_dir( ABSPATH . WPINC . '/languages' )
			) {
				/**
				 * Server path of the language directory.
				 *
				 * No leading slash, no trailing slash, full path, not relative to ABSPATH
				 *
				 * @since 2.1.0
				 */
				define( 'WP_LANG_DIR', WP_CONTENT_DIR . '/languages' );

				if ( ! defined( 'LANGDIR' ) ) {
					// Old static relative path maintained for limited backward compatibility - won't work in some cases.
					define( 'LANGDIR', 'wp-content/languages' );
				}
			} else {
				/**
				 * Server path of the language directory.
				 *
				 * No leading slash, no trailing slash, full path, not relative to `ABSPATH`.
				 *
				 * @since 2.1.0
				 */
				define( 'WP_LANG_DIR', ABSPATH . WPINC . '/languages' );

				if ( ! defined( 'LANGDIR' ) ) {
					// Old relative path maintained for backward compatibility.
					define( 'LANGDIR', WPINC . '/languages' );
				}
			}
		}
	}

	/** @see wp_set_wpdb_vars() */
	public static function wp_set_wpdb_vars( &$wpdb, &$table_prefix, &$wp_textdomain_registry, &$wp_locale ) {
		if ( ! empty( $wpdb->error ) ) {
			\dead_db();
		}

		$wpdb->field_types = array(
			'post_author'      => '%d',
			'post_parent'      => '%d',
			'menu_order'       => '%d',
			'term_id'          => '%d',
			'term_group'       => '%d',
			'term_taxonomy_id' => '%d',
			'parent'           => '%d',
			'count'            => '%d',
			'object_id'        => '%d',
			'term_order'       => '%d',
			'ID'               => '%d',
			'comment_ID'       => '%d',
			'comment_post_ID'  => '%d',
			'comment_parent'   => '%d',
			'user_id'          => '%d',
			'link_id'          => '%d',
			'link_owner'       => '%d',
			'link_rating'      => '%d',
			'option_id'        => '%d',
			'blog_id'          => '%d',
			'meta_id'          => '%d',
			'post_id'          => '%d',
			'user_status'      => '%d',
			'umeta_id'         => '%d',
			'comment_karma'    => '%d',
			'comment_count'    => '%d',
			// Multisite:
			'active'           => '%d',
			'cat_id'           => '%d',
			'deleted'          => '%d',
			'lang_id'          => '%d',
			'mature'           => '%d',
			'public'           => '%d',
			'site_id'          => '%d',
			'spam'             => '%d',
		);

		$prefix = $wpdb->set_prefix( $table_prefix );

		if ( WP_Load_Functions::is_wp_error( $prefix ) ) {
			WP_Load_Functions::wp_load_translations_early( $wp_textdomain_registry, $wp_locale );
			\wp_die(
				sprintf(
					/* translators: 1: $table_prefix, 2: wp-config.php */
					__( '<strong>Error:</strong> %1$s in %2$s can only contain numbers, letters, and underscores.' ),
					'<code>$table_prefix</code>',
					'<code>wp-config.php</code>'
				)
			);
		}
	}

	/** @see wp_using_ext_object_cache() */
	public static function wp_using_ext_object_cache( &$_wp_using_ext_object_cache, $using = null ) {
		$current_using = $_wp_using_ext_object_cache;

		if ( null !== $using ) {
			$_wp_using_ext_object_cache = $using;
		}

		return $current_using;
	}

	/** @see wp_get_mu_plugins() */
	public static function wp_get_mu_plugins() {
		$mu_plugins = array();

		if ( ! is_dir( WPMU_PLUGIN_DIR ) ) {
			return $mu_plugins;
		}

		$dh = opendir( WPMU_PLUGIN_DIR );
		if ( ! $dh ) {
			return $mu_plugins;
		}

		while ( ( $plugin = readdir( $dh ) ) !== false ) {
			if ( str_ends_with( $plugin, '.php' ) ) {
				$mu_plugins[] = WPMU_PLUGIN_DIR . '/' . $plugin;
			}
		}

		closedir( $dh );

		sort( $mu_plugins );

		return $mu_plugins;
	}

	/** @see wp_get_active_and_valid_plugins() */
	public static function wp_get_active_and_valid_plugins() {
		$plugins        = array();
		$active_plugins = (array) \get_option( 'active_plugins', array() );

		// Check for hacks file if the option is enabled.
		if ( \get_option( 'hack_file' ) && file_exists( ABSPATH . 'my-hacks.php' ) ) {
			WP_Functions_Functions::_deprecated_file( 'my-hacks.php', '1.5.0' );
			array_unshift( $plugins, ABSPATH . 'my-hacks.php' );
		}

		if ( empty( $active_plugins ) || WP_Load_Functions::wp_installing() ) {
			return $plugins;
		}

		$network_plugins = WP_Load_Functions::is_multisite() ? WP_MS_Load_Functions::wp_get_active_network_plugins() : false;

		foreach ( $active_plugins as $plugin ) {
			if ( ! WP_Functions_Functions::validate_file( $plugin )                     // $plugin must validate as file.
				&& str_ends_with( $plugin, '.php' )             // $plugin must end with '.php'.
				&& file_exists( WP_PLUGIN_DIR . '/' . $plugin ) // $plugin must exist.
				// Not already included as a network plugin.
				&& ( ! $network_plugins || ! in_array( WP_PLUGIN_DIR . '/' . $plugin, $network_plugins, true ) )
			) {
				$plugins[] = WP_PLUGIN_DIR . '/' . $plugin;
			}
		}

		/*
		 * Remove plugins from the list of active plugins when we're on an endpoint
		 * that should be protected against WSODs and the plugin is paused.
		 */
		if ( WP_Load_Functions::wp_is_recovery_mode() ) {
			$plugins = \wp_skip_paused_plugins( $plugins );
		}

		return $plugins;
	}

	/** @see wp_skip_paused_plugins() */
	public static function wp_skip_paused_plugins( &$wp_dependency__paused_plugins, array $plugins ) {
		$paused_plugins = WP_Error_Protection_Functions::wp_paused_plugins()->get_all();

		if ( empty( $paused_plugins ) ) {
			return $plugins;
		}

		foreach ( $plugins as $index => $plugin ) {
			list( $plugin ) = explode( '/', \plugin_basename( $plugin ) );

			if ( array_key_exists( $plugin, $paused_plugins ) ) {
				unset( $plugins[ $index ] );

				// Store list of paused plugins for displaying an admin notice.
				$wp_dependency__paused_plugins[ $plugin ] = $paused_plugins[ $plugin ];
			}
		}

		return $plugins;
	}

	/** @see wp_get_active_and_valid_themes() */
	public static function wp_get_active_and_valid_themes( &$pagenow, &$wp_stylesheet_path, &$wp_template_path, &$wp_dependency__paused_themes ) {
		$themes = array();

		if ( WP_Load_Functions::wp_installing() && 'wp-activate.php' !== $pagenow ) {
			return $themes;
		}

		if ( \is_child_theme() ) {
			$themes[] = $wp_stylesheet_path;
		}

		$themes[] = $wp_template_path;

		/*
		 * Remove themes from the list of active themes when we're on an endpoint
		 * that should be protected against WSODs and the theme is paused.
		 */
		if ( WP_Load_Functions::wp_is_recovery_mode() ) {
			$themes = WP_Load_Functions::wp_skip_paused_themes( $wp_dependency__paused_themes, $themes );

			// If no active and valid themes exist, skip loading themes.
			if ( empty( $themes ) ) {
				\add_filter( 'wp_using_themes', '__return_false' );
			}
		}

		return $themes;
	}

	/** @see wp_skip_paused_themes() */
	public static function wp_skip_paused_themes( &$wp_dependency__paused_themes, array $themes ) {
		$paused_themes = WP_Error_Protection_Functions::wp_paused_themes()->get_all();

		if ( empty( $paused_themes ) ) {
			return $themes;
		}

		foreach ( $themes as $index => $theme ) {
			$theme = basename( $theme );

			if ( array_key_exists( $theme, $paused_themes ) ) {
				unset( $themes[ $index ] );

				// Store list of paused themes for displaying an admin notice.
				$wp_dependency__paused_themes[ $theme ] = $paused_themes[ $theme ];
			}
		}

		return $themes;
	}

	/** @see wp_is_recovery_mode() */
	public static function wp_is_recovery_mode() {
		return WP_Error_Protection_Functions::wp_recovery_mode()->is_active();
	}

	/** @see is_protected_endpoint() */
	public static function is_protected_endpoint( &$wp_dependency_pagenow, &$wp_dependency_current_screen, &$request_parameters ) {
		// Protect login pages.
		if ( isset( $wp_dependency_pagenow ) && 'wp-login.php' === $wp_dependency_pagenow ) {
			return true;
		}

		// Protect the admin backend.
		if ( WP_Load_Functions::is_admin( $wp_dependency_current_screen ) && ! WP_Load_Functions::wp_doing_ajax() ) {
			return true;
		}

		// Protect Ajax actions that could help resolve a fatal error should be available.
		if ( WP_Load_Functions::is_protected_ajax_action( $request_parameters ) ) {
			return true;
		}

		/**
		 * Filters whether the current request is against a protected endpoint.
		 *
		 * This filter is only fired when an endpoint is requested which is not already protected by
		 * WordPress core. As such, it exclusively allows providing further protected endpoints in
		 * addition to the admin backend, login pages and protected Ajax actions.
		 *
		 * @since 5.2.0
		 *
		 * @param bool $is_protected_endpoint Whether the currently requested endpoint is protected.
		 *                                    Default false.
		 */
		return (bool) apply_filters( 'is_protected_endpoint', false );
	}

	/** @see is_protected_ajax_action() */
	public static function is_protected_ajax_action( &$request_parameters ) {
		if ( ! WP_Load_Functions::wp_doing_ajax() ) {
			return false;
		}

		if ( ! isset( $request_parameters['action'] ) ) {
			return false;
		}

		$actions_to_protect = array(
			'edit-theme-plugin-file', // Saving changes in the core code editor.
			'heartbeat',              // Keep the heart beating.
			'install-plugin',         // Installing a new plugin.
			'install-theme',          // Installing a new theme.
			'search-plugins',         // Searching in the list of plugins.
			'search-install-plugins', // Searching for a plugin in the plugin install screen.
			'update-plugin',          // Update an existing plugin.
			'update-theme',           // Update an existing theme.
			'activate-plugin',        // Activating an existing plugin.
		);

		/**
		 * Filters the array of protected Ajax actions.
		 *
		 * This filter is only fired when doing Ajax and the Ajax request has an 'action' property.
		 *
		 * @since 5.2.0
		 *
		 * @param string[] $actions_to_protect Array of strings with Ajax actions to protect.
		 */
		$actions_to_protect = (array) apply_filters( 'wp_protected_ajax_actions', $actions_to_protect );

		if ( ! in_array( $request_parameters['action'], $actions_to_protect, true ) ) {
			return false;
		}

		return true;
	}

	/** @see wp_set_internal_encoding() */
	public static function wp_set_internal_encoding() {
		if ( function_exists( 'mb_internal_encoding' ) ) {
			$charset = \get_option( 'blog_charset' );
			// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			if ( ! $charset || ! @mb_internal_encoding( $charset ) ) {
				mb_internal_encoding( 'UTF-8' );
			}
		}
	}

	/** @see wp_magic_quotes() */
	public static function wp_magic_quotes( &$request_get, &$wp_request_post, &$request_cookies, &$request_server, &$request_parameters ) {
		// Escape with wpdb.
		$request_get    = WP_Functions_Functions::add_magic_quotes( $request_get );
		$wp_request_post   = WP_Functions_Functions::add_magic_quotes( $wp_request_post );
		$request_cookies = WP_Functions_Functions::add_magic_quotes( $request_cookies );
		$request_server = WP_Functions_Functions::add_magic_quotes( $request_server );

		// Force REQUEST to be GET + POST.
		$request_parameters = array_merge( $request_get, $wp_request_post );
	}

	/** @see shutdown_action_hook() */
	public static function shutdown_action_hook() {
		/**
		 * Fires just before PHP shuts down execution.
		 *
		 * @since 1.2.0
		 */
		do_action( 'shutdown' );

		wp_cache_close();
	}

	/** @see wp_clone() */
	public static function wp_clone( $input_object ) {
		// Use parens for clone to accommodate PHP 4. See #17880.
		return clone( $input_object );
	}

	/** @see is_login() */
	public static function is_login( &$request_server ) {
		return false !== stripos( WP_General_Template_Functions::wp_login_url(), $request_server['SCRIPT_NAME'] );
	}

	/** @see is_admin() */
	public static function is_admin( &$wp_dependency_current_screen ) {
		if ( isset( $wp_dependency_current_screen ) ) {
			return $wp_dependency_current_screen->in_admin();
		} elseif ( defined( 'WP_ADMIN' ) ) {
			return WP_ADMIN;
		}

		return false;
	}

	/** @see is_blog_admin() */
	public static function is_blog_admin( &$wp_dependency_current_screen ) {
		if ( isset( $wp_dependency_current_screen ) ) {
			return $wp_dependency_current_screen->in_admin( 'site' );
		} elseif ( defined( 'WP_BLOG_ADMIN' ) ) {
			return WP_BLOG_ADMIN;
		}

		return false;
	}

	/** @see is_network_admin() */
	public static function is_network_admin( &$wp_dependency_current_screen ) {
		if ( isset( $wp_dependency_current_screen ) ) {
			return $wp_dependency_current_screen->in_admin( 'network' );
		} elseif ( defined( 'WP_NETWORK_ADMIN' ) ) {
			return WP_NETWORK_ADMIN;
		}

		return false;
	}

	/** @see is_user_admin() */
	public static function is_user_admin( &$wp_dependency_current_screen ) {
		if ( isset( $wp_dependency_current_screen ) ) {
			return $wp_dependency_current_screen->in_admin( 'user' );
		} elseif ( defined( 'WP_USER_ADMIN' ) ) {
			return WP_USER_ADMIN;
		}

		return false;
	}

	/** @see is_multisite() */
	public static function is_multisite() {
		if ( defined( 'MULTISITE' ) ) {
			return MULTISITE;
		}

		if ( defined( 'SUBDOMAIN_INSTALL' ) || defined( 'VHOST' ) || defined( 'SUNRISE' ) ) {
			return true;
		}

		return false;
	}

	/** @see absint() */
	public static function absint( $maybeint ): int {
		if ( is_float( $maybeint ) ) {
			if ( ! is_finite( $maybeint ) ) {
				// Casting `NAN` or `INF` to int has produced `0` since PHP 7.0.
				return 0;
			}

			if ( $maybeint <= (float) PHP_INT_MIN || $maybeint >= (float) PHP_INT_MAX ) {
				// Casting a float beyond the integer range is unreliable and warns as of PHP 8.5.
				return PHP_INT_MAX;
			}
		}

		/*
		 * Casting from an unknown type is the entire contract of this function, so this conversion is
		 * deliberate: arrays, objects, and resources are converted exactly as PHP has always converted
		 * them here, and narrowing the type first would change long-standing behavior. PHPStan flags
		 * such casts for good reason, but that reasoning does not apply here; if the rule level is
		 * ever raised to 9, the resulting `cast.int` error will need to be ignored or baselined.
		 */
		$maybeint = (int) $maybeint;

		if ( PHP_INT_MIN === $maybeint ) {
			// `abs( PHP_INT_MIN )` overflows to a float, as `PHP_INT_MAX` is one less than `-PHP_INT_MIN`.
			return PHP_INT_MAX;
		}

		return abs( $maybeint );
	}

	/** @see get_current_blog_id() */
	public static function get_current_blog_id( &$blog_id ) {
		return WP_Load_Functions::absint( $blog_id );
	}

	/** @see get_current_network_id() */
	public static function get_current_network_id() {
		if ( ! WP_Load_Functions::is_multisite() ) {
			return 1;
		}

		$current_network = \get_network();

		if ( ! isset( $current_network->id ) ) {
			return WP_Functions_Functions::get_main_network_id();
		}

		return WP_Load_Functions::absint( $current_network->id );
	}

	/** @see wp_installing() */
	public static function wp_installing( $is_installing = null ) {
		static $installing = null;

		// Support for the `WP_INSTALLING` constant, defined before WP is loaded.
		if ( is_null( $installing ) ) {
			$installing = defined( 'WP_INSTALLING' ) && WP_INSTALLING;
		}

		if ( ! is_null( $is_installing ) ) {
			$old_installing = $installing;
			$installing     = $is_installing;

			return (bool) $old_installing;
		}

		return (bool) $installing;
	}

	/** @see is_ssl() */
	public static function is_ssl( &$request_server ) {
		if ( isset( $request_server['HTTPS'] ) ) {
			if ( 'on' === strtolower( $request_server['HTTPS'] ) ) {
				return true;
			}

			if ( '1' === (string) $request_server['HTTPS'] ) {
				return true;
			}
		} elseif ( isset( $request_server['SERVER_PORT'] ) && ( '443' === (string) $request_server['SERVER_PORT'] ) ) {
			return true;
		}

		return false;
	}

	/** @see wp_convert_hr_to_bytes() */
	public static function wp_convert_hr_to_bytes( $value ) {
		$value = strtolower( trim( $value ) );
		$bytes = (int) $value;

		if ( str_contains( $value, 'g' ) ) {
			$bytes *= GB_IN_BYTES;
		} elseif ( str_contains( $value, 'm' ) ) {
			$bytes *= MB_IN_BYTES;
		} elseif ( str_contains( $value, 'k' ) ) {
			$bytes *= KB_IN_BYTES;
		}

		// Deal with large (float) values which run into the maximum integer size.
		return min( $bytes, PHP_INT_MAX );
	}

	/** @see wp_is_ini_value_changeable() */
	public static function wp_is_ini_value_changeable( $setting ) {
		static $ini_all;

		if ( ! isset( $ini_all ) ) {
			$ini_all = false;
			// Sometimes `ini_get_all()` is disabled via the `disable_functions` option for "security purposes".
			if ( function_exists( 'ini_get_all' ) ) {
				$ini_all = ini_get_all();
			}
		}

		if ( isset( $ini_all[ $setting ]['access'] )
			&& ( INI_ALL === $ini_all[ $setting ]['access'] || INI_USER === $ini_all[ $setting ]['access'] )
		) {
			return true;
		}

		// If we were unable to retrieve the details, fail gracefully to assume it's changeable.
		if ( ! is_array( $ini_all ) ) {
			return true;
		}

		return false;
	}

	/** @see wp_doing_ajax() */
	public static function wp_doing_ajax() {
		/**
		 * Filters whether the current request is a WordPress Ajax request.
		 *
		 * @since 4.7.0
		 *
		 * @param bool $wp_doing_ajax Whether the current request is a WordPress Ajax request.
		 */
		return apply_filters( 'wp_doing_ajax', defined( 'DOING_AJAX' ) && DOING_AJAX );
	}

	/** @see wp_using_themes() */
	public static function wp_using_themes() {
		/**
		 * Filters whether the current request should use themes.
		 *
		 * @since 5.1.0
		 *
		 * @param bool $wp_using_themes Whether the current request should use themes.
		 */
		return apply_filters( 'wp_using_themes', defined( 'WP_USE_THEMES' ) && WP_USE_THEMES );
	}

	/** @see wp_doing_cron() */
	public static function wp_doing_cron() {
		/**
		 * Filters whether the current request is a WordPress cron request.
		 *
		 * @since 4.8.0
		 *
		 * @param bool $wp_doing_cron Whether the current request is a WordPress cron request.
		 */
		return apply_filters( 'wp_doing_cron', defined( 'DOING_CRON' ) && DOING_CRON );
	}

	/** @see is_wp_error() */
	public static function is_wp_error( $thing ) {
		$is_wp_error = ( $thing instanceof WP_Error );

		if ( $is_wp_error ) {
			/**
			 * Fires when `is_wp_error()` is called and its parameter is an instance of WP_Error.
			 *
			 * @since 5.6.0
			 *
			 * @param WP_Error $thing The error object passed to `is_wp_error()`.
			 */
			do_action( 'is_wp_error_instance', $thing );
		}

		return $is_wp_error;
	}

	/** @see wp_is_file_mod_allowed() */
	public static function wp_is_file_mod_allowed( $context ) {
		/**
		 * Filters whether file modifications are allowed.
		 *
		 * @since 4.8.0
		 *
		 * @param bool   $file_mod_allowed Whether file modifications are allowed.
		 * @param string $context          The usage context.
		 */
		return apply_filters( 'file_mod_allowed', ! defined( 'DISALLOW_FILE_MODS' ) || ! DISALLOW_FILE_MODS, $context );
	}

	/** @see wp_start_scraping_edited_file_errors() */
	public static function wp_start_scraping_edited_file_errors( &$request_parameters ) {
		if ( ! isset( $request_parameters['wp_scrape_key'] ) || ! isset( $request_parameters['wp_scrape_nonce'] ) ) {
			return;
		}

		$key   = substr( WP_Formatting_Functions::sanitize_key( WP_Formatting_Functions::wp_unslash( $request_parameters['wp_scrape_key'] ) ), 0, 32 );
		$nonce = WP_Formatting_Functions::wp_unslash( $request_parameters['wp_scrape_nonce'] );
		if ( empty( $key ) || empty( $nonce ) ) {
			return;
		}

		$transient = WP_Option_Functions::get_transient( 'scrape_key_' . $key );
		if ( false === $transient ) {
			return;
		}

		if ( $transient !== $nonce ) {
			if ( ! headers_sent() ) {
				header( 'X-Robots-Tag: noindex' );
				WP_Functions_Functions::nocache_headers();
			}
			echo "###### wp_scraping_result_start:$key ######";
			echo WP_Functions_Functions::wp_json_encode(
				array(
					'code'    => 'scrape_nonce_failure',
					'message' => __( 'Scrape key check failed. Please try again.' ),
				)
			);
			echo "###### wp_scraping_result_end:$key ######";
			die();
		}

		if ( ! defined( 'WP_SANDBOX_SCRAPING' ) ) {
			define( 'WP_SANDBOX_SCRAPING', true );
		}

		register_shutdown_function( 'wp_finalize_scraping_edited_file_errors', $key );
	}

	/** @see wp_finalize_scraping_edited_file_errors() */
	public static function wp_finalize_scraping_edited_file_errors( $scrape_key ) {
		$error = error_get_last();

		echo "\n###### wp_scraping_result_start:$scrape_key ######\n";

		if ( ! empty( $error )
			&& in_array( $error['type'], array( E_CORE_ERROR, E_COMPILE_ERROR, E_ERROR, E_PARSE, E_USER_ERROR, E_RECOVERABLE_ERROR ), true )
		) {
			$error = str_replace( ABSPATH, '', $error );
			echo WP_Functions_Functions::wp_json_encode( $error );
		} else {
			echo WP_Functions_Functions::wp_json_encode( true );
		}

		echo "\n###### wp_scraping_result_end:$scrape_key ######\n";
	}

	/** @see wp_is_json_request() */
	public static function wp_is_json_request( &$request_server ) {
		if ( isset( $request_server['HTTP_ACCEPT'] ) && WP_Load_Functions::wp_is_json_media_type( $request_server['HTTP_ACCEPT'] ) ) {
			return true;
		}

		if ( isset( $request_server['CONTENT_TYPE'] ) && WP_Load_Functions::wp_is_json_media_type( $request_server['CONTENT_TYPE'] ) ) {
			return true;
		}

		return false;
	}

	/** @see wp_is_json_media_type() */
	public static function wp_is_json_media_type( $media_type ) {
		static $cache = array();

		if ( ! isset( $cache[ $media_type ] ) ) {
			$cache[ $media_type ] = (bool) preg_match( '/(^|\s|,)application\/([\w!#\$&\-\^\.\+]+\+)?json(\+oembed)?($|\s|;|,)/i', $media_type );
		}

		return $cache[ $media_type ];
	}

	/** @see wp_is_xml_request() */
	public static function wp_is_xml_request( &$request_server ) {
		$accepted = array(
			'text/xml',
			'application/rss+xml',
			'application/atom+xml',
			'application/rdf+xml',
			'text/xml+oembed',
			'application/xml+oembed',
		);

		if ( isset( $request_server['HTTP_ACCEPT'] ) ) {
			foreach ( $accepted as $type ) {
				if ( str_contains( $request_server['HTTP_ACCEPT'], $type ) ) {
					return true;
				}
			}
		}

		if ( isset( $request_server['CONTENT_TYPE'] ) && in_array( $request_server['CONTENT_TYPE'], $accepted, true ) ) {
			return true;
		}

		return false;
	}

	/** @see wp_is_site_protected_by_basic_auth() */
	public static function wp_is_site_protected_by_basic_auth( &$pagenow, &$request_server, &$wp_dependency_current_screen, $context = '' ) {
		if ( ! $context ) {
			if ( 'wp-login.php' === $pagenow ) {
				$context = 'login';
			} elseif ( WP_Load_Functions::is_admin( $wp_dependency_current_screen ) ) {
				$context = 'admin';
			} else {
				$context = 'front';
			}
		}

		$is_protected = ! empty( $request_server['PHP_AUTH_USER'] ) || ! empty( $request_server['PHP_AUTH_PW'] );

		/**
		 * Filters whether a site is protected by HTTP Basic Auth.
		 *
		 * @since 5.6.1
		 *
		 * @param bool   $is_protected Whether the site is protected by Basic Auth.
		 * @param string $context      The context to check for protection. One of 'login', 'admin', or 'front'.
		 */
		return apply_filters( 'wp_is_site_protected_by_basic_auth', $is_protected, $context );
	}

	/** @see wp_check_php_mysql_versions() */
	public static function wp_check_php_mysql_versions( &$required_php_version, &$required_php_extensions, &$wp_version, &$request_server, &$wp_textdomain_registry, &$wp_locale ) {
		$php_version = PHP_VERSION;

		if ( version_compare( $required_php_version, $php_version, '>' ) ) {
			$protocol = WP_Load_Functions::wp_get_server_protocol( $request_server );
			header( sprintf( '%s 500 Internal Server Error', $protocol ), true, 500 );
			header( 'Content-Type: text/html; charset=utf-8' );
			printf(
				'Your server is running PHP version %1$s but WordPress %2$s requires at least %3$s.',
				$php_version,
				$wp_version,
				$required_php_version
			);
			exit( 1 );
		}

		$missing_extensions = array();

		if ( isset( $required_php_extensions ) && is_array( $required_php_extensions ) ) {
			foreach ( $required_php_extensions as $extension ) {
				if ( extension_loaded( $extension ) ) {
					continue;
				}

				$missing_extensions[] = sprintf(
					'WordPress %1$s requires the <code>%2$s</code> PHP extension.',
					$wp_version,
					$extension
				);
			}
		}

		if ( count( $missing_extensions ) > 0 ) {
			$protocol = WP_Load_Functions::wp_get_server_protocol( $request_server );
			header( sprintf( '%s 500 Internal Server Error', $protocol ), true, 500 );
			header( 'Content-Type: text/html; charset=utf-8' );
			echo implode( '<br>', $missing_extensions );
			exit( 1 );
		}

		// This runs before default constants are defined, so we can't assume WP_CONTENT_DIR is set yet.
		$wp_content_dir = defined( 'WP_CONTENT_DIR' ) ? WP_CONTENT_DIR : ABSPATH . 'wp-content';

		if ( ! function_exists( 'mysqli_connect' )
			&& ! file_exists( $wp_content_dir . '/db.php' )
		) {
			require_once ABSPATH . WPINC . '/functions.php';
			WP_Load_Functions::wp_load_translations_early( $wp_textdomain_registry, $wp_locale );

			$message = '<p>' . __( 'Your PHP installation appears to be missing the MySQL extension which is required by WordPress.' ) . "</p>\n";

			$message .= '<p>' . sprintf(
				/* translators: %s: mysqli. */
				__( 'Please check that the %s PHP extension is installed and enabled.' ),
				'<code>mysqli</code>'
			) . "</p>\n";

			$message .= '<p>' . sprintf(
				/* translators: %s: Support forums URL. */
				__( 'If you are unsure what these terms mean you should probably contact your host. If you still need help you can always visit the <a href="%s">WordPress support forums</a>.' ),
				__( 'https://wordpress.org/support/forums/' )
			) . "</p>\n";

			$args = array(
				'exit' => false,
				'code' => 'mysql_not_found',
			);
			\wp_die(
				$message,
				__( 'Requirements Not Met' ),
				$args
			);
			exit( 1 );
		}
	}

	/** @see wp_maintenance() */
	public static function wp_maintenance() {
		// Return if maintenance mode is disabled.
		if ( ! \wp_is_maintenance_mode() ) {
			return;
		}

		require_once ABSPATH . WPINC . '/functions.php';

		if ( file_exists( WP_CONTENT_DIR . '/maintenance.php' ) ) {
			WP_Functions_Functions::status_header( 503 );
			WP_Functions_Functions::nocache_headers();
			header( 'Retry-After: 600' );
			require_once WP_CONTENT_DIR . '/maintenance.php';
			die();
		}

		\wp_load_translations_early();

		header( 'Retry-After: 600' );

		\wp_die(
			__( 'Briefly unavailable for scheduled maintenance. Check back in a minute.' ),
			__( 'Maintenance' ),
			503
		);
	}

	/** @see wp_is_maintenance_mode() */
	public static function wp_is_maintenance_mode( &$upgrading, &$request_parameters ) {
		if ( ! file_exists( ABSPATH . '.maintenance' ) || WP_Load_Functions::wp_installing() ) {
			return false;
		}

		require ABSPATH . '.maintenance';

		// If the $upgrading timestamp is older than 10 minutes, consider maintenance over.
		if ( ( time() - $upgrading ) >= 10 * MINUTE_IN_SECONDS ) {
			return false;
		}

		// Don't enable maintenance mode while scraping for fatal errors.
		if ( is_int( $upgrading ) && isset( $request_parameters['wp_scrape_key'], $request_parameters['wp_scrape_nonce'] ) ) {
			$key   = stripslashes( $request_parameters['wp_scrape_key'] );
			$nonce = stripslashes( $request_parameters['wp_scrape_nonce'] );

			if ( md5( $upgrading ) === $key && (int) $nonce === $upgrading ) {
				return false;
			}
		}

		/**
		 * Filters whether to enable maintenance mode.
		 *
		 * This filter runs before it can be used by plugins. It is designed for
		 * non-web runtimes. If this filter returns true, maintenance mode will be
		 * active and the request will end. If false, the request will be allowed to
		 * continue processing even if maintenance mode should be active.
		 *
		 * @since 4.6.0
		 *
		 * @param bool $enable_checks Whether to enable maintenance mode. Default true.
		 * @param int  $upgrading     The timestamp set in the .maintenance file.
		 */
		if ( ! apply_filters( 'enable_maintenance_mode', true, $upgrading ) ) {
			return false;
		}

		return true;
	}

	/** @see require_wp_db() */
	public static function require_wp_db( &$wpdb ) {
		require_once ABSPATH . WPINC . '/class-wpdb.php';

		if ( file_exists( WP_CONTENT_DIR . '/db.php' ) ) {
			require_once WP_CONTENT_DIR . '/db.php';
		}

		if ( isset( $wpdb ) ) {
			return;
		}

		$dbuser     = defined( 'DB_USER' ) ? DB_USER : '';
		$dbpassword = defined( 'DB_PASSWORD' ) ? DB_PASSWORD : '';
		$dbname     = defined( 'DB_NAME' ) ? DB_NAME : '';
		$dbhost     = defined( 'DB_HOST' ) ? DB_HOST : '';

		$wpdb = new wpdb( $dbuser, $dbpassword, $dbname, $dbhost, _wp_compose_instance_dependencies( array( 'EZSQL_ERROR', 'required_mysql_version' ) ) );
	}

	/** @see wp_start_object_cache() */
	public static function wp_start_object_cache( &$wp_filter, &$_wp_using_ext_object_cache, &$blog_id ) {
		static $first_init = true;

		// Only perform the following checks once.

		/**
		 * Filters whether to enable loading of the object-cache.php drop-in.
		 *
		 * This filter runs before it can be used by plugins. It is designed for non-web
		 * runtimes. If false is returned, object-cache.php will never be loaded.
		 *
		 * @since 5.8.0
		 *
		 * @param bool $enable_object_cache Whether to enable loading object-cache.php (if present).
		 *                                  Default true.
		 */
		if ( $first_init && apply_filters( 'enable_loading_object_cache_dropin', true ) ) {
			if ( ! function_exists( 'wp_cache_init' ) ) {
				/*
				 * This is the normal situation. First-run of this function. No
				 * caching backend has been loaded.
				 *
				 * We try to load a custom caching backend, and then, if it
				 * results in a wp_cache_init() function existing, we note
				 * that an external object cache is being used.
				 */
				if ( file_exists( WP_CONTENT_DIR . '/object-cache.php' ) ) {
					require_once WP_CONTENT_DIR . '/object-cache.php';

					if ( function_exists( 'wp_cache_init' ) ) {
						WP_Load_Functions::wp_using_ext_object_cache( $_wp_using_ext_object_cache, true );
					}

					// Re-initialize any hooks added manually by object-cache.php.
					if ( $wp_filter ) {
						$wp_filter = WP_Hook::build_preinitialized_hooks( $wp_filter );
					}
				}
			} elseif ( ! WP_Load_Functions::wp_using_ext_object_cache( $_wp_using_ext_object_cache ) && file_exists( WP_CONTENT_DIR . '/object-cache.php' ) ) {
				/*
				 * Sometimes advanced-cache.php can load object-cache.php before
				 * this function is run. This breaks the function_exists() check
				 * above and can result in wp_using_ext_object_cache() returning
				 * false when actually an external cache is in use.
				 */
				WP_Load_Functions::wp_using_ext_object_cache( $_wp_using_ext_object_cache, true );
			}
		}

		if ( ! WP_Load_Functions::wp_using_ext_object_cache( $_wp_using_ext_object_cache ) ) {
			require_once ABSPATH . WPINC . '/cache.php';
		}

		require_once ABSPATH . WPINC . '/cache-compat.php';

		/*
		 * If cache supports reset, reset instead of init if already
		 * initialized. Reset signals to the cache that global IDs
		 * have changed and it may need to update keys and cleanup caches.
		 */
		if ( ! $first_init && function_exists( 'wp_cache_switch_to_blog' ) ) {
			wp_cache_switch_to_blog( WP_Load_Functions::get_current_blog_id( $blog_id ) );
		} elseif ( function_exists( 'wp_cache_init' ) ) {
			wp_cache_init();
		}

		if ( function_exists( 'wp_cache_add_global_groups' ) ) {
			wp_cache_add_global_groups(
				array(
					'blog-details',
					'blog-id-cache',
					'blog-lookup',
					'blog_meta',
					'global-posts',
					'image_editor',
					'networks',
					'network-queries',
					'sites',
					'site-details',
					'site-options',
					'site-queries',
					'site-transient',
					'theme_files',
					'translation_files',
					'rss',
					'users',
					'user-queries',
					'user_meta',
					'useremail',
					'userlogins',
					'userslugs',
				)
			);

			wp_cache_add_non_persistent_groups( array( 'counts', 'plugins', 'theme_json' ) );
		}

		$first_init = false;
	}

	/** @see wp_not_installed() */
	public static function wp_not_installed() {
		if ( \is_blog_installed() || WP_Load_Functions::wp_installing() ) {
			return;
		}

		WP_Functions_Functions::nocache_headers();

		if ( WP_Load_Functions::is_multisite() ) {
			\wp_die( __( 'The site you have requested is not installed properly. Please contact the system administrator.' ) );
		}

		require ABSPATH . WPINC . '/kses.php';
		require ABSPATH . WPINC . '/pluggable.php';

		$link = \wp_guess_url() . '/wp-admin/install.php';

		wp_redirect( $link );
		die();
	}

	/** @see wp_load_translations_early() */
	public static function wp_load_translations_early( &$wp_textdomain_registry, &$wp_locale ) {
		static $loaded = false;

		if ( $loaded ) {
			return;
		}

		$loaded = true;

		if ( function_exists( 'did_action' ) && \did_action( 'init' ) ) {
			return;
		}

		// We need $wp_local_package.
		require ABSPATH . WPINC . '/version.php';

		// Translation and localization.
		require_once ABSPATH . WPINC . '/pomo/mo.php';
		class_exists( 'WP_Translation_Controller' );
		class_exists( 'WP_Translations' );
		class_exists( 'WP_Translation_File' );
		class_exists( 'WP_Translation_File_MO' );
		class_exists( 'WP_Translation_File_PHP' );
		require_once ABSPATH . WPINC . '/l10n.php';
		class_exists( 'WP_Textdomain_Registry' );
		class_exists( 'WP_Locale' );
		class_exists( 'WP_Locale_Switcher' );

		// General libraries.
		require_once ABSPATH . WPINC . '/plugin.php';

		$locales   = array();
		$locations = array();

		if ( ! $wp_textdomain_registry instanceof WP_Textdomain_Registry ) {
			$wp_textdomain_registry = new WP_Textdomain_Registry();
		}

		while ( true ) {
			if ( defined( 'WPLANG' ) ) {
				if ( '' === WPLANG ) {
					break;
				}
				$locales[] = WPLANG;
			}

			if ( isset( $wp_local_package ) ) {
				$locales[] = $wp_local_package;
			}

			if ( ! $locales ) {
				break;
			}

			if ( defined( 'WP_LANG_DIR' ) && @is_dir( WP_LANG_DIR ) ) {
				$locations[] = WP_LANG_DIR;
			}

			if ( defined( 'WP_CONTENT_DIR' ) && @is_dir( WP_CONTENT_DIR . '/languages' ) ) {
				$locations[] = WP_CONTENT_DIR . '/languages';
			}

			if ( @is_dir( ABSPATH . 'wp-content/languages' ) ) {
				$locations[] = ABSPATH . 'wp-content/languages';
			}

			if ( @is_dir( ABSPATH . WPINC . '/languages' ) ) {
				$locations[] = ABSPATH . WPINC . '/languages';
			}

			if ( ! $locations ) {
				break;
			}

			$locations = array_unique( $locations );

			foreach ( $locales as $locale ) {
				foreach ( $locations as $location ) {
					if ( file_exists( $location . '/' . $locale . '.mo' ) ) {
						\load_textdomain( 'default', $location . '/' . $locale . '.mo', $locale );

						if ( defined( 'WP_SETUP_CONFIG' ) && file_exists( $location . '/admin-' . $locale . '.mo' ) ) {
							\load_textdomain( 'default', $location . '/admin-' . $locale . '.mo', $locale );
						}

						break 2;
					}
				}
			}

			break;
		}

		$wp_locale = new WP_Locale( _wp_compose_instance_dependencies( array( '@has', '@read', '@set' ) ) );
	}

	/** @see wp_is_jsonp_request() */
	public static function wp_is_jsonp_request( &$request_get ) {
		if ( ! isset( $request_get['_jsonp'] ) ) {
			return false;
		}

		if ( ! function_exists( 'wp_check_jsonp_callback' ) ) {
			require_once ABSPATH . WPINC . '/functions.php';
		}

		$jsonp_callback = $request_get['_jsonp'];
		if ( ! WP_Functions_Functions::wp_check_jsonp_callback( $jsonp_callback ) ) {
			return false;
		}

		/** This filter is documented in wp-includes/rest-api/class-wp-rest-server.php */
		$jsonp_enabled = apply_filters( 'rest_jsonp_enabled', true );

		return $jsonp_enabled;
	}
}
