<?php
/**
 * Loads the WordPress environment and template.
 *
 * @package WordPress
 */

if ( ! isset( $wp_did_header ) ) {

	$wp_did_header = true;

	// Load the WordPress library.
	require_once __DIR__ . '/wp-load.php';

	// Set up the WordPress query.
	WP_Functions_Functions::wp();

	// Load the theme template.
	require_once ABSPATH . WPINC . '/template-loader.php';

}
