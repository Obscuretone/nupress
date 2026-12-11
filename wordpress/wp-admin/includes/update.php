<?php
/**
 * WordPress Administration Update API
 *
 * @package WordPress
 * @subpackage Administration
 */

/**
 * Selects the first update version from the update_core option.
 *
 * @since 2.7.0
 *
 * @return object|false The response from the API on success, false on failure.
 */
function get_preferred_from_update_core() {
	return WP_Admin_Update_Functions::get_preferred_from_update_core();
}

/**
 * Gets available core updates.
 *
 * @since 2.7.0
 *
 * @param array $options Set $options['dismissed'] to true to show dismissed upgrades too,
 *                       set $options['available'] to false to skip not-dismissed updates.
 * @return array<object>|false Array of the update objects on success, false on failure.
 */
function get_core_updates( $options = array() ) {
	return WP_Admin_Update_Functions::get_core_updates( $options );
}

/**
 * Gets the best available (and enabled) Auto-Update for WordPress core.
 *
 * If there's 1.2.3 and 1.3 on offer, it'll choose 1.3 if the installation allows it, else, 1.2.3.
 *
 * @since 3.7.0
 *
 * @return object|false The core update offering on success, false on failure.
 */
function find_core_auto_update() {
	return WP_Admin_Update_Functions::find_core_auto_update();
}

/**
 * Gets and caches the checksums for the given version of WordPress.
 *
 * @since 3.7.0
 *
 * @param string $version Version string to query.
 * @param string $locale  Locale to query.
 * @return array<string, string>|false An array of checksums on success, false on failure.
 */
function get_core_checksums( $version, $locale ) {
	return WP_Admin_Update_Functions::get_core_checksums( $version, $locale );
}

/**
 * Dismisses core update.
 *
 * @since 2.7.0
 *
 * @param object $update
 * @return bool True if the option was updated, false otherwise.
 */
function dismiss_core_update( $update ) {
	return WP_Admin_Update_Functions::dismiss_core_update( $update );
}

/**
 * Undismisses core update.
 *
 * @since 2.7.0
 *
 * @param string $version
 * @param string $locale
 * @return bool True if the option was updated, false otherwise.
 */
function undismiss_core_update( $version, $locale ) {
	return WP_Admin_Update_Functions::undismiss_core_update( $version, $locale );
}

/**
 * Finds the available update for WordPress core.
 *
 * @since 2.7.0
 *
 * @param string $version Version string to find the update for.
 * @param string $locale  Locale to find the update for.
 * @return object|false The core update offering on success, false on failure.
 */
function find_core_update( $version, $locale ) {
	return WP_Admin_Update_Functions::find_core_update( $version, $locale );
}

/**
 * Returns core update footer message.
 *
 * @since 2.3.0
 *
 * @param string $msg
 * @return string The core update footer message.
 */
function core_update_footer( $msg = '' ) {
	return WP_Admin_Update_Functions::core_update_footer( $msg );
}

/**
 * Returns core update notification message.
 *
 * @since 2.3.0
 *
 * @global string $pagenow The filename of the current screen.
 * @return void|false Void on success, false if the update nag should not be displayed.
 */
function update_nag() {
	return WP_Admin_Update_Functions::update_nag();
}

/**
 * Displays WordPress version and active theme in the 'At a Glance' dashboard widget.
 *
 * @since 2.5.0
 */
function update_right_now_message() {
	return WP_Admin_Update_Functions::update_right_now_message();
}

/**
 * Retrieves plugins with updates available.
 *
 * @since 2.9.0
 *
 * @return array<string, object> Array of plugin objects with available updates.
 */
function get_plugin_updates() {
	return WP_Admin_Update_Functions::get_plugin_updates();
}

/**
 * Adds a callback to display update information for plugins with updates available.
 *
 * @since 2.9.0
 */
function wp_plugin_update_rows() {
	return WP_Admin_Update_Functions::wp_plugin_update_rows();
}

/**
 * Displays update information for a plugin.
 *
 * @since 2.3.0
 *
 * @param string $file        Plugin basename.
 * @param array  $plugin_data Plugin information.
 * @return void|false Void on success, false if the plugin update is not available.
 */
function wp_plugin_update_row( $file, $plugin_data ) {
	return WP_Admin_Update_Functions::wp_plugin_update_row( $file, $plugin_data );
}

/**
 * Retrieves themes with updates available.
 *
 * @since 2.9.0
 *
 * @return array<string, WP_Theme> Array of theme objects with available updates.
 */
function get_theme_updates() {
	return WP_Admin_Update_Functions::get_theme_updates();
}

/**
 * Gets plugin names for translation updates.
 *
 * @since 7.2.0
 *
 * @return string[] Plugin names keyed by plugin file, directory, basename, and slug.
 */
function wp_get_translation_update_plugin_names() {
	return WP_Admin_Update_Functions::wp_get_translation_update_plugin_names();
}

/**
 * Gets the display name for a translation update.
 *
 * @since 7.2.0
 *
 * @param object        $update       Translation update object.
 * @param string[]|null $plugin_names Optional. Plugin names keyed by plugin file, directory,
 *                                    basename, and slug. Default null.
 * @return string The translation update name.
 */
function wp_get_translation_update_name( $update, $plugin_names = null ) {
	return WP_Admin_Update_Functions::wp_get_translation_update_name( $update, $plugin_names );
}

/**
 * Gets the display language for a translation update.
 *
 * @since 7.2.0
 *
 * @param string $locale Translation update locale.
 * @return string The translation update language.
 */
function wp_get_translation_update_language( $locale ) {
	return WP_Admin_Update_Functions::wp_get_translation_update_language( $locale );
}

/**
 * Gets display data for available translation updates.
 *
 * @since 7.2.0
 *
 * @return array[] {
 *     An array of translation update display data.
 *
 *     @type bool   $checked       Whether the translation update is selected for installation.
 *     @type bool   $deferred      Whether the translation update has been deferred.
 *     @type string $id            Translation update identifier.
 *     @type string $language      Translation update language.
 *     @type string $language_code Translation update locale.
 *     @type string $name          Translation update name.
 *     @type string $slug          Translation update slug.
 *     @type string $type          Translation update type.
 *     @type string $version       Translation update version.
 * }
 */
function wp_get_translation_update_data() {
	return WP_Admin_Update_Functions::wp_get_translation_update_data();
}

/**
 * Processes a translation update selection and stores the deferred updates.
 *
 * Only currently available updates included in the submitted form can be selected
 * or deferred. Previously deferred updates outside the form remain deferred, while
 * newly available updates outside the form are left unchanged.
 *
 * The caller must check capabilities and the nonce before calling this function.
 *
 * @since 7.2.0
 *
 * @param string[] $translation_update_ids          Sanitized identifiers of updates included in the form.
 * @param string[] $selected_translation_update_ids Sanitized identifiers of selected updates.
 * @return object[]|false Selected current translation updates keyed by identifier, an empty array
 *                        if all updates in the form were deferred, or false if the form contains
 *                        no currently available updates. On false, stored deferrals are unchanged.
 */
function wp_process_translation_update_selection( $translation_update_ids, $selected_translation_update_ids ) {
	return WP_Admin_Update_Functions::wp_process_translation_update_selection( $translation_update_ids, $selected_translation_update_ids );
}

/**
 * Adds a callback to display update information for themes with updates available.
 *
 * @since 3.1.0
 */
function wp_theme_update_rows() {
	return WP_Admin_Update_Functions::wp_theme_update_rows();
}

/**
 * Displays update information for a theme.
 *
 * @since 3.1.0
 *
 * @param string   $theme_key Theme stylesheet.
 * @param WP_Theme $theme     Theme object.
 * @return void|false Void on success, false if the theme update is not available.
 */
function wp_theme_update_row( $theme_key, $theme ) {
	return WP_Admin_Update_Functions::wp_theme_update_row( $theme_key, $theme );
}

/**
 * Displays maintenance nag HTML message.
 *
 * @since 2.7.0
 *
 * @global int $upgrading
 *
 * @return void|false Void on success, false if the maintenance nag should not be displayed.
 */
function maintenance_nag() {
	return WP_Admin_Update_Functions::maintenance_nag();
}

/**
 * Prints the JavaScript templates for update admin notices.
 *
 * @since 4.6.0
 *
 * Template takes one argument with four values:
 *
 *     param {object} data {
 *         Arguments for admin notice.
 *
 *         @type string id        ID of the notice.
 *         @type string className Class names for the notice.
 *         @type string message   The notice's message.
 *         @type string type      The type of update the notice is for. Either 'plugin' or 'theme'.
 *     }
 */
function wp_print_admin_notice_templates() {
	return WP_Admin_Update_Functions::wp_print_admin_notice_templates();
}

/**
 * Prints the JavaScript templates for update and deletion rows in list tables.
 *
 * @since 4.6.0
 *
 * The update template takes one argument with four values:
 *
 *     param {object} data {
 *         Arguments for the update row
 *
 *         @type string slug    Plugin slug.
 *         @type string plugin  Plugin base name.
 *         @type string colspan The number of table columns this row spans.
 *         @type string content The row content.
 *     }
 *
 * The delete template takes one argument with four values:
 *
 *     param {object} data {
 *         Arguments for the update row
 *
 *         @type string slug    Plugin slug.
 *         @type string plugin  Plugin base name.
 *         @type string name    Plugin name.
 *         @type string colspan The number of table columns this row spans.
 *     }
 */
function wp_print_update_row_templates() {
	return WP_Admin_Update_Functions::wp_print_update_row_templates();
}

/**
 * Displays a notice when the user is in recovery mode.
 *
 * @since 5.2.0
 */
function wp_recovery_mode_nag() {
	return WP_Admin_Update_Functions::wp_recovery_mode_nag();
}

/**
 * Checks whether auto-updates are enabled.
 *
 * @since 5.5.0
 *
 * @param string $type The type of update being checked: Either 'theme' or 'plugin'.
 * @return bool True if auto-updates are enabled for `$type`, false otherwise.
 */
function wp_is_auto_update_enabled_for_type( $type ) {
	return WP_Admin_Update_Functions::wp_is_auto_update_enabled_for_type( $type );
}

/**
 * Checks whether auto-updates are forced for an item.
 *
 * @since 5.6.0
 *
 * @param string    $type   The type of update being checked: Either 'theme' or 'plugin'.
 * @param bool|null $update Whether to update. The value of null is internally used
 *                          to detect whether nothing has hooked into this filter.
 * @param object    $item   The update offer.
 * @return bool True if auto-updates are forced for `$item`, false otherwise.
 */
function wp_is_auto_update_forced_for_item( $type, $update, $item ) {
	return WP_Admin_Update_Functions::wp_is_auto_update_forced_for_item( $type, $update, $item );
}

/**
 * Determines the appropriate auto-update message to be displayed.
 *
 * @since 5.5.0
 * @since 7.2.0 Added the `$type` parameter. A message is now returned when
 *              automatic updates cannot run because the filesystem requires
 *              credentials or the site appears to be under version control.
 *
 * @param string $type Optional. The type of update the message is for: 'plugin' or 'theme'.
 *                     Determines which directory is checked. Default empty, which checks ABSPATH.
 * @return string The update message to be shown.
 */
function wp_get_auto_update_message( $type = '' ) {
	return WP_Admin_Update_Functions::wp_get_auto_update_message( $type );
}
