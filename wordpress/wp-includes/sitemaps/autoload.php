<?php
/**
 * Class loading for the sitemap subsystem.
 *
 * @package WordPress
 * @subpackage Sitemaps
 */

spl_autoload_register(
	static function ( $class_name ) {
		if ( 0 === strcasecmp( $class_name, 'WP_Sitemaps_Registry' ) ) {
			require_once __DIR__ . '/class-wp-sitemaps-registry.php';
		}
	}
);
