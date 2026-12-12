<?php
/**
 * Implements functions declared in wp-cron.php.
 *
 * @package WordPress
 */

class WP_Page_Wp_Cron_Functions {
	/** @see _get_cron_lock() */
	public static function _get_cron_lock( &$wpdb ) {
		$value = 0;
		if ( \wp_using_ext_object_cache() ) {
			/*
			 * Skip local cache and force re-fetch of doing_cron transient
			 * in case another process updated the cache.
			 */
			$value = wp_cache_get( 'doing_cron', 'transient', true );
		} else {
			$row = WP_Option_Gateway::find_value_row( $wpdb, '_transient_doing_cron' );
			if ( is_object( $row ) ) {
				$value = $row->option_value;
			}
		}

		return $value;
	}
}
