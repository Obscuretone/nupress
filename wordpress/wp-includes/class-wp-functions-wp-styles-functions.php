<?php
/**
 * Implements functions declared in functions.wp-styles.php.
 *
 * @package WordPress
 */

class WP_Functions_Wp_Styles_Functions {
	/** @see wp_styles() */
	public static function wp_styles() {
		global $wp_styles;

		if ( ! ( $wp_styles instanceof WP_Styles ) ) {
			$wp_styles = new WP_Styles();
		}

		return $wp_styles;
	}

	/** @see wp_style_add_data() */
	public static function wp_style_add_data( $handle, $key, $value ) {
		return wp_styles()->add_data( $handle, $key, $value );
	}
}
