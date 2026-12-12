<?php
/**
 * WordPress Upgrade API
 *
 * Most of the functions are pluggable and can be overwritten.
 *
 * @package WordPress
 * @subpackage Administration
 */

WP_Admin_Upgrade_Functions::register_legacy_helpers();

/** Include user installation customization script. */
if ( file_exists( WP_CONTENT_DIR . '/install.php' ) ) {
	require WP_CONTENT_DIR . '/install.php';
}

/** WordPress Administration API */
require_once ABSPATH . 'wp-admin/includes/admin.php';

/** WordPress Schema API */
global $wpdb, $wp_queries, $charset_collate;
WP_Admin_Schema_Functions::load_legacy_schema( $wpdb, $wp_queries, $charset_collate );

WP_Admin_Upgrade_Functions::register_legacy_pluggable_functions();
