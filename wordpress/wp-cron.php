<?php
/**
 * A pseudo-cron daemon for scheduling WordPress tasks.
 *
 * WP-Cron is triggered when the site receives a visit. In the scenario
 * where a site may not receive enough visits to execute scheduled tasks
 * in a timely manner, this file can be called directly or via a server
 * cron daemon for X number of times.
 *
 * Defining DISABLE_WP_CRON as true and calling this file directly are
 * mutually exclusive and the latter does not rely on the former to work.
 *
 * The HTTP request to this file will not slow down the visitor who happens to
 * visit when a scheduled cron event runs.
 *
 * @package WordPress
 */

require_once __DIR__ . '/wp-includes/class-wp-page-response.php';
require_once __DIR__ . '/wp-includes/class-wp-page-wp-cron-functions.php';

if ( ! WP_Page_Wp_Cron_Functions::begin_request( $_POST ) ) {
	exit;
}

if ( ! defined( 'ABSPATH' ) ) {
	/** Set up WordPress environment */
	require_once __DIR__ . '/wp-load.php';
}

if ( WP_Page_Wp_Cron_Functions::run_ready_jobs( _wp_current_database(), $doing_wp_cron, $_GET ) ) {
	exit;
}
