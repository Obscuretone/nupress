<?php
/**
 * Used to set up and fix common variables and include
 * the WordPress procedural and class library.
 *
 * Allows for some configuration in wp-config.php (see default-constants.php)
 *
 * @package WordPress
 */

/**
 * Stores the location of the WordPress directory of functions, classes, and core content.
 *
 * @since 1.0.0
 */
define( 'WPINC', 'wp-includes' );

/**
 * Version information for the current WordPress release.
 *
 * These can't be directly globalized in version.php. When updating,
 * include version.php from another installation and don't override
 * these values if already set.
 *
 * @global string   $wp_version              The WordPress version string.
 * @global int      $wp_db_version           WordPress database version.
 * @global string   $tinymce_version         TinyMCE version.
 * @global string   $required_php_version    The minimum required PHP version string.
 * @global string[] $required_php_extensions The names of required PHP extensions.
 * @global string   $required_mysql_version  The minimum required MySQL version string.
 * @global string   $wp_local_package        Locale code of the package.
 */
global $wp_version, $wp_db_version, $tinymce_version, $required_php_version, $required_php_extensions, $required_mysql_version, $wp_local_package;
require ABSPATH . WPINC . '/version.php';
require ABSPATH . WPINC . '/compat-utf8.php';
require ABSPATH . WPINC . '/compat.php';
require ABSPATH . WPINC . '/load.php';

// Check the server requirements.
\wp_check_php_mysql_versions();


// Include files required for initialization.
class_exists( 'WP_Paused_Extensions_Storage' );
class_exists( 'WP_Exception' );
class_exists( 'WP_Fatal_Error_Handler' );
class_exists( 'WP_Recovery_Mode_Cookie_Service' );
class_exists( 'WP_Recovery_Mode_Key_Service' );
class_exists( 'WP_Recovery_Mode_Link_Service' );
class_exists( 'WP_Recovery_Mode_Email_Service' );
class_exists( 'WP_Recovery_Mode' );
WP_Error_Protection_Functions::register_legacy_functions();
WP_Default_Constants_Functions::register_legacy_functions();
require_once ABSPATH . WPINC . '/plugin.php';

/**
 * If not already configured, `$blog_id` will default to 1 in a single site
 * configuration. In multisite, it will be overridden by default in ms-settings.php.
 *
 * @since 2.0.0
 *
 * @global int $blog_id
 */
global $blog_id;

// Set initial default constants including WP_MEMORY_LIMIT, WP_MAX_MEMORY_LIMIT, WP_DEBUG, SCRIPT_DEBUG, WP_CONTENT_DIR and WP_CACHE.
\wp_initial_constants();

// Register the shutdown handler for fatal errors as soon as possible.
WP_Error_Protection_Functions::wp_register_fatal_error_handler();

// WordPress calculates offsets from UTC.
// phpcs:ignore WordPress.DateTime.RestrictedFunctions.timezone_change_date_default_timezone_set
date_default_timezone_set( 'UTC' );

// Standardize $_SERVER variables across setups.
\wp_fix_server_vars();

// Check if the site is in maintenance mode.
WP_Load_Functions::wp_maintenance();

// Start loading timer.
\timer_start();

// Check if WP_DEBUG mode is enabled.
WP_Load_Functions::wp_debug_mode();

/**
 * Filters whether to enable loading of the advanced-cache.php drop-in.
 *
 * This filter runs before it can be used by plugins. It is designed for non-web
 * run-times. If false is returned, advanced-cache.php will never be loaded.
 *
 * @since 4.6.0
 *
 * @param bool $enable_advanced_cache Whether to enable loading advanced-cache.php (if present).
 *                                    Default true.
 */
if ( WP_CACHE && apply_filters( 'enable_loading_advanced_cache_dropin', true ) && file_exists( WP_CONTENT_DIR . '/advanced-cache.php' ) ) {
	// For an advanced caching plugin to use. Uses a static drop-in because you would only want one.
	include WP_CONTENT_DIR . '/advanced-cache.php';

	// Re-initialize any hooks added manually by advanced-cache.php.
	if ( $wp_filter ) {
		$wp_filter = WP_Hook::build_preinitialized_hooks( $wp_filter );
	}
}

// Define WP_LANG_DIR if not set.
WP_Load_Functions::wp_set_lang_dir();

// Load early WordPress files.
class_exists( 'WP_List_Util' );
class_exists( 'WP_Token_Map' );
require ABSPATH . WPINC . '/utf8.php';
WP_Formatting_Functions::register_legacy_functions();
require ABSPATH . WPINC . '/meta.php';
require ABSPATH . WPINC . '/functions.php';
class_exists( 'WP_Meta_Query' );
class_exists( 'WP_MatchesMapRegex' );
class_exists( 'WP' );
class_exists( 'WP_Error' );
require ABSPATH . WPINC . '/pomo/mo.php';
class_exists( 'WP_Translation_Controller' );
class_exists( 'WP_Translations' );
class_exists( 'WP_Translation_File' );
class_exists( 'WP_Translation_File_MO' );
class_exists( 'WP_Translation_File_PHP' );

/**
 * @since 0.71
 *
 * @global wpdb $wpdb WordPress database abstraction object.
 */
global $wpdb;
// Include the wpdb class and, if present, a db.php database drop-in.
\require_wp_db();

/**
 * @since 3.3.0
 *
 * @global string $table_prefix The database table prefix.
 */
if ( ! isset( $GLOBALS['table_prefix'] ) ) {
	$GLOBALS['table_prefix'] = $table_prefix;
}

// Set the database table prefix and the format specifiers for database table columns.
\wp_set_wpdb_vars();

// Start the WordPress object cache, or an external object cache if the drop-in is present.
\wp_start_object_cache();

// Attach the default filters.
require ABSPATH . WPINC . '/default-filters.php';

// Initialize multisite if enabled.
if ( WP_Load_Functions::is_multisite() ) {
	class_exists( 'WP_Site_Query' );
	class_exists( 'WP_Network_Query' );
	require ABSPATH . WPINC . '/ms-blogs.php';
	require ABSPATH . WPINC . '/ms-settings.php';
} elseif ( ! defined( 'MULTISITE' ) ) {
	define( 'MULTISITE', false );
}

register_shutdown_function( 'shutdown_action_hook' );

// Stop most of WordPress from being loaded if SHORTINIT is enabled.
if ( SHORTINIT ) {
	return false;
}

// Load the L10n library.
require_once ABSPATH . WPINC . '/l10n.php';
class_exists( 'WP_Textdomain_Registry' );
class_exists( 'WP_Locale' );
class_exists( 'WP_Locale_Switcher' );

// Run the installer if WordPress is not installed.
WP_Load_Functions::wp_not_installed();

// Load most of WordPress.
class_exists( 'Walker' );
class_exists( 'WP_Ajax_Response' );
require ABSPATH . WPINC . '/capabilities.php';
class_exists( 'WP_Roles' );
class_exists( 'WP_Role' );
class_exists( 'WP_User' );
class_exists( 'WP_Query' );
WP_Query_Functions::register_legacy_functions();
class_exists( 'WP_Date_Query' );
WP_Theme_Functions::register_legacy_functions();
class_exists( 'WP_Theme' );
class_exists( 'WP_Theme_JSON_Schema' );
class_exists( 'WP_Theme_JSON_Data' );
class_exists( 'WP_Theme_JSON' );
class_exists( 'WP_Theme_JSON_Resolver' );
class_exists( 'WP_Duotone' );
WP_Global_Styles_And_Settings_Functions::register_legacy_functions();
class_exists( 'WP_Block_Template' );
class_exists( 'WP_Block_Templates_Registry' );
require ABSPATH . WPINC . '/block-template-utils.php';
WP_Block_Template_Functions::register_legacy_functions();
WP_Theme_Templates_Functions::register_legacy_functions();
WP_Theme_Previews_Functions::register_legacy_functions();
WP_Template_Functions::register_legacy_functions();
class_exists( 'WP_View_Config_Data' );
WP_View_Config_Functions::register_legacy_functions();
WP_Entity_Utils_Functions::register_legacy_functions();
class_exists( 'WP_Entity_Actions_Registry' );
WP_Entity_Actions_Functions::register_legacy_functions();
class_exists( 'WP_Entity_Fields_Registry' );
WP_Entity_Fields_Functions::register_legacy_functions();
WP_HTTPS_Detection_Functions::register_legacy_functions();
WP_HTTPS_Migration_Functions::register_legacy_functions();
class_exists( 'WP_User_Request' );
WP_User_Functions::register_legacy_functions();
class_exists( 'WP_User_Query' );
class_exists( 'WP_Session_Tokens' );
class_exists( 'WP_User_Meta_Session_Tokens' );
require ABSPATH . WPINC . '/general-template.php';
WP_Link_Template_Functions::register_legacy_functions();
WP_Author_Template_Functions::register_legacy_functions();
WP_Robots_Template_Functions::register_legacy_functions();
WP_Post_Functions::register_legacy_functions();
class_exists( 'Walker_Page' );
class_exists( 'Walker_PageDropdown' );
class_exists( 'WP_Post_Type' );
class_exists( 'WP_Post' );
WP_Post_Template_Functions::register_legacy_functions();
WP_Revision_Functions::register_legacy_functions();
WP_Post_Formats_Functions::register_legacy_functions();
WP_Post_Thumbnail_Template_Functions::register_legacy_functions();
WP_Category_Functions::register_legacy_functions();
class_exists( 'Walker_Category' );
class_exists( 'Walker_CategoryDropdown' );
WP_Category_Template_Functions::register_legacy_functions();
WP_Comment_Functions::register_legacy_functions();
class_exists( 'WP_Comment' );
class_exists( 'WP_Comment_Query' );
class_exists( 'Walker_Comment' );
WP_Comment_Template_Functions::register_legacy_functions();
require ABSPATH . WPINC . '/rewrite.php';
class_exists( 'WP_Rewrite' );
WP_Feed_Functions::register_legacy_functions();
WP_Bookmark_Functions::register_legacy_functions();
WP_Bookmark_Template_Functions::register_legacy_functions();
require ABSPATH . WPINC . '/kses.php';
WP_Cron_Functions::register_legacy_functions();
WP_Deprecated_Functions::register_legacy_functions();
require ABSPATH . WPINC . '/script-loader.php';
if ( file_exists( ABSPATH . WPINC . '/build/routes.php' ) ) {
	require ABSPATH . WPINC . '/build/routes.php';
}
if ( file_exists( ABSPATH . WPINC . '/build/pages.php' ) ) {
	require ABSPATH . WPINC . '/build/pages.php';
}
if ( file_exists( ABSPATH . WPINC . '/build/scripts/core-actions/index.php' ) ) {
	require ABSPATH . WPINC . '/build/scripts/core-actions/index.php';
}
if ( file_exists( ABSPATH . WPINC . '/build/scripts/core-fields/index.php' ) ) {
	require ABSPATH . WPINC . '/build/scripts/core-fields/index.php';
}
WP_Taxonomy_Functions::register_legacy_functions();
class_exists( 'WP_Taxonomy' );
class_exists( 'WP_Term' );
class_exists( 'WP_Term_Query' );
class_exists( 'WP_Tax_Query' );
require ABSPATH . WPINC . '/update.php';
WP_Canonical_Functions::register_legacy_functions();
require ABSPATH . WPINC . '/shortcodes.php';
WP_Embed_Functions::register_legacy_functions();
class_exists( 'WP_Embed' );
class_exists( 'WP_oEmbed' );
class_exists( 'WP_oEmbed_Controller' );
require ABSPATH . WPINC . '/media.php';
WP_HTTP_Functions::register_legacy_functions();
require ABSPATH . WPINC . '/html-api/html5-named-character-references.php';
class_exists( 'WP_HTML_Attribute_Token' );
class_exists( 'WP_HTML_Span' );
class_exists( 'WP_HTML_Doctype_Info' );
class_exists( 'WP_HTML_Text_Replacement' );
class_exists( 'WP_HTML_Decoder' );
class_exists( 'WP_HTML_Tag_Processor' );
class_exists( 'WP_HTML_Unsupported_Exception' );
class_exists( 'WP_HTML_Active_Formatting_Elements' );
class_exists( 'WP_HTML_Open_Elements' );
class_exists( 'WP_HTML_Token' );
class_exists( 'WP_HTML_Stack_Event' );
class_exists( 'WP_HTML_Processor_State' );
class_exists( 'WP_HTML_Processor' );
class_exists( 'WP_Block_Processor' );
require ABSPATH . WPINC . '/class-wp-http.php';
class_exists( 'WP_HTTP_Fsockopen' );
class_exists( 'WP_Http_Curl' );
class_exists( 'WP_HTTP_Proxy' );
class_exists( 'WP_Http_Cookie' );
class_exists( 'WP_Http_Encoding' );
class_exists( 'WP_HTTP_Response' );
class_exists( 'WP_HTTP_Requests_Response' );
require ABSPATH . WPINC . '/class-wp-http-requests-hooks.php';
require ABSPATH . WPINC . '/php-ai-client/autoload.php';
require ABSPATH . WPINC . '/ai-client/adapters/class-wp-ai-client-http-client.php';
require ABSPATH . WPINC . '/ai-client/adapters/class-wp-ai-client-cache.php';
require ABSPATH . WPINC . '/ai-client/adapters/class-wp-ai-client-discovery-strategy.php';
require ABSPATH . WPINC . '/ai-client/adapters/class-wp-ai-client-event-dispatcher.php';
class_exists( 'WP_AI_Client_Ability_Function_Resolver' );
class_exists( 'WP_AI_Client_Builder' );
class_exists( 'WP_AI_Client_Prompt_Builder' );
class_exists( 'WP_AI_Client_Embedding_Builder' );
WP_Ai_Client_Functions::register_legacy_functions();
class_exists( 'WP_Connector_Registry' );
require ABSPATH . WPINC . '/connectors.php';
class_exists( 'WP_Icon_Collections_Registry' );
class_exists( 'WP_Icons_Registry' );
WP_Icons_Functions::register_legacy_functions();
require ABSPATH . WPINC . '/widgets.php';
class_exists( 'WP_Widget' );
class_exists( 'WP_Widget_Factory' );
require ABSPATH . WPINC . '/nav-menu-template.php';
WP_Nav_Menu_Functions::register_legacy_functions();
WP_Admin_Bar_Functions::register_legacy_functions();
class_exists( 'WP_Application_Passwords' );
class_exists( 'WP_Ability_Category' );
class_exists( 'WP_Ability_Categories_Registry' );
class_exists( 'WP_Ability' );
class_exists( 'WP_Abilities_Registry' );
WP_Abilities_Api_Functions::register_legacy_functions();
require ABSPATH . WPINC . '/abilities.php';
require ABSPATH . WPINC . '/rest-api.php';
WP_Json_Schema_Functions::register_legacy_functions();
class_exists( 'WP_REST_Server' );
class_exists( 'WP_REST_Response' );
class_exists( 'WP_REST_Request' );
class_exists( 'WP_REST_Controller' );
class_exists( 'WP_REST_Posts_Controller' );
class_exists( 'WP_REST_Attachments_Controller' );
class_exists( 'WP_REST_Global_Styles_Controller' );
class_exists( 'WP_REST_Post_Types_Controller' );
class_exists( 'WP_REST_Post_Statuses_Controller' );
class_exists( 'WP_REST_Revisions_Controller' );
class_exists( 'WP_REST_Global_Styles_Revisions_Controller' );
class_exists( 'WP_REST_Template_Revisions_Controller' );
class_exists( 'WP_REST_Autosaves_Controller' );
class_exists( 'WP_REST_Template_Autosaves_Controller' );
class_exists( 'WP_REST_Taxonomies_Controller' );
class_exists( 'WP_REST_Terms_Controller' );
class_exists( 'WP_REST_Menu_Items_Controller' );
class_exists( 'WP_REST_Menus_Controller' );
class_exists( 'WP_REST_Menu_Locations_Controller' );
class_exists( 'WP_REST_Users_Controller' );
class_exists( 'WP_REST_Comments_Controller' );
class_exists( 'WP_REST_Search_Controller' );
class_exists( 'WP_REST_Blocks_Controller' );
class_exists( 'WP_REST_Block_Types_Controller' );
class_exists( 'WP_REST_Block_Renderer_Controller' );
class_exists( 'WP_REST_Settings_Controller' );
class_exists( 'WP_REST_Themes_Controller' );
class_exists( 'WP_REST_Plugins_Controller' );
class_exists( 'WP_REST_Block_Directory_Controller' );
class_exists( 'WP_REST_Edit_Site_Export_Controller' );
class_exists( 'WP_REST_Pattern_Directory_Controller' );
class_exists( 'WP_REST_Block_Patterns_Controller' );
class_exists( 'WP_REST_Block_Pattern_Categories_Controller' );
class_exists( 'WP_REST_Application_Passwords_Controller' );
class_exists( 'WP_REST_Site_Health_Controller' );
class_exists( 'WP_REST_Sidebars_Controller' );
class_exists( 'WP_REST_Widget_Types_Controller' );
class_exists( 'WP_REST_Widgets_Controller' );
class_exists( 'WP_REST_Templates_Controller' );
class_exists( 'WP_REST_URL_Details_Controller' );
class_exists( 'WP_REST_Navigation_Fallback_Controller' );
class_exists( 'WP_REST_Font_Families_Controller' );
class_exists( 'WP_REST_Font_Faces_Controller' );
class_exists( 'WP_REST_Font_Collections_Controller' );
class_exists( 'WP_REST_Icons_Controller' );
class_exists( 'WP_REST_Icon_Collections_Controller' );
class_exists( 'WP_REST_View_Config_Controller' );
class_exists( 'WP_REST_Entity_Actions_Controller' );
class_exists( 'WP_REST_Entity_Fields_Controller' );
class_exists( 'WP_REST_Abilities_V1_Categories_Controller' );
class_exists( 'WP_REST_Abilities_V1_List_Controller' );
class_exists( 'WP_REST_Abilities_V1_Run_Controller' );
class_exists( 'WP_REST_Meta_Fields' );
class_exists( 'WP_REST_Comment_Meta_Fields' );
class_exists( 'WP_REST_Post_Meta_Fields' );
class_exists( 'WP_REST_Revision_Meta_Fields' );
class_exists( 'WP_REST_Term_Meta_Fields' );
class_exists( 'WP_REST_User_Meta_Fields' );
class_exists( 'WP_REST_Search_Handler' );
class_exists( 'WP_REST_Post_Search_Handler' );
class_exists( 'WP_REST_Term_Search_Handler' );
class_exists( 'WP_REST_Post_Format_Search_Handler' );
require_once ABSPATH . WPINC . '/sitemaps.php';
class_exists( 'WP_Sitemaps' );
class_exists( 'WP_Sitemaps_Index' );
class_exists( 'WP_Sitemaps_Provider' );
// Preserve availability during plugin bootstrap as the registry moves to the autoloader.
class_exists( 'WP_Sitemaps_Registry' );
class_exists( 'WP_Sitemaps_Renderer' );
class_exists( 'WP_Sitemaps_Stylesheet' );
class_exists( 'WP_Sitemaps_Posts' );
class_exists( 'WP_Sitemaps_Taxonomies' );
class_exists( 'WP_Sitemaps_Users' );
class_exists( 'WP_Block_Bindings_Source' );
class_exists( 'WP_Block_Bindings_Registry' );
class_exists( 'WP_Block_Editor_Context' );
class_exists( 'WP_Block_Type' );
class_exists( 'WP_Block_Pattern_Categories_Registry' );
class_exists( 'WP_Block_Patterns_Registry' );
class_exists( 'WP_Block_Styles_Registry' );
class_exists( 'WP_Block_Type_Registry' );
class_exists( 'WP_Block' );
class_exists( 'WP_Block_List' );
class_exists( 'WP_Block_Metadata_Registry' );
class_exists( 'WP_Block_Parser_Block' );
class_exists( 'WP_Block_Parser_Frame' );
class_exists( 'WP_Block_Parser' );
class_exists( 'WP_Block_Parser_Block' );
class_exists( 'WP_Block_Parser_Frame' );
class_exists( 'WP_Classic_To_Block_Menu_Converter' );
class_exists( 'WP_Navigation_Fallback' );
WP_Block_Bindings_Functions::register_legacy_functions();
require ABSPATH . WPINC . '/block-bindings/pattern-overrides.php';
require ABSPATH . WPINC . '/block-bindings/post-data.php';
require ABSPATH . WPINC . '/block-bindings/post-meta.php';
require ABSPATH . WPINC . '/block-bindings/term-data.php';
WP_Blocks_Functions::register_legacy_functions();
require ABSPATH . WPINC . '/blocks/index.php';
WP_Block_Editor_Functions::register_legacy_functions();
require ABSPATH . WPINC . '/block-patterns.php';
require ABSPATH . WPINC . '/class-wp-block-supports.php';
WP_Block_Supports_Utils_Functions::register_legacy_functions();
require ABSPATH . WPINC . '/block-supports/align.php';
require ABSPATH . WPINC . '/block-supports/auto-register.php';
require ABSPATH . WPINC . '/block-supports/custom-classname.php';
require ABSPATH . WPINC . '/block-supports/generated-classname.php';
require ABSPATH . WPINC . '/block-supports/settings.php';
require ABSPATH . WPINC . '/block-supports/elements.php';
require ABSPATH . WPINC . '/block-supports/colors.php';
require ABSPATH . WPINC . '/block-supports/typography.php';
require ABSPATH . WPINC . '/block-supports/border.php';
require ABSPATH . WPINC . '/block-supports/layout.php';
require ABSPATH . WPINC . '/block-supports/position.php';
require ABSPATH . WPINC . '/block-supports/spacing.php';
require ABSPATH . WPINC . '/block-supports/dimensions.php';
require ABSPATH . WPINC . '/block-supports/duotone.php';
require ABSPATH . WPINC . '/block-supports/shadow.php';
require ABSPATH . WPINC . '/block-supports/background.php';
require ABSPATH . WPINC . '/block-supports/block-style-variations.php';
require ABSPATH . WPINC . '/block-supports/aria-label.php';
require ABSPATH . WPINC . '/block-supports/anchor.php';
require ABSPATH . WPINC . '/block-supports/block-visibility.php';
require ABSPATH . WPINC . '/block-supports/custom-css.php';
require ABSPATH . WPINC . '/block-supports/states.php';
WP_Style_Engine_Functions::register_legacy_functions();
class_exists( 'WP_Style_Engine' );
class_exists( 'WP_Style_Engine_CSS_Declarations' );
class_exists( 'WP_Style_Engine_CSS_Rule' );
class_exists( 'WP_Style_Engine_CSS_Rules_Store' );
class_exists( 'WP_Style_Engine_Processor' );
class_exists( 'WP_Font_Face_Resolver' );
class_exists( 'WP_Font_Collection' );
class_exists( 'WP_Font_Face' );
class_exists( 'WP_Font_Library' );
class_exists( 'WP_Font_Utils' );
WP_Fonts_Functions::register_legacy_functions();
class_exists( 'WP_Script_Modules' );
WP_Script_Modules_Functions::register_legacy_functions();
class_exists( 'WP_Interactivity_API' );
class_exists( 'WP_Interactivity_API_Directives_Processor' );
class_exists( 'WP_Interactivity_Dangerous_HTML' );
WP_Interactivity_Api_Interactivity_Api_Functions::register_legacy_functions();
class_exists( 'WP_Plugin_Dependencies' );
class_exists( 'WP_URL_Pattern_Prefixer' );
class_exists( 'WP_Speculation_Rules' );
WP_Speculative_Loading_Functions::register_legacy_functions();
WP_View_Transitions_Functions::register_legacy_functions();

WP_Plugin_Functions::add_action( 'after_setup_theme', array( \wp_script_modules(), 'add_hooks' ) );
WP_Plugin_Functions::add_action( 'after_setup_theme', array( \wp_interactivity(), 'add_hooks' ) );

/**
 * @since 3.3.0
 *
 * @global WP_Embed $wp_embed WordPress Embed object.
 */
$GLOBALS['wp_embed'] = new WP_Embed( _wp_compose_instance_dependencies( array( '@request', 'shortcode_tags' ) ) );

/**
 * WordPress Textdomain Registry object.
 *
 * Used to support just-in-time translations for manually loaded text domains.
 *
 * @since 6.1.0
 *
 * @global WP_Textdomain_Registry $wp_textdomain_registry WordPress Textdomain Registry.
 */
$GLOBALS['wp_textdomain_registry'] = new WP_Textdomain_Registry();
$GLOBALS['wp_textdomain_registry']->init();

// WordPress AI Client initialization.
WP_AI_Client_Discovery_Strategy::init();
WordPress\AiClient\AiClient::setCache( WP_AI_Client_Factory::create( WP_AI_Client_Cache::class ) );
WordPress\AiClient\AiClient::setEventDispatcher( WP_AI_Client_Factory::create( WP_AI_Client_Event_Dispatcher::class ) );

// Load multisite-specific files.
if ( WP_Load_Functions::is_multisite() ) {
	WP_MS_Functions_Functions::register_legacy_functions();
	require ABSPATH . WPINC . '/ms-default-filters.php';
	require ABSPATH . WPINC . '/ms-deprecated.php';
}

// Define constants that rely on the API to obtain the default value.
// Define must-use plugin directory constants, which may be overridden in the sunrise.php drop-in.
WP_Default_Constants_Functions::wp_plugin_directory_constants();

/**
 * @since 3.9.0
 *
 * @global array $wp_plugin_paths
 */
$GLOBALS['wp_plugin_paths'] = array();

// To make get_plugin_data() available for both network-activated and site-activated plugins, see #62244 and #64249.
WP_Admin_Plugin_Functions::register_legacy_functions();

// Load must-use plugins.
foreach ( WP_Load_Functions::wp_get_mu_plugins() as $mu_plugin ) {
	$_wp_plugin_file = $mu_plugin;
	include_once $mu_plugin;
	$mu_plugin = $_wp_plugin_file; // Avoid stomping of the $mu_plugin variable in a plugin.

	/**
	 * Fires once a single must-use plugin has loaded.
	 *
	 * @since 5.1.0
	 *
	 * @param string $mu_plugin Full path to the plugin's main file.
	 */
	do_action( 'mu_plugin_loaded', $mu_plugin );
}
unset( $mu_plugin, $_wp_plugin_file );

// Load network activated plugins.
if ( WP_Load_Functions::is_multisite() ) {
	foreach ( WP_MS_Load_Functions::wp_get_active_network_plugins() as $network_plugin ) {
		\wp_register_plugin_realpath( $network_plugin );

		$plugin_data = WP_Admin_Plugin_Functions::get_plugin_data( $network_plugin, false, false );

		$textdomain = $plugin_data['TextDomain'];
		if ( $textdomain ) {
			if ( $plugin_data['DomainPath'] ) {
				$GLOBALS['wp_textdomain_registry']->set_custom_path( $textdomain, dirname( $network_plugin ) . $plugin_data['DomainPath'] );
			} else {
				$GLOBALS['wp_textdomain_registry']->set_custom_path( $textdomain, dirname( $network_plugin ) );
			}
		}

		$_wp_plugin_file = $network_plugin;
		include_once $network_plugin;
		$network_plugin = $_wp_plugin_file; // Avoid stomping of the $network_plugin variable in a plugin.

		/**
		 * Fires once a single network-activated plugin has loaded.
		 *
		 * @since 5.1.0
		 *
		 * @param string $network_plugin Full path to the plugin's main file.
		 */
		do_action( 'network_plugin_loaded', $network_plugin );
	}
	unset( $network_plugin, $_wp_plugin_file, $plugin_data, $textdomain );
}

/**
 * Fires once all must-use and network-activated plugins have loaded.
 *
 * @since 2.8.0
 */
do_action( 'muplugins_loaded' );

if ( WP_Load_Functions::is_multisite() ) {
	WP_MS_Default_Constants_Functions::ms_cookie_constants();
}

// Define constants after multisite is loaded.
WP_Default_Constants_Functions::wp_cookie_constants();

// Define and enforce our SSL constants.
WP_Default_Constants_Functions::wp_ssl_constants();

// Create common globals.
require ABSPATH . WPINC . '/vars.php';

// Make taxonomies and posts available to plugins and themes.
// @plugin authors: warning: these get registered again on the init hook.
\create_initial_taxonomies();
WP_Post_Functions::create_initial_post_types();

\wp_start_scraping_edited_file_errors();

// Register the default theme directory root.
\register_theme_directory( \get_theme_root() );

if ( ! WP_Load_Functions::is_multisite() && WP_Error_Protection_Functions::wp_is_fatal_error_handler_enabled() ) {
	// Handle users requesting a recovery mode link and initiating recovery mode.
	WP_Error_Protection_Functions::wp_recovery_mode()->initialize();
}

// Load active plugins.
foreach ( WP_Load_Functions::wp_get_active_and_valid_plugins() as $plugin ) {
	\wp_register_plugin_realpath( $plugin );

	$plugin_data = WP_Admin_Plugin_Functions::get_plugin_data( $plugin, false, false );

	$textdomain = $plugin_data['TextDomain'];
	if ( $textdomain ) {
		if ( $plugin_data['DomainPath'] ) {
			$GLOBALS['wp_textdomain_registry']->set_custom_path( $textdomain, dirname( $plugin ) . $plugin_data['DomainPath'] );
		} else {
			$GLOBALS['wp_textdomain_registry']->set_custom_path( $textdomain, dirname( $plugin ) );
		}
	}

	$_wp_plugin_file = $plugin;
	include_once $plugin;
	$plugin = $_wp_plugin_file; // Avoid stomping of the $plugin variable in a plugin.

	/**
	 * Fires once a single activated plugin has loaded.
	 *
	 * @since 5.1.0
	 *
	 * @param string $plugin Full path to the plugin's main file.
	 */
	do_action( 'plugin_loaded', $plugin );
}
unset( $plugin, $_wp_plugin_file, $plugin_data, $textdomain );

// Load pluggable functions.
require ABSPATH . WPINC . '/pluggable.php';
require ABSPATH . WPINC . '/pluggable-deprecated.php';

// Set internal encoding.
WP_Load_Functions::wp_set_internal_encoding();

// Run wp_cache_postload() if object cache is enabled and the function exists.
if ( WP_CACHE && function_exists( 'wp_cache_postload' ) ) {
	wp_cache_postload();
}

/**
 * Fires once activated plugins have loaded.
 *
 * Pluggable functions are also available at this point in the loading order.
 *
 * @since 1.5.0
 */
do_action( 'plugins_loaded' );

// Define constants which affect functionality if not already defined.
WP_Default_Constants_Functions::wp_functionality_constants();

// Add magic quotes and set up $_REQUEST ( $_GET + $_POST ).
\wp_magic_quotes();

/**
 * Fires when comment cookies are sanitized.
 *
 * @since 2.0.11
 */
do_action( 'sanitize_comment_cookies' );

/**
 * WordPress Query object
 *
 * @since 2.0.0
 *
 * @global WP_Query $wp_the_query WordPress Query object.
 */
$GLOBALS['wp_the_query'] = new WP_Query( '', _wp_query_dependencies() );

/**
 * Holds the reference to {@see $wp_the_query}.
 * Use this global for WordPress queries
 *
 * @since 1.5.0
 *
 * @global WP_Query $wp_query WordPress Query object.
 */
$GLOBALS['wp_query'] = $GLOBALS['wp_the_query'];

/**
 * Holds the WordPress Rewrite object for creating pretty URLs
 *
 * @since 1.5.0
 *
 * @global WP_Rewrite $wp_rewrite WordPress rewrite component.
 */
$GLOBALS['wp_rewrite'] = new WP_Rewrite( _wp_compose_instance_dependencies( array( 'wp', 'wpdb' ) ) );

/**
 * WordPress Object
 *
 * @since 2.0.0
 *
 * @global WP $wp Current WordPress environment instance.
 */
$GLOBALS['wp'] = new WP( _wp_compose_instance_dependencies( array( '@bind', '@request', '@set', 'wp_query', 'wp_rewrite', 'wp_the_query' ) ) );

/**
 * WordPress Widget Factory Object
 *
 * @since 2.8.0
 *
 * @global WP_Widget_Factory $wp_widget_factory
 */
$GLOBALS['wp_widget_factory'] = new WP_Widget_Factory( _wp_compose_instance_dependencies( array( 'wp_registered_widgets' ) ) );

/**
 * WordPress User Roles
 *
 * @since 2.0.0
 *
 * @global WP_Roles $wp_roles WordPress role management object.
 */
$GLOBALS['wp_roles'] = new WP_Roles( null, _wp_compose_instance_dependencies( array( 'wp_user_roles', 'wpdb' ) ) );

/**
 * Fires before the theme is loaded.
 *
 * @since 2.6.0
 */
do_action( 'setup_theme' );

// Define the template related constants and globals.
WP_Default_Constants_Functions::wp_templating_constants();
\wp_set_template_globals();

// Load the default text localization domain.
WP_L10n_Functions::load_default_textdomain();

$locale      = \get_locale();
$locale_file = WP_LANG_DIR . "/$locale.php";
if ( ( 0 === WP_Functions_Functions::validate_file( $locale ) ) && is_readable( $locale_file ) ) {
	require $locale_file;
}
unset( $locale_file );

/**
 * WordPress Locale object for loading locale domain date and various strings.
 *
 * @since 2.1.0
 *
 * @global WP_Locale $wp_locale WordPress date and time locale object.
 */
$GLOBALS['wp_locale'] = new WP_Locale( _wp_compose_instance_dependencies( array( '@has', '@read', '@set' ) ) );

/**
 * WordPress Locale Switcher object for switching locales.
 *
 * @since 4.7.0
 *
 * @global WP_Locale_Switcher $wp_locale_switcher WordPress locale switcher object.
 */
$GLOBALS['wp_locale_switcher'] = new WP_Locale_Switcher( _wp_compose_instance_dependencies( array( 'l10n', 'phpmailer', 'wp_locale' ) ) );
$GLOBALS['wp_locale_switcher']->init();

// Load the functions for the active theme, for both parent and child theme if applicable.
foreach ( \wp_get_active_and_valid_themes() as $theme ) {
	$wp_theme = \wp_get_theme( basename( $theme ) );

	$wp_theme->load_textdomain();

	if ( file_exists( $theme . '/functions.php' ) ) {
		include $theme . '/functions.php';
	}
}
unset( $theme, $wp_theme );

/**
 * Fires after the theme is loaded.
 *
 * @since 3.0.0
 */
do_action( 'after_setup_theme' );

// Create an instance of WP_Site_Health so that Cron events may fire.
if ( ! class_exists( 'WP_Site_Health' ) ) {
	class_exists( 'WP_Site_Health' );
}
WP_Site_Health::get_instance();

// Set up current user.
$GLOBALS['wp']->init();

/**
 * Fires after WordPress has finished loading but before any headers are sent.
 *
 * Most of WP is loaded at this stage, and the user is authenticated. WP continues
 * to load on the {@see 'init'} hook that follows (e.g. widgets), and many plugins instantiate
 * themselves on it for all sorts of reasons (e.g. they need a user, a taxonomy, etc.).
 *
 * If you wish to plug an action once WP is loaded, use the {@see 'wp_loaded'} hook below.
 *
 * @since 1.5.0
 */
do_action( 'init' );

// Check site status.
if ( WP_Load_Functions::is_multisite() ) {
	$file = WP_MS_Load_Functions::ms_site_check();
	if ( true !== $file ) {
		require $file;
		die();
	}
	unset( $file );
}

/**
 * This hook is fired once WP, all plugins, and the theme are fully loaded and instantiated.
 *
 * Ajax requests should use wp-admin/admin-ajax.php. admin-ajax.php can handle requests for
 * users not logged in.
 *
 * @link https://developer.wordpress.org/plugins/javascript/ajax
 *
 * @since 3.0.0
 */
do_action( 'wp_loaded' );
