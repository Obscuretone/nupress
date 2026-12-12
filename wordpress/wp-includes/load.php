<?php
/**
 * These functions are needed to load WordPress.
 *
 * @package WordPress
 */

require_once __DIR__ . '/autoload.php';

/** @internal Loads the administration API for entry points outside wp-admin. */
function _wp_load_admin_api(): void {
	global $wp_file_descriptions;

	require_once ABSPATH . 'wp-admin/includes/admin.php';
}

/** @internal Loads the site's object-cache drop-in. */
function _wp_load_object_cache_dropin( &$wp_filter, &$_wp_using_ext_object_cache, &$blog_id ): void {
	require_once WP_CONTENT_DIR . '/object-cache.php';
}

/** @internal Runs the site's installation drop-in, if present. */
function _wp_load_installation_dropin( &$wpdb ): void {
	$file = WP_CONTENT_DIR . '/install.php';
	if ( file_exists( $file ) ) {
		require $file;
	}
}

/** @internal Renders the admin header for administration API responses that own a page. */
function _wp_render_admin_header(): void {
	if ( ! WP_Admin_Template_Functions::begin_admin_header() ) {
		return;
	}

	if ( ! defined( 'WP_ADMIN' ) ) {
		require_once ABSPATH . 'wp-admin/admin.php';
	}

	global $title, $current_screen, $hook_suffix, $wp_locale, $typenow, $parent_file;

	WP_Admin_Template_Functions::render_admin_header_body( $title, $current_screen, $hook_suffix, $wp_locale, $typenow, $admin_title, $admin_body_class );
	WP_Admin_Template_Functions::render_admin_header_notices( $current_screen, $parent_file );

	if ( 'options-general.php' === $parent_file ) {
		WP_Admin_Template_Functions::render_options_header( $_GET );
	}
}

/**
 * Reads release and platform requirements from a WordPress version file.
 *
 * @internal
 * @param string $path The installed or unpacked version.php path.
 * @return array The release version, package locale, and minimum platform versions.
 */
function _wp_read_release_metadata( string $path ): array {
	require $path;

	return array(
		'version'                 => $wp_version ?? null,
		'locale'                  => $wp_local_package ?? null,
		'required_php_version'    => $required_php_version ?? null,
		'required_php_extensions' => $required_php_extensions ?? null,
		'required_mysql_version'  => $required_mysql_version ?? null,
	);
}

/** @internal Reads the update timestamp stored in the maintenance marker. */
function _wp_read_maintenance_timestamp( &$upgrading ): void {
	require ABSPATH . '.maintenance';
}

/** @internal Loads the main WordPress functions for early request handling. */
function _wp_load_early_functions(): void {
	require_once ABSPATH . WPINC . '/functions.php';
}

/** @internal Loads HTML filtering before redirecting to the installer. */
function _wp_load_install_redirect_filters(): void {
	require ABSPATH . WPINC . '/kses.php';
}

/** @internal Loads the bundled gettext compatibility classes. */
function _wp_load_pomo_compatibility(): void {
	require_once __DIR__ . '/pomo/mo.php';
}

/** @internal Initializes the Plugin API when early bootstrap needs its hooks. */
function _wp_load_plugin_api(): void {
	global $wp_filter, $wp_actions, $wp_filters, $wp_current_filter;

	WP_Plugin_Functions::load_legacy_api( $wp_filter, $wp_actions, $wp_filters, $wp_current_filter );
}

/** @internal Executes a theme template with the legacy template variables and hooks. */
function _wp_render_theme_template( &$posts, &$post, &$wp_did_header, &$wp_query, &$wp_rewrite, &$wpdb, &$wp_version, &$wp, &$id, &$comment, &$user_ID, $_template_file, $load_once = true, $args = array() ) {
	/** @var array{ s?: scalar, ... } $query_vars */
	$query_vars = $wp_query->query_vars;
	if ( is_array( $query_vars ) ) {
		/*
		 * This use of extract() cannot be removed. There are many possible ways that
		 * templates could depend on variables that it creates existing, and no way to
		 * detect and deprecate it.
		 *
		 * Passing the EXTR_SKIP flag is the safest option, ensuring globals and
		 * function variables cannot be overwritten.
		 */
		// phpcs:ignore WordPress.PHP.DontExtract.extract_extract
		extract( $query_vars, EXTR_SKIP );
	}

	if ( isset( $s ) ) {
		$s = WP_Formatting_Functions::esc_attr( (string) $s );
	}

	/**
	 * Fires before a template file is loaded.
	 *
	 * @since 6.1.0
	 *
	 * @param string $_template_file The full path to the template file.
	 * @param bool   $load_once      Whether to require_once or require.
	 * @param array  $args           Additional arguments passed to the template.
	 */
	do_action( 'wp_before_load_template', $_template_file, $load_once, $args );

	if ( $load_once ) {
		require_once $_template_file;
	} else {
		require $_template_file;
	}

	/**
	 * Fires after a template file is loaded.
	 *
	 * @since 6.1.0
	 *
	 * @param string $_template_file The full path to the template file.
	 * @param bool   $load_once      Whether to require_once or require.
	 * @param array  $args           Additional arguments passed to the template.
	 */
	do_action( 'wp_after_load_template', $_template_file, $load_once, $args );
}

/** @internal Renders a WordPress response view with its named variables. */
function _wp_render_page_view( string $_view, array $_variables ): void {
	extract( $_variables, EXTR_SKIP | EXTR_REFS );
	require $_view;
}

/** @internal Captures a block's PHP template with its public rendering arguments. */
function _wp_render_block_template( $template_path, $attributes, $content, $block ) {
	ob_start();
	require $template_path;
	return ob_get_clean();
}

/** @internal Captures a pattern file in its legacy registry scope. */
function _wp_capture_block_pattern( WP_Block_Patterns_Registry $registry, array $variables ) {
	$render = function ( array $_variables ) {
		extract( $_variables, EXTR_SKIP | EXTR_REFS );
		ob_start();
		include $patterns[ $pattern_name ]['filePath'];
		return ob_get_clean();
	};

	return $render->call( $registry, $variables );
}

/** @internal Captures a theme search form with the values available to that template. */
function _wp_render_search_form( $search_form_template, &$args, &$format, &$defaults, &$echo ) {
	ob_start();
	require $search_form_template;
	return ob_get_clean();
}

/** @internal Loads the copied core update implementation. */
function _wp_load_core_update_api(): void {
	require_once ABSPATH . 'wp-admin/includes/update-core.php';
}

/** @internal Loads a plugin entry point in its uninstall or sandbox scope. */
function _wp_load_plugin_entry_file( $_path, array $_variables ): void {
	extract( $_variables, EXTR_SKIP | EXTR_REFS );
	include_once $_path;
}

/** @internal Loads external TinyMCE translations and exposes their strings. */
function _wp_load_editor_translation( $path, &$strings, $mce_locale, $editor_id ): void {
	include_once $path;
}

/** @internal Loads the bundled audio and video metadata library. */
function _wp_load_media_metadata_library(): void {
	if ( ! class_exists( 'getID3', false ) ) {
		require ABSPATH . WPINC . '/ID3/getid3.php';
	}
}

/** @internal Loads the bundled FTP transport library. */
function _wp_load_ftp_library() {
	return require_once ABSPATH . 'wp-admin/includes/class-ftp.php';
}

/** @internal Loads a filesystem transport supplied through the filesystem method filter. */
function _wp_load_filesystem_transport( $abstraction_file ): void {
	require_once $abstraction_file;
}

/** @internal Loads the implementation of the optional Press This plugin. */
function _wp_load_press_this_plugin(): void {
	include WP_PLUGIN_DIR . '/press-this/class-wp-press-this-plugin.php';
}

/** @internal Loads a theme's functions during the theme resume check. */
function _wp_load_theme_functions( $functions_path ): void {
	include $functions_path;
}

/** @internal Loads the file associated with a supported theme feature. */
function _wp_load_required_theme_file( $feature, $file ): void {
	require $file;
}

/** @internal Loads the media functions for the Customizer preview. */
function _wp_load_media_api(): void {
	require_once __DIR__ . '/media.php';
}

/** @internal Loads the optional site database implementation. */
function _wp_load_database_dropin( &$wpdb ): void {
	if ( file_exists( WP_CONTENT_DIR . '/db.php' ) ) {
		require_once WP_CONTENT_DIR . '/db.php';
	}
}

/** @internal Reads the site's fatal error handler, when provided. */
function _wp_load_fatal_error_handler_dropin() {
	if ( defined( 'WP_CONTENT_DIR' ) && is_readable( WP_CONTENT_DIR . '/fatal-error-handler.php' ) ) {
		return include WP_CONTENT_DIR . '/fatal-error-handler.php';
	}

	return null;
}

/** @internal Renders an error drop-in with the variables and object available to it. */
function _wp_render_error_dropin( string $path, array $variables, ?object $object = null, ?string $scope = null ): void {
	$render = function ( string $_path, array $_variables ) {
		extract( $_variables, EXTR_SKIP | EXTR_REFS );
		require_once $_path;
	};

	if ( null !== $object ) {
		$render = $render->bindTo( $object, $scope );
	}

	$render( $path, $variables );
}

/** @internal Supplies the active database connection to core composition code. */
function &_wp_current_database() {
	global $wpdb;

	return $wpdb;
}

/** @internal Returns the current query string parameters. */
function _wp_current_query_parameters(): array {
	return $_GET ?? array();
}

/**
 * Composes the named state providers supplied to a core object.
 *
 * @internal
 * @param string[] $names Providers required by the object.
 * @return array<string, callable>
 */
function _wp_compose_instance_dependencies( array $names ): array {
	$providers = array_fill_keys( $names, '_wp_instance_global_reference' );
	$operations = array(
		'@request'    => '_wp_request_environment',
		'@read'       => '_wp_instance_global_read',
		'@has'        => '_wp_instance_global_has',
		'@key_exists' => '_wp_instance_global_key_exists',
		'@empty'      => '_wp_instance_global_empty',
		'@set'        => '_wp_instance_global_set',
		'@bind'       => '_wp_instance_global_bind',
		'@unset'      => '_wp_instance_global_unset',
	);

	return array_replace( $providers, array_intersect_key( $operations, $providers ) );
}

/** @internal Borrows the active value for a declared dependency. */
function &_wp_instance_global_reference( string $name ) {
	return $GLOBALS[ $name ];
}

/** @internal Reads a declared dependency without creating it. */
function _wp_instance_global_read( string $name ) {
	return $GLOBALS[ $name ];
}

/** @internal Checks whether a declared dependency is set. */
function _wp_instance_global_has( string $name ): bool {
	return isset( $GLOBALS[ $name ] );
}

/** @internal Checks for a declared dependency, including a null value. */
function _wp_instance_global_key_exists( string $name ): bool {
	return array_key_exists( $name, $GLOBALS );
}

/** @internal Tests whether a declared dependency is empty. */
function _wp_instance_global_empty( string $name ): bool {
	return empty( $GLOBALS[ $name ] );
}

/** @internal Writes a declared dependency at the composition boundary. */
function _wp_instance_global_set( string $name, $value ): void {
	$GLOBALS[ $name ] = $value;
}

/** @internal Publishes a reference at the composition boundary. */
function _wp_instance_global_bind( string $name, &$value ): void {
	$GLOBALS[ $name ] =& $value;
}

/** @internal Removes a declared dependency at the composition boundary. */
function _wp_instance_global_unset( string $name ): void {
	unset( $GLOBALS[ $name ] );
}

/** @internal Supplies the active screen to the editor without creating it. */
function _wp_editor_current_screen() {
	return $GLOBALS['current_screen'] ?? null;
}

/** @internal Composes the state used by WordPress admin list tables. */
function _wp_list_table_state(): WP_List_Table_State {
	static $state;

	return $state ??= WP_Bootstrap_Factory::create_list_table_state(
		_wp_request_environment(),
		static function & ( string $name ) {
			return $GLOBALS[ $name ];
		},
		static function ( string $name ): bool {
			return isset( $GLOBALS[ $name ] );
		},
		static function ( string $name ): void {
			unset( $GLOBALS[ $name ] );
		}
	);
}

/** @internal Composes the shared PHP request environment for the current request. */
function _wp_request_environment(): WP_Request_Environment {
	static $environment;

	if ( null === $environment ) {
		$environment = WP_Bootstrap_Factory::create_request_environment(
			array(
				'cookies' => static function & () {
					return $_COOKIE;
				},
				'environment' => static function & () {
					return $_ENV;
				},
				'files' => static function & () {
					return $_FILES;
				},
				'query' => static function & () {
					return $_GET;
				},
				'form' => static function & () {
					return $_POST;
				},
				'parameters' => static function & () {
					return $_REQUEST;
				},
				'server' => static function & () {
					return $_SERVER;
				},
				'session' => static function & () {
					return $_SESSION;
				},
			)
		);
	}

	return $environment;
}

/** @internal Supplies the WordPress state providers used when composing a query. */
function _wp_query_dependencies(): array {
	return array(
		'database'         => '_wp_current_database',
		'query_parameters' => '_wp_current_query_parameters',
		'post'             => '_wp_query_current_post',
		'comment'          => '_wp_query_current_comment',
		'taxonomies'       => '_wp_query_taxonomies',
		'main_query'       => '_wp_query_current_main_query',
		'post_loop'        => '_wp_query_post_loop_state',
	);
}

/** @internal Supplies the active query state by reference. */
function &_wp_query_current_post() {
	global $post;

	return $post;
}

/** @internal Supplies the active query state by reference. */
function &_wp_query_current_comment() {
	global $comment;

	return $comment;
}

/** @internal Supplies the active query state by reference. */
function &_wp_query_taxonomies() {
	global $wp_taxonomies;

	return $wp_taxonomies;
}

/** @internal Supplies the active query state by reference. */
function &_wp_query_current_main_query() {
	global $wp_the_query;

	return $wp_the_query;
}

/** @internal Supplies references to the template state populated for each post. */
function _wp_query_post_loop_state(): array {
	global $id, $authordata, $currentday, $currentmonth, $page, $pages, $multipage, $more, $numpages;

	return array(
		'id'            => &$id,
		'authordata'    => &$authordata,
		'currentday'    => &$currentday,
		'currentmonth'  => &$currentmonth,
		'page'          => &$page,
		'pages'         => &$pages,
		'multipage'     => &$multipage,
		'more'          => &$more,
		'numpages'      => &$numpages,
	);
}

/** @internal Supplies the active role manager by reference. */
function &_wp_current_role_manager() {
	global $wp_roles;

	return $wp_roles;
}

/**
 * Returns the HTTP protocol sent by the server.
 *
 * @since 4.4.0
 *
 * @return string The HTTP protocol. Default: HTTP/1.0.
 */
function wp_get_server_protocol() {
	return WP_Load_Functions::wp_get_server_protocol( $_SERVER );
}

/**
 * Fixes `$_SERVER` variables for various setups.
 *
 * @since 3.0.0
 * @access private
 *
 * @global string $PHP_SELF The filename of the currently executing script,
 *                          relative to the document root.
 */
function wp_fix_server_vars() {
	global $PHP_SELF;

	return WP_Load_Functions::wp_fix_server_vars( $PHP_SELF, $_SERVER );
}

/**
 * Populates the Basic Auth server details from the Authorization header.
 *
 * Some servers running in CGI or FastCGI mode don't pass the Authorization
 * header on to WordPress.  If it's been rewritten to the `HTTP_AUTHORIZATION` header,
 * fill in the proper $_SERVER variables instead.
 *
 * @since 5.6.0
 */
function wp_populate_basic_auth_from_authorization_header() {
	return WP_Load_Functions::wp_populate_basic_auth_from_authorization_header( $_SERVER );
}

/**
 * Checks the server requirements.
 *
 *   - PHP version
 *   - PHP extensions
 *   - MySQL or MariaDB version (unless a database drop-in is present)
 *
 * Dies if requirements are not met.
 *
 * @since 3.0.0
 * @access private
 *
 * @global string   $required_php_version    The minimum required PHP version string.
 * @global string[] $required_php_extensions The names of required PHP extensions.
 * @global string   $wp_version              The WordPress version string.
 */
function wp_check_php_mysql_versions() {
	global $required_php_version, $required_php_extensions, $wp_version;

	return WP_Load_Functions::wp_check_php_mysql_versions( $required_php_version, $required_php_extensions, $wp_version, $_SERVER );
}

/**
 * Retrieves the current environment type.
 *
 * The type can be set via the `WP_ENVIRONMENT_TYPE` global system variable,
 * or a constant of the same name.
 *
 * Possible values are 'local', 'development', 'staging', and 'production'.
 * If not set, the type defaults to 'production'.
 *
 * @since 5.5.0
 * @since 5.5.1 Added the 'local' type.
 * @since 5.5.1 Removed the ability to alter the list of types.
 *
 * @return string The current environment type.
 */
function wp_get_environment_type() {
	return WP_Load_Functions::wp_get_environment_type();
}

/**
 * Retrieves the current development mode.
 *
 * The development mode affects how certain parts of the WordPress application behave,
 * which is relevant when developing for WordPress.
 *
 * Development mode can be set via the `WP_DEVELOPMENT_MODE` constant in `wp-config.php`.
 * Possible values are 'core', 'plugin', 'theme', 'all', or an empty string to disable
 * development mode. 'all' is a special value to signify that all three development modes
 * ('core', 'plugin', and 'theme') are enabled.
 *
 * Development mode is considered separately from `WP_DEBUG` and wp_get_environment_type().
 * It does not affect debugging output, but rather functional nuances in WordPress.
 *
 * This function retrieves the currently set development mode value. To check whether
 * a specific development mode is enabled, use wp_is_development_mode().
 *
 * @since 6.3.0
 *
 * @return string The current development mode.
 */
function wp_get_development_mode() {
	return WP_Load_Functions::wp_get_development_mode( $GLOBALS['_wp_tests_development_mode'] ?? null );
}

/**
 * Checks whether the site is in the given development mode.
 *
 * @since 6.3.0
 *
 * @param string $mode Development mode to check for. Either 'core', 'plugin', 'theme', or 'all'.
 * @return bool True if the given mode is covered by the current development mode, false otherwise.
 */
function wp_is_development_mode( $mode ) {
	return WP_Load_Functions::wp_is_development_mode( $mode );
}

/**
 * Ensures all of WordPress is not loaded when handling a favicon.ico request.
 *
 * Instead, send the headers for a zero-length favicon and bail.
 *
 * @since 3.0.0
 * @deprecated 5.4.0 Deprecated in favor of do_favicon().
 */
function wp_favicon_request() {
	return WP_Load_Functions::wp_favicon_request( $_SERVER );
}

/**
 * Dies with a maintenance message when conditions are met.
 *
 * The default message can be replaced by using a drop-in (maintenance.php in
 * the wp-content directory).
 *
 * @since 3.0.0
 * @since 7.2.0 Added status, no-cache and retry-after headers before loading a custom `maintenance.php` drop-in.
 * @access private
 */
function wp_maintenance() {
	return WP_Load_Functions::wp_maintenance();
}

/**
 * Checks if maintenance mode is enabled.
 *
 * Checks for a file in the WordPress root directory named ".maintenance".
 * This file will contain the variable $upgrading, set to the time the file
 * was created. If the file was created less than 10 minutes ago, WordPress
 * is in maintenance mode.
 *
 * @since 5.5.0
 *
 * @global int $upgrading The Unix timestamp marking when upgrading WordPress began.
 *
 * @return bool True if maintenance mode is enabled, false otherwise.
 */
function wp_is_maintenance_mode() {
	global $upgrading;

	return WP_Load_Functions::wp_is_maintenance_mode( $upgrading, $_REQUEST );
}

/**
 * Gets the time elapsed so far during this PHP script.
 *
 * @since 5.8.0
 *
 * @return float Seconds since the PHP script started.
 */
function timer_float() {
	return WP_Load_Functions::timer_float( $_SERVER );
}

/**
 * Starts the WordPress micro-timer.
 *
 * @since 0.71
 * @access private
 *
 * @see timer_stop()
 *
 * @global float $timestart Unix timestamp set at the beginning of the page load.
 *
 * @return bool Always returns true.
 */
function timer_start() {
	global $timestart;

	return WP_Load_Functions::timer_start( $timestart );
}

/**
 * Retrieves or displays the time from the page start to when function is called.
 *
 * @since 0.71
 *
 * @global float   $timestart Seconds from when timer_start() is called.
 * @global float   $timeend   Seconds from when function is called.
 *
 * @param int|bool $display   Whether to echo or return the results. Accepts 0|false for return,
 *                            1|true for echo. Default 0|false.
 * @param int      $precision The number of digits from the right of the decimal to display.
 *                            Default 3.
 * @return string The "second.microsecond" finished time calculation. The number is formatted
 *                for human consumption, both localized and rounded.
 */
function timer_stop( $display = 0, $precision = 3 ) {
	global $timestart, $timeend;

	return WP_Load_Functions::timer_stop( $timestart, $timeend, $display, $precision );
}

/**
 * Sets PHP error reporting based on WordPress debug settings.
 *
 * Uses three constants: `WP_DEBUG`, `WP_DEBUG_DISPLAY`, and `WP_DEBUG_LOG`.
 * All three can be defined in wp-config.php. By default, `WP_DEBUG` and
 * `WP_DEBUG_LOG` are set to false, and `WP_DEBUG_DISPLAY` is set to true.
 *
 * When `WP_DEBUG` is true, all PHP notices are reported. WordPress will also
 * display internal notices: when a deprecated WordPress function, function
 * argument, or file is used. Deprecated code may be removed from a later
 * version.
 *
 * It is strongly recommended that plugin and theme developers use `WP_DEBUG`
 * in their development environments.
 *
 * `WP_DEBUG_DISPLAY` and `WP_DEBUG_LOG` perform no function unless `WP_DEBUG`
 * is true.
 *
 * When `WP_DEBUG_DISPLAY` is true, WordPress will force errors to be displayed.
 * `WP_DEBUG_DISPLAY` defaults to true. Defining it as null prevents WordPress
 * from changing the global configuration setting. Defining `WP_DEBUG_DISPLAY`
 * as false will force errors to be hidden.
 *
 * When `WP_DEBUG_LOG` is true, errors will be logged to `wp-content/debug.log`.
 * When `WP_DEBUG_LOG` is a valid path, errors will be logged to the specified file.
 *
 * Errors are never displayed for XML-RPC, REST, `ms-files.php`, and Ajax requests.
 *
 * @since 3.0.0
 * @since 5.1.0 `WP_DEBUG_LOG` can be a file path.
 * @access private
 */
function wp_debug_mode() {
	return WP_Load_Functions::wp_debug_mode();
}

/**
 * Sets the location of the language directory.
 *
 * To set directory manually, define the `WP_LANG_DIR` constant
 * in wp-config.php.
 *
 * If the language directory exists within `WP_CONTENT_DIR`, it
 * is used. Otherwise the language directory is assumed to live
 * in `WPINC`.
 *
 * @since 3.0.0
 * @access private
 */
function wp_set_lang_dir() {
	return WP_Load_Functions::wp_set_lang_dir();
}

/**
 * Loads the database class file and instantiates the `$wpdb` global.
 *
 * @since 2.5.0
 *
 * @global wpdb $wpdb WordPress database abstraction object.
 */
function require_wp_db() {
	global $wpdb;

	return WP_Load_Functions::require_wp_db( $wpdb );
}

/**
 * Sets the database table prefix and the format specifiers for database
 * table columns.
 *
 * Columns not listed here default to `%s`.
 *
 * @since 3.0.0
 * @access private
 *
 * @global wpdb   $wpdb         WordPress database abstraction object.
 * @global string $table_prefix The database table prefix.
 */
function wp_set_wpdb_vars() {
	global $wpdb, $table_prefix;

	return WP_Load_Functions::wp_set_wpdb_vars( $wpdb, $table_prefix );
}

/**
 * Toggles `$_wp_using_ext_object_cache` on and off without directly
 * touching global.
 *
 * @since 3.7.0
 *
 * @global bool $_wp_using_ext_object_cache
 *
 * @param bool $using Whether external object cache is being used.
 * @return bool The current 'using' setting.
 */
function wp_using_ext_object_cache( $using = null ) {
	global $_wp_using_ext_object_cache;

	return WP_Load_Functions::wp_using_ext_object_cache( $_wp_using_ext_object_cache, $using );
}

/**
 * Starts the WordPress object cache.
 *
 * If an object-cache.php file exists in the wp-content directory,
 * it uses that drop-in as an external object cache.
 *
 * @since 3.0.0
 * @access private
 *
 * @global array $wp_filter Stores all of the filters.
 */
function wp_start_object_cache() {
	global $wp_filter, $_wp_using_ext_object_cache, $blog_id;

	return WP_Load_Functions::wp_start_object_cache( $wp_filter, $_wp_using_ext_object_cache, $blog_id );
}

/**
 * Redirects to the installer if WordPress is not installed.
 *
 * Dies with an error message when Multisite is enabled.
 *
 * @since 3.0.0
 * @access private
 */
function wp_not_installed() {
	return WP_Load_Functions::wp_not_installed();
}

/**
 * Retrieves an array of must-use plugin files.
 *
 * The default directory is wp-content/mu-plugins. To change the default
 * directory manually, define `WPMU_PLUGIN_DIR` and `WPMU_PLUGIN_URL`
 * in wp-config.php.
 *
 * @since 3.0.0
 * @access private
 *
 * @return string[] Array of absolute paths of files to include.
 */
function wp_get_mu_plugins() {
	return WP_Load_Functions::wp_get_mu_plugins();
}

/**
 * Retrieves an array of active and valid plugin files.
 *
 * While upgrading or installing WordPress, no plugins are returned.
 *
 * The default directory is `wp-content/plugins`. To change the default
 * directory manually, define `WP_PLUGIN_DIR` and `WP_PLUGIN_URL`
 * in `wp-config.php`.
 *
 * @since 3.0.0
 * @access private
 *
 * @return string[] Array of paths to plugin files relative to the plugins directory.
 */
function wp_get_active_and_valid_plugins() {
	return WP_Load_Functions::wp_get_active_and_valid_plugins();
}

/**
 * Filters a given list of plugins, removing any paused plugins from it.
 *
 * @since 5.2.0
 *
 * @global WP_Paused_Extensions_Storage $_paused_plugins
 *
 * @param string[] $plugins Array of absolute plugin main file paths.
 * @return string[] Filtered array of plugins, without any paused plugins.
 */
function wp_skip_paused_plugins( array $plugins ) {
	return WP_Load_Functions::wp_skip_paused_plugins( '_wp_instance_global_reference', $plugins );
}

/**
 * Retrieves an array of active and valid themes.
 *
 * While upgrading or installing WordPress, no themes are returned.
 *
 * @since 5.1.0
 * @access private
 *
 * @global string $pagenow            The filename of the current screen.
 * @global string $wp_stylesheet_path Path to current theme's stylesheet directory.
 * @global string $wp_template_path   Path to current theme's template directory.
 *
 * @return string[] Array of absolute paths to theme directories.
 */
function wp_get_active_and_valid_themes() {
	global $pagenow, $wp_stylesheet_path, $wp_template_path;

	return WP_Load_Functions::wp_get_active_and_valid_themes( $pagenow, $wp_stylesheet_path, $wp_template_path );
}

/**
 * Filters a given list of themes, removing any paused themes from it.
 *
 * @since 5.2.0
 *
 * @global WP_Paused_Extensions_Storage $_paused_themes
 *
 * @param string[] $themes Array of absolute theme directory paths.
 * @return string[] Filtered array of absolute paths to themes, without any paused themes.
 */
function wp_skip_paused_themes( array $themes ) {
	return WP_Load_Functions::wp_skip_paused_themes( '_wp_instance_global_reference', $themes );
}

/**
 * Determines whether WordPress is in Recovery Mode.
 *
 * In this mode, plugins or themes that cause WSODs will be paused.
 *
 * @since 5.2.0
 *
 * @return bool
 */
function wp_is_recovery_mode() {
	return WP_Load_Functions::wp_is_recovery_mode();
}

/**
 * Determines whether we are currently on an endpoint that should be protected against WSODs.
 *
 * @since 5.2.0
 *
 * @global string $pagenow The filename of the current screen.
 *
 * @return bool True if the current endpoint should be protected.
 */
function is_protected_endpoint() {
	return WP_Load_Functions::is_protected_endpoint( $GLOBALS['pagenow'] ?? null, $GLOBALS['current_screen'] ?? null, $_REQUEST );
}

/**
 * Determines whether we are currently handling an Ajax action that should be protected against WSODs.
 *
 * @since 5.2.0
 *
 * @return bool True if the current Ajax action should be protected.
 */
function is_protected_ajax_action() {
	return WP_Load_Functions::is_protected_ajax_action( $_REQUEST );
}

/**
 * Sets internal encoding.
 *
 * In most cases the default internal encoding is latin1, which is
 * of no use, since we want to use the `mb_` functions for `utf-8` strings.
 *
 * @since 3.0.0
 * @access private
 */
function wp_set_internal_encoding() {
	return WP_Load_Functions::wp_set_internal_encoding();
}

/**
 * Adds magic quotes to `$_GET`, `$_POST`, `$_COOKIE`, and `$_SERVER`.
 *
 * Also forces `$_REQUEST` to be `$_GET + $_POST`. If `$_SERVER`,
 * `$_COOKIE`, or `$_ENV` are needed, use those superglobals directly.
 *
 * @since 3.0.0
 * @access private
 */
function wp_magic_quotes() {
	return WP_Load_Functions::wp_magic_quotes( $_GET, $_POST, $_COOKIE, $_SERVER, $_REQUEST );
}

/**
 * Runs just before PHP shuts down execution.
 *
 * @since 1.2.0
 * @access private
 */
function shutdown_action_hook() {
	return WP_Load_Functions::shutdown_action_hook();
}

/**
 * Clones an object.
 *
 * @since 2.7.0
 * @deprecated 3.2.0
 *
 * @param object $input_object The object to clone.
 * @return object The cloned object.
 */
function wp_clone( $input_object ) {
	return WP_Load_Functions::wp_clone( $input_object );
}

/**
 * Determines whether the current request is for the login screen.
 *
 * @since 6.1.0
 *
 * @see wp_login_url()
 *
 * @return bool True if inside WordPress login screen, false otherwise.
 */
function is_login() {
	return WP_Load_Functions::is_login( $_SERVER );
}

/**
 * Determines whether the current request is for an administrative interface page.
 *
 * Does not check if the user is an administrator; use current_user_can()
 * for checking roles and capabilities.
 *
 * For more information on this and similar theme functions, check out
 * the {@link https://developer.wordpress.org/themes/basics/conditional-tags/
 * Conditional Tags} article in the Theme Developer Handbook.
 *
 * @since 1.5.1
 *
 * @global WP_Screen $current_screen WordPress current screen object.
 *
 * @return bool True if inside WordPress administration interface, false otherwise.
 */
function is_admin() {
	return WP_Load_Functions::is_admin( $GLOBALS['current_screen'] ?? null );
}

/**
 * Determines whether the current request is for a site's administrative interface.
 *
 * e.g. `/wp-admin/`
 *
 * Does not check if the user is an administrator; use current_user_can()
 * for checking roles and capabilities.
 *
 * @since 3.1.0
 *
 * @global WP_Screen $current_screen WordPress current screen object.
 *
 * @return bool True if inside WordPress site administration pages.
 */
function is_blog_admin() {
	return WP_Load_Functions::is_blog_admin( $GLOBALS['current_screen'] ?? null );
}

/**
 * Determines whether the current request is for the network administrative interface.
 *
 * e.g. `/wp-admin/network/`
 *
 * Does not check if the user is an administrator; use current_user_can()
 * for checking roles and capabilities.
 *
 * Does not check if the site is a Multisite network; use is_multisite()
 * for checking if Multisite is enabled.
 *
 * @since 3.1.0
 *
 * @global WP_Screen $current_screen WordPress current screen object.
 *
 * @return bool True if inside WordPress network administration pages.
 */
function is_network_admin() {
	return WP_Load_Functions::is_network_admin( $GLOBALS['current_screen'] ?? null );
}

/**
 * Determines whether the current request is for a user admin screen.
 *
 * e.g. `/wp-admin/user/`
 *
 * Does not check if the user is an administrator; use current_user_can()
 * for checking roles and capabilities.
 *
 * @since 3.1.0
 *
 * @global WP_Screen $current_screen WordPress current screen object.
 *
 * @return bool True if inside WordPress user administration pages.
 */
function is_user_admin() {
	return WP_Load_Functions::is_user_admin( $GLOBALS['current_screen'] ?? null );
}

/**
 * Determines whether Multisite is enabled.
 *
 * @since 3.0.0
 *
 * @return bool True if Multisite is enabled, false otherwise.
 */
function is_multisite() {
	return WP_Load_Functions::is_multisite();
}

/**
 * Converts a value to non-negative integer.
 *
 * @since 2.5.0
 * @since 7.2.0 The `int` return type was added. Finite values beyond the integer
 *              range are now capped at `PHP_INT_MAX` rather than overflowing.
 *              Non-finite values continue to return `0`, as `NAN` and `INF` have
 *              always cast to `0`; note that this includes numeric strings beyond
 *              the float range, such as `'1e309'`, which become `INF` when cast.
 *
 * @param mixed $maybeint Data you wish to have converted to a non-negative integer.
 * @return int A non-negative integer.
 *
 * @phpstan-template T
 * @phpstan-param T $maybeint
 * @phpstan-return (T is non-negative-int ? T : non-negative-int)
 */
function absint( $maybeint ): int {
	return WP_Load_Functions::absint( $maybeint );
}

/**
 * Retrieves the current site ID.
 *
 * @since 3.1.0
 *
 * @global int $blog_id
 *
 * @return int Site ID.
 */
function get_current_blog_id() {
	global $blog_id;

	return WP_Load_Functions::get_current_blog_id( $blog_id );
}

/**
 * Retrieves the current network ID.
 *
 * @since 4.6.0
 *
 * @return int The ID of the current network.
 */
function get_current_network_id() {
	return WP_Load_Functions::get_current_network_id();
}

/**
 * Attempts an early load of translations.
 *
 * Used for errors encountered during the initial loading process, before
 * the locale has been properly detected and loaded.
 *
 * Designed for unusual load sequences (like setup-config.php) or for when
 * the script will then terminate with an error, otherwise there is a risk
 * that a file can be double-included.
 *
 * @since 3.4.0
 * @access private
 *
 * @global WP_Textdomain_Registry $wp_textdomain_registry WordPress Textdomain Registry.
 * @global WP_Locale              $wp_locale              WordPress date and time locale object.
 */
function wp_load_translations_early() {
	global $wp_textdomain_registry, $wp_locale;

	return WP_Load_Functions::wp_load_translations_early( $wp_textdomain_registry, $wp_locale );
}

/**
 * Checks or sets whether WordPress is in "installation" mode.
 *
 * If the `WP_INSTALLING` constant is defined during the bootstrap, `wp_installing()` will default to `true`.
 *
 * @since 4.4.0
 *
 * @param bool $is_installing Optional. True to set WP into Installing mode, false to turn Installing mode off.
 *                            Omit this parameter if you only want to fetch the current status.
 * @return bool True if WP is installing, otherwise false. When a `$is_installing` is passed, the function will
 *              report whether WP was in installing mode prior to the change to `$is_installing`.
 */
function wp_installing( $is_installing = null ) {
	return WP_Load_Functions::wp_installing( $is_installing );
}

/**
 * Determines if SSL is used.
 *
 * @since 2.6.0
 * @since 4.6.0 Moved from functions.php to load.php.
 *
 * @return bool True if SSL, otherwise false.
 */
function is_ssl() {
	return WP_Load_Functions::is_ssl( $_SERVER );
}

/**
 * Converts a shorthand byte value to an integer byte value.
 *
 * @since 2.3.0
 * @since 4.6.0 Moved from media.php to load.php.
 *
 * @link https://www.php.net/manual/en/function.ini-get.php
 * @link https://www.php.net/manual/en/faq.using.php#faq.using.shorthandbytes
 *
 * @param string $value A (PHP ini) byte value, either shorthand or ordinary.
 * @return int An integer byte value.
 */
function wp_convert_hr_to_bytes( $value ) {
	return WP_Load_Functions::wp_convert_hr_to_bytes( $value );
}

/**
 * Determines whether a PHP ini value is changeable at runtime.
 *
 * @since 4.6.0
 *
 * @link https://www.php.net/manual/en/function.ini-get-all.php
 *
 * @param string $setting The name of the ini setting to check.
 * @return bool True if the value is changeable at runtime. False otherwise.
 */
function wp_is_ini_value_changeable( $setting ) {
	return WP_Load_Functions::wp_is_ini_value_changeable( $setting );
}

/**
 * Determines whether the current request is a WordPress Ajax request.
 *
 * @since 4.7.0
 *
 * @return bool True if it's a WordPress Ajax request, false otherwise.
 */
function wp_doing_ajax() {
	return WP_Load_Functions::wp_doing_ajax();
}

/**
 * Determines whether the current request should use themes.
 *
 * @since 5.1.0
 *
 * @return bool True if themes should be used, false otherwise.
 */
function wp_using_themes() {
	return WP_Load_Functions::wp_using_themes();
}

/**
 * Determines whether the current request is a WordPress cron request.
 *
 * @since 4.8.0
 *
 * @return bool True if it's a WordPress cron request, false otherwise.
 */
function wp_doing_cron() {
	return WP_Load_Functions::wp_doing_cron();
}

/**
 * Checks whether the given variable is a WordPress Error.
 *
 * Returns whether `$thing` is an instance of the `WP_Error` class.
 *
 * @since 2.1.0
 *
 * @param mixed $thing The variable to check.
 * @return bool Whether the variable is an instance of WP_Error.
 *
 * @phpstan-assert-if-true WP_Error $thing
 *
 * @phpstan-return ( $thing is WP_Error ? true : false )
 */
function is_wp_error( $thing ) {
	return WP_Load_Functions::is_wp_error( $thing );
}

/**
 * Determines whether file modifications are allowed.
 *
 * @since 4.8.0
 *
 * @param string $context The usage context.
 * @return bool True if file modification is allowed, false otherwise.
 */
function wp_is_file_mod_allowed( $context ) {
	return WP_Load_Functions::wp_is_file_mod_allowed( $context );
}

/**
 * Starts scraping edited file errors.
 *
 * @since 4.9.0
 */
function wp_start_scraping_edited_file_errors() {
	return WP_Load_Functions::wp_start_scraping_edited_file_errors( $_REQUEST );
}

/**
 * Finalizes scraping for edited file errors.
 *
 * @since 4.9.0
 *
 * @param string $scrape_key Scrape key.
 */
function wp_finalize_scraping_edited_file_errors( $scrape_key ) {
	return WP_Load_Functions::wp_finalize_scraping_edited_file_errors( $scrape_key );
}

/**
 * Checks whether current request is a JSON request, or is expecting a JSON response.
 *
 * @since 5.0.0
 *
 * @return bool True if `Accepts` or `Content-Type` headers contain `application/json`.
 *              False otherwise.
 */
function wp_is_json_request() {
	return WP_Load_Functions::wp_is_json_request( $_SERVER );
}

/**
 * Checks whether current request is a JSONP request, or is expecting a JSONP response.
 *
 * @since 5.2.0
 *
 * @return bool True if JSONP request, false otherwise.
 */
function wp_is_jsonp_request() {
	return WP_Load_Functions::wp_is_jsonp_request( $_GET );
}

/**
 * Checks whether a string is a valid JSON Media Type.
 *
 * @since 5.6.0
 *
 * @param string $media_type A Media Type string to check.
 * @return bool True if string is a valid JSON Media Type.
 */
function wp_is_json_media_type( $media_type ) {
	return WP_Load_Functions::wp_is_json_media_type( $media_type );
}

/**
 * Checks whether current request is an XML request, or is expecting an XML response.
 *
 * @since 5.2.0
 *
 * @return bool True if `Accepts` or `Content-Type` headers contain `text/xml`
 *              or one of the related MIME types. False otherwise.
 */
function wp_is_xml_request() {
	return WP_Load_Functions::wp_is_xml_request( $_SERVER );
}

/**
 * Checks if this site is protected by HTTP Basic Auth.
 *
 * At the moment, this merely checks for the present of Basic Auth credentials. Therefore, calling
 * this function with a context different from the current context may give inaccurate results.
 * In a future release, this evaluation may be made more robust.
 *
 * Currently, this is only used by Application Passwords to prevent a conflict since it also utilizes
 * Basic Auth.
 *
 * @since 5.6.1
 *
 * @global string $pagenow The filename of the current screen.
 *
 * @param string $context The context to check for protection. Accepts 'login', 'admin', and 'front'.
 *                        Defaults to the current context.
 * @return bool Whether the site is protected by Basic Auth.
 */
function wp_is_site_protected_by_basic_auth( $context = '' ) {
	global $pagenow;

	return WP_Load_Functions::wp_is_site_protected_by_basic_auth( $pagenow, $_SERVER, $GLOBALS['current_screen'] ?? null, $context );
}
