<?php
/**
 * WordPress Widgets Administration API
 *
 * @package WordPress
 * @subpackage Administration
 */

/**
 * Display list of the available widgets.
 *
 * @since 2.5.0
 *
 * @global array $wp_registered_widgets
 * @global array $wp_registered_widget_controls
 */
function wp_list_widgets() {
	return WP_Admin_Widgets_Functions::wp_list_widgets();
}

/**
 * Callback to sort array by a 'name' key.
 *
 * @since 3.1.0
 * @access private
 *
 * @param array $a First array.
 * @param array $b Second array.
 * @return int Comparison result.
 */
function _sort_name_callback( $a, $b ) {
	return WP_Admin_Widgets_Functions::_sort_name_callback( $a, $b );
}

/**
 * Show the widgets and their settings for a sidebar.
 * Used in the admin widget config screen.
 *
 * @since 2.5.0
 *
 * @param string $sidebar      Sidebar ID.
 * @param string $sidebar_name Optional. Sidebar name. Default empty.
 */
function wp_list_widget_controls( $sidebar, $sidebar_name = '' ) {
	return WP_Admin_Widgets_Functions::wp_list_widget_controls( $sidebar, $sidebar_name );
}

/**
 * Retrieves the widget control arguments.
 *
 * @since 2.5.0
 *
 * @global array $wp_registered_widgets
 *
 * @param array $params
 * @return array Widget control arguments.
 */
function wp_list_widget_controls_dynamic_sidebar( $params ) {
	return WP_Admin_Widgets_Functions::wp_list_widget_controls_dynamic_sidebar( $params );
}

/**
 * @global array $wp_registered_widgets
 *
 * @param string $id_base
 * @return int Next available widget ID number.
 */
function next_widget_id_number( $id_base ) {
	return WP_Admin_Widgets_Functions::next_widget_id_number( $id_base );
}

/**
 * Meta widget used to display the control form for a widget.
 *
 * Called from dynamic_sidebar().
 *
 * @since 2.5.0
 *
 * @global array $wp_registered_widgets
 * @global array $wp_registered_widget_controls
 * @global array $sidebars_widgets
 *
 * @param array $sidebar_args
 * @return array Passed through value of `$sidebar_args` param.
 */
function wp_widget_control( $sidebar_args ) {
	return WP_Admin_Widgets_Functions::wp_widget_control( $sidebar_args );
}

/**
 * @param string $classes
 * @return string Modified body classes.
 *
 * @phpstan-return non-falsy-string
 */
function wp_widgets_access_body_class( $classes ) {
	return WP_Admin_Widgets_Functions::wp_widgets_access_body_class( $classes );
}
