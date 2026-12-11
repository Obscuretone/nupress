<?php
/**
 * Implements functions declared in readonly.php.
 *
 * @package WordPress
 */

class WP_Php_Compat_Readonly_Functions {
	/** @see readonly() */
	public static function readonly( $readonly_value, $current = true, $display = true ) {
		WP_Functions_Functions::_deprecated_function( 'readonly', '5.9.0', 'wp_readonly()' );
		return WP_General_Template_Functions::wp_readonly( $readonly_value, $current, $display );
	}

	/** Registers the public functions declared by readonly.php. */
	public static function register_legacy_functions(): void {
		static $registered = false;

		if ( $registered ) {
			return;
		}

		$registered = true;

		/**
		 * Outputs the HTML readonly attribute.
		 *
		 * Compares the first two arguments and if identical marks as readonly.
		 *
		 * This function is deprecated, and cannot be used on PHP >= 8.1.
		 *
		 * @since 4.9.0
		 * @deprecated 5.9.0 Use wp_readonly() introduced in 5.9.0.
		 *
		 * @see wp_readonly()
		 *
		 * @param mixed $readonly_value One of the values to compare.
		 * @param mixed $current        Optional. The other value to compare if not just true.
		 *                              Default true.
		 * @param bool  $display        Optional. Whether to echo or just return the string.
		 *                              Default true.
		 * @return string HTML attribute or empty string.
		 */
		function readonly( $readonly_value, $current = true, $display = true ) {
			return WP_Php_Compat_Readonly_Functions::readonly( $readonly_value, $current, $display );
		}
	}
}
