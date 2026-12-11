<?php
/**
 * Helper functions for displaying a list of items in an ajaxified HTML table.
 *
 * @package WordPress
 * @subpackage List_Table
 * @since 3.1.0
 */

/**
 * Fetches an instance of a WP_List_Table class.
 *
 * @since 3.1.0
 *
 * @global string $hook_suffix
 *
 * @param string $class_name The type of the list table, which is the class name.
 * @param array  $args       {
 *     Optional. Arguments to pass to the class.
 *
 *     @type string                $plural   Plural value used for labels and the objects being listed.
 *                                           This affects things such as CSS class-names and nonces used
 *                                           in the list table, e.g. 'posts'. Default empty.
 *     @type string                $singular Singular label for an object being listed, e.g. 'post'.
 *                                           Default empty.
 *     @type bool                  $ajax     Whether the list table supports Ajax. This includes loading
 *                                           and sorting data, for example. If true, the class will call
 *                                           the _js_vars() method in the footer to provide variables
 *                                           to any scripts handling Ajax events. Default false.
 *     @type string|WP_Screen|null $screen   String containing the hook name used to determine the current
 *                                           screen, or a `WP_Screen` instance. If left null, the current
 *                                           screen will be automatically set. Default null.
 * }
 * @return WP_List_Table|false List table object of the type given in `$class_name`
 *                             on success, false if the class does not exist.
 *
 * @phpstan-template T of WP_List_Table
 * @phpstan-param class-string<T> $class_name
 * @phpstan-return T|false
 */
function _get_list_table( $class_name, $args = array() ) {
	return WP_Admin_List_Table_Functions::_get_list_table( $class_name, $args );
}

/**
 * Register column headers for a particular screen.
 *
 * @see get_column_headers(), print_column_headers(), get_hidden_columns()
 *
 * @since 2.7.0
 *
 * @param string   $screen  The handle for the screen to register column headers for. This is
 *                          usually the hook name returned by the `add_*_page()` functions.
 * @param string[] $columns An array of columns with column IDs as the keys and translated
 *                          column names as the values.
 */
function register_column_headers( $screen, $columns ) {
	return WP_Admin_List_Table_Functions::register_column_headers( $screen, $columns );
}

/**
 * Prints column headers for a particular screen.
 *
 * @since 2.7.0
 *
 * @param string|WP_Screen $screen  The screen hook name or screen object.
 * @param bool             $with_id Whether to set the ID attribute or not.
 */
function print_column_headers( $screen, $with_id = true ) {
	return WP_Admin_List_Table_Functions::print_column_headers( $screen, $with_id );
}
