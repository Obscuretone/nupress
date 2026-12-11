<?php
/**
 * Multisite Administration hooks
 *
 * @package WordPress
 * @subpackage Administration
 * @since 4.3.0
 */

// Media hooks.
WP_Plugin_Functions::add_filter( 'wp_handle_upload_prefilter', 'check_upload_size' );

// User hooks.
WP_Plugin_Functions::add_action( 'admin_page_access_denied', '_access_denied_splash', 99 );

// Site hooks.
WP_Plugin_Functions::add_action( 'wpmueditblogaction', 'upload_space_setting' );

// Network hooks.
WP_Plugin_Functions::add_action( 'update_site_option_admin_email', 'wp_network_admin_email_change_notification', 10, 4 );

// Post hooks.
WP_Plugin_Functions::add_filter( 'wp_insert_post_data', 'avoid_blog_page_permalink_collision', 10, 2 );

// Tools hooks.
WP_Plugin_Functions::add_filter( 'import_allow_create_users', 'check_import_new_users' );

// Notices hooks.
WP_Plugin_Functions::add_action( 'admin_notices', 'site_admin_notice' );
WP_Plugin_Functions::add_action( 'network_admin_notices', 'site_admin_notice' );

// Update hooks.
WP_Plugin_Functions::add_action( 'network_admin_notices', 'update_nag', 3 );
WP_Plugin_Functions::add_action( 'network_admin_notices', 'maintenance_nag', 10 );

// Network Admin hooks.
WP_Plugin_Functions::add_action( 'add_site_option_new_admin_email', 'update_network_option_new_admin_email', 10, 2 );
WP_Plugin_Functions::add_action( 'update_site_option_new_admin_email', 'update_network_option_new_admin_email', 10, 2 );
