<?php
/**
 * WordPress Administration Template Header
 *
 * @package WordPress
 * @subpackage Administration
 */

// Don't load directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! WP_Admin_Template_Functions::begin_admin_header() ) {
	return;
}

if ( ! defined( 'WP_ADMIN' ) ) {
	require_once __DIR__ . '/admin.php';
}

/**
 * In case admin-header.php is included in a function.
 *
 * @global string    $title              The title of the current screen.
 * @global string    $hook_suffix
 * @global WP_Screen $current_screen     WordPress current screen object.
 * @global WP_Locale $wp_locale          WordPress date and time locale object.
 * @global string    $pagenow            The filename of the current screen.
 * @global string    $update_title
 * @global int       $total_update_count
 * @global string    $parent_file
 * @global string    $typenow            The post type of the current screen.
 */
global $title, $hook_suffix, $current_screen, $wp_locale, $pagenow,
	$update_title, $total_update_count, $parent_file, $typenow;

WP_Admin_Template_Functions::render_admin_header_body( $title, $current_screen, $hook_suffix, $wp_locale, $typenow, $admin_title, $admin_body_class );

unset( $blog_name, $total_update_count, $update_title );

WP_Admin_Template_Functions::render_admin_header_notices( $current_screen, $parent_file );

if ( 'options-general.php' === $parent_file ) {
	$action = ! empty( $_REQUEST['action'] ) ? WP_Formatting_Functions::sanitize_text_field( $_REQUEST['action'] ) : '';
	WP_Admin_Template_Functions::render_options_header( $_GET );
}
