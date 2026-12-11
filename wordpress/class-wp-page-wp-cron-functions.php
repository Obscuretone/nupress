<?php
/**
 * Implements functions declared in wp-cron.php.
 *
 * @package WordPress
 */

class WP_Page_Wp_Cron_Functions {
	/** @see _get_cron_lock() */
	public static function _get_cron_lock() {
		global $wpdb;

		$value = 0;
		if ( WP_Load_Functions::wp_using_ext_object_cache() ) {
			/*
			 * Skip local cache and force re-fetch of doing_cron transient
			 * in case another process updated the cache.
			 */
			$value = wp_cache_get( 'doing_cron', 'transient', true );
		} else {
			$row = $wpdb->get_row( $wpdb->prepare( "SELECT option_value FROM $wpdb->options WHERE option_name = %s LIMIT 1", '_transient_doing_cron' ) );
			if ( is_object( $row ) ) {
				$value = $row->option_value;
			}
		}

		return $value;
	}
}
