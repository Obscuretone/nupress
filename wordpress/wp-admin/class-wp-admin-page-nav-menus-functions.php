<?php
/**
 * Implements functions declared in nav-menus.php.
 *
 * @package WordPress
 */

class WP_Admin_Page_Nav_Menus_Functions {
	/** @see wp_nav_menu_max_depth() */
	public static function wp_nav_menu_max_depth( &$_wp_nav_menu_max_depth, $classes ) {
		return "$classes menu-max-depth-$_wp_nav_menu_max_depth";
	}
}
