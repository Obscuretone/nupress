<?php
/**
 * Implements functions declared in render-submenu-icon.php.
 *
 * @package WordPress
 */

class WP_Blocks_Navigation_Link_Shared_Render_Submenu_Icon_Functions {
	/** @see block_core_shared_navigation_render_submenu_icon() */
	public static function block_core_shared_navigation_render_submenu_icon() {
		return '<svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 12 12" fill="none" aria-hidden="true" focusable="false"><path d="M1.50002 4L6.00002 8L10.5 4" stroke-width="1.5"></path></svg>';
	}

	/** Registers the public functions declared by render-submenu-icon.php. */
	public static function register_legacy_functions(): void {
		static $registered = false;

		if ( $registered ) {
			return;
		}

		$registered = true;

		/**
		 * Returns the submenu SVG chevron icon.
		 *
		 * @since 5.9.0
		 *
		 * @return string
		 */
		function block_core_shared_navigation_render_submenu_icon() {
			return WP_Blocks_Navigation_Link_Shared_Render_Submenu_Icon_Functions::block_core_shared_navigation_render_submenu_icon();
		}
	}
}
