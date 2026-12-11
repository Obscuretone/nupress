<?php
/**
 * A simple set of functions to check the WordPress.org Version Update service.
 *
 * @package WordPress
 * @since 2.3.0
 */

// Don't load directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Checks WordPress version against the newest version.
 *
 * The WordPress version, PHP version, and locale is sent to api.wordpress.org.
 *
 * Checks against the WordPress server at api.wordpress.org. Will only check
 * if WordPress isn't installing.
 *
 * @since 2.3.0
 *
 * @global wpdb   $wpdb             WordPress database abstraction object.
 * @global string $wp_local_package Locale code of the package.
 *
 * @param array $extra_stats Extra statistics to report to the WordPress.org API.
 * @param bool  $force_check Whether to bypass the transient cache and force a fresh update check.
 *                           Defaults to false, true if $extra_stats is set.
 */
function wp_version_check( $extra_stats = array(), $force_check = false ) {
	global $wpdb, $wp_local_package;

	return WP_Update_Functions::wp_version_check( $wpdb, $wp_local_package, $extra_stats, $force_check );
}

/**
 * Checks for available updates to plugins based on the latest versions hosted on WordPress.org.
 *
 * Despite its name this function does not actually perform any updates, it only checks for available updates.
 *
 * A list of all plugins installed is sent to api.wordpress.org, along with the site locale.
 *
 * Checks against the WordPress server at api.wordpress.org. Will only check
 * if WordPress isn't installing.
 *
 * @since 2.3.0
 *
 * @param array $extra_stats Extra statistics to report to the WordPress.org API.
 */
function wp_update_plugins( $extra_stats = array() ) {
	return WP_Update_Functions::wp_update_plugins( $extra_stats );
}

/**
 * Checks for available updates to themes based on the latest versions hosted on WordPress.org.
 *
 * Despite its name this function does not actually perform any updates, it only checks for available updates.
 *
 * A list of all themes installed is sent to api.wordpress.org, along with the site locale.
 *
 * Checks against the WordPress server at api.wordpress.org. Will only check
 * if WordPress isn't installing.
 *
 * @since 2.7.0
 *
 * @param array $extra_stats Extra statistics to report to the WordPress.org API.
 */
function wp_update_themes( $extra_stats = array() ) {
	return WP_Update_Functions::wp_update_themes( $extra_stats );
}

/**
 * Performs WordPress automatic background updates.
 *
 * Updates WordPress core plus any plugins and themes that have automatic updates enabled.
 *
 * @since 3.7.0
 */
function wp_maybe_auto_update() {
	return WP_Update_Functions::wp_maybe_auto_update();
}

/**
 * Retrieves a list of all language updates available.
 *
 * @since 3.7.0
 *
 * @return object[] Array of translation objects that have available updates.
 */
function wp_get_translation_updates() {
	return WP_Update_Functions::wp_get_translation_updates();
}

/**
 * Gets a stable identifier for a translation update.
 *
 * @since 7.2.0
 *
 * @param array|object $update Translation update data.
 * @return string Translation update identifier.
 */
function wp_get_translation_update_id( $update ) {
	return WP_Update_Functions::wp_get_translation_update_id( $update );
}

/**
 * Gets translation updates keyed by their stable identifiers.
 *
 * @since 7.2.0
 *
 * @param object[]|null $updates Optional. Translation update objects. Default null.
 * @return object[] Translation updates keyed by identifier.
 */
function wp_get_translation_updates_by_id( $updates = null ) {
	return WP_Update_Functions::wp_get_translation_updates_by_id( $updates );
}

/**
 * Gets deferred translation updates.
 *
 * Deferred updates remain available but are skipped by background updates by default.
 * Explicit updates, including WP-CLI, can still install them. Successful installation
 * through Language_Pack_Upgrader clears the matching deferral; failure leaves it unchanged.
 *
 * @since 7.2.0
 *
 * @param object[]|null $updates Optional. Translation update objects used to filter deferred updates
 *                               to currently available updates. Default null.
 * @return array[] Deferred translation updates keyed by identifier.
 */
function wp_get_deferred_translation_updates( $updates = null ) {
	return WP_Update_Functions::wp_get_deferred_translation_updates( $updates );
}

/**
 * Determines whether a translation update has been deferred.
 *
 * @since 7.2.0
 *
 * @param array|object $update           Translation update data.
 * @param array[]|null $deferred_updates Optional. Deferred translation updates keyed by identifier.
 *                                       Default null.
 * @return bool Whether the translation update has been deferred.
 */
function wp_is_translation_update_deferred( $update, $deferred_updates = null ) {
	return WP_Update_Functions::wp_is_translation_update_deferred( $update, $deferred_updates );
}

/**
 * Stores deferred translation updates.
 *
 * @since 7.2.0
 *
 * @param object[]|array[] $updates Translation updates to defer.
 * @return void
 */
function wp_set_deferred_translation_updates( $updates ) {
	return WP_Update_Functions::wp_set_deferred_translation_updates( $updates );
}

/**
 * Collects counts and UI strings for available updates.
 *
 * @since 3.3.0
 *
 * @return array {
 *     Fetched update data.
 *
 *     @type int[]   $counts       An array of counts for available plugin, theme, and WordPress updates.
 *     @type string  $update_title Titles of available updates.
 * }
 */
function wp_get_update_data() {
	return WP_Update_Functions::wp_get_update_data();
}

/**
 * Determines whether core should be updated.
 *
 * @since 2.8.0
 */
function _maybe_update_core() {
	return WP_Update_Functions::_maybe_update_core();
}
/**
 * Checks the last time plugins were run before checking plugin versions.
 *
 * This might have been backported to WordPress 2.6.1 for performance reasons.
 * This is used for the wp-admin to check only so often instead of every page
 * load.
 *
 * @since 2.7.0
 * @access private
 */
function _maybe_update_plugins() {
	return WP_Update_Functions::_maybe_update_plugins();
}

/**
 * Checks themes versions only after a duration of time.
 *
 * This is for performance reasons to make sure that on the theme version
 * checker is not run on every page load.
 *
 * @since 2.7.0
 * @access private
 */
function _maybe_update_themes() {
	return WP_Update_Functions::_maybe_update_themes();
}

/**
 * Schedules core, theme, and plugin update checks.
 *
 * @since 3.1.0
 */
function wp_schedule_update_checks() {
	return WP_Update_Functions::wp_schedule_update_checks();
}

/**
 * Clears existing update caches for plugins, themes, and core.
 *
 * @since 4.1.0
 */
function wp_clean_update_cache() {
	return WP_Update_Functions::wp_clean_update_cache();
}

/**
 * Schedules the removal of all contents in the temporary backup directory.
 *
 * @since 6.3.0
 */
function wp_delete_all_temp_backups() {
	return WP_Update_Functions::wp_delete_all_temp_backups();
}

/**
 * Deletes all contents in the temporary backup directory.
 *
 * @since 6.3.0
 *
 * @access private
 *
 * @global WP_Filesystem_Base $wp_filesystem WordPress filesystem subclass.
 */
function _wp_delete_all_temp_backups() {
	global $wp_filesystem;

	return WP_Update_Functions::_wp_delete_all_temp_backups( $wp_filesystem );
}

if ( ( ! WP_Functions_Functions::is_main_site() && ! WP_Load_Functions::is_network_admin() ) || WP_Load_Functions::wp_doing_ajax() ) {
	return;
}

WP_Plugin_Functions::add_action( 'admin_init', '_maybe_update_core' );
WP_Plugin_Functions::add_action( 'wp_version_check', 'wp_version_check' );

WP_Plugin_Functions::add_action( 'load-plugins.php', 'wp_update_plugins' );
WP_Plugin_Functions::add_action( 'load-update.php', 'wp_update_plugins' );
WP_Plugin_Functions::add_action( 'load-update-core.php', 'wp_update_plugins' );
WP_Plugin_Functions::add_action( 'admin_init', '_maybe_update_plugins' );
WP_Plugin_Functions::add_action( 'wp_update_plugins', 'wp_update_plugins' );

WP_Plugin_Functions::add_action( 'load-themes.php', 'wp_update_themes' );
WP_Plugin_Functions::add_action( 'load-update.php', 'wp_update_themes' );
WP_Plugin_Functions::add_action( 'load-update-core.php', 'wp_update_themes' );
WP_Plugin_Functions::add_action( 'admin_init', '_maybe_update_themes' );
WP_Plugin_Functions::add_action( 'wp_update_themes', 'wp_update_themes' );

WP_Plugin_Functions::add_action( 'update_option_WPLANG', 'wp_clean_update_cache', 10, 0 );

WP_Plugin_Functions::add_action( 'wp_maybe_auto_update', 'wp_maybe_auto_update' );

WP_Plugin_Functions::add_action( 'init', 'wp_schedule_update_checks' );

WP_Plugin_Functions::add_action( 'wp_delete_temp_updater_backups', 'wp_delete_all_temp_backups' );
