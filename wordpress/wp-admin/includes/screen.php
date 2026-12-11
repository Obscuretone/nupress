<?php
/**
 * WordPress Administration Screen API.
 *
 * @package WordPress
 * @subpackage Administration
 */

/**
 * Get the column headers for a screen
 *
 * @since 2.7.0
 *
 * @param string|WP_Screen $screen The screen you want the headers for
 * @return string[] The column header labels keyed by column ID.
 */
function get_column_headers( $screen ) {
	return WP_Admin_Screen_Functions::get_column_headers( $screen );
}

/**
 * Get a list of hidden columns.
 *
 * @since 2.7.0
 *
 * @param string|WP_Screen $screen The screen you want the hidden columns for
 * @return string[] Array of IDs of hidden columns.
 */
function get_hidden_columns( $screen ) {
	return WP_Admin_Screen_Functions::get_hidden_columns( $screen );
}

/**
 * Prints the meta box preferences for screen meta.
 *
 * @since 2.7.0
 *
 * @global array $wp_meta_boxes Global meta box state.
 *
 * @param WP_Screen $screen
 */
function meta_box_prefs( $screen ) {
	return WP_Admin_Screen_Functions::meta_box_prefs( $screen );
}

/**
 * Gets an array of IDs of hidden meta boxes.
 *
 * @since 2.7.0
 *
 * @param string|WP_Screen $screen Screen identifier
 * @return string[] IDs of hidden meta boxes.
 */
function get_hidden_meta_boxes( $screen ) {
	return WP_Admin_Screen_Functions::get_hidden_meta_boxes( $screen );
}

/**
 * Determines whether meta box reordering is enabled.
 *
 * @since 7.2.0
 *
 * @return bool Whether meta box reordering is enabled.
 */
function wp_is_meta_box_reordering_enabled() {
	return WP_Admin_Screen_Functions::wp_is_meta_box_reordering_enabled();
}

/**
 * Register and configure an admin screen option
 *
 * @since 3.1.0
 *
 * @param string $option An option name.
 * @param mixed  $args   Option-dependent arguments.
 */
function add_screen_option( $option, $args = array() ) {
	return WP_Admin_Screen_Functions::add_screen_option( $option, $args );
}

/**
 * Get the current screen object
 *
 * @since 3.1.0
 *
 * @global WP_Screen $current_screen WordPress current screen object.
 *
 * @return WP_Screen|null Current screen object or null when screen not defined.
 */
function get_current_screen() {
	return WP_Admin_Screen_Functions::get_current_screen();
}

/**
 * Set the current screen object
 *
 * @since 3.0.0
 *
 * @param string|WP_Screen $hook_name Optional. The hook name (also known as the hook suffix) used to determine the screen,
 *                                    or an existing screen object.
 */
function set_current_screen( $hook_name = '' ) {
	return WP_Admin_Screen_Functions::set_current_screen( $hook_name );
}
