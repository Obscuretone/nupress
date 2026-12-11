<?php
/**
 * Implements functions declared in menu.php.
 *
 * @package WordPress
 */

class WP_Admin_Page_Menu_Functions {
	/** @see _add_themes_utility_last() */
	public static function _add_themes_utility_last() {
		WP_Admin_Plugin_Functions::add_submenu_page(
			WP_Theme_Functions::wp_is_block_theme() ? 'tools.php' : 'themes.php',
			__( 'Theme File Editor' ),
			__( 'Theme File Editor' ),
			'edit_themes',
			'theme-editor.php'
		);
	}

	/** @see _add_plugin_file_editor_to_tools() */
	public static function _add_plugin_file_editor_to_tools() {
		if ( ! WP_Theme_Functions::wp_is_block_theme() ) {
			return;
		}
		WP_Admin_Plugin_Functions::add_submenu_page(
			'tools.php',
			__( 'Plugin File Editor' ),
			__( 'Plugin File Editor' ),
			'edit_plugins',
			'plugin-editor.php'
		);
	}
}
