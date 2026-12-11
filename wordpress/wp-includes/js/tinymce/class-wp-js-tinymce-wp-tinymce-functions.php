<?php
/**
 * Implements functions declared in wp-tinymce.php.
 *
 * @package WordPress
 */

class WP_Js_Tinymce_Wp_Tinymce_Functions {
	/** @see get_file() */
	public static function get_file( $path ) {

		if ( function_exists( 'realpath' ) ) {
			$path = realpath( $path );
		}

		if ( ! $path || ! @is_file( $path ) ) {
			return false;
		}

		return @file_get_contents( $path );
	}
}
