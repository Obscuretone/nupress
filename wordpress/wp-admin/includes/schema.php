<?php
/**
 * WordPress Administration Scheme API
 *
 * Here we keep the DB structure and option values.
 *
 * @package WordPress
 * @subpackage Administration
 */

/**
 * Declare these as global in case schema.php is included from a function.
 *
 * @global wpdb   $wpdb            WordPress database abstraction object.
 * @global array  $wp_queries      Global database queries array.
 * @global string $charset_collate Database charset and collation.
 */
global $wpdb, $wp_queries, $charset_collate;

WP_Admin_Schema_Functions::load_legacy_schema( $wpdb, $wp_queries, $charset_collate );
