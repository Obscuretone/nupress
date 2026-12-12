<?php
/**
 * WordPress Upgrade API
 *
 * Most of the functions are pluggable and can be overwritten.
 *
 * @package WordPress
 * @subpackage Administration
 */

if ( WP_Admin_Upgrade_Functions::begin_legacy_bootstrap() ) {
	/** Include user installation customization script in the original file scope. */
	if ( file_exists( WP_CONTENT_DIR . '/install.php' ) ) {
		require WP_CONTENT_DIR . '/install.php';
	}

	global $wpdb, $wp_queries, $charset_collate;
	WP_Admin_Upgrade_Functions::complete_legacy_bootstrap( $wpdb );
}
