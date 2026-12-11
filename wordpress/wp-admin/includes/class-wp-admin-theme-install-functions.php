<?php
/**
 * Implements functions declared in theme-install.php.
 *
 * @package WordPress
 */

class WP_Admin_Theme_Install_Functions {
	/** @see display_themes() */
	public static function display_themes() {
		global $wp_list_table;

		if ( ! isset( $wp_list_table ) ) {
			$wp_list_table = _get_list_table( 'WP_Theme_Install_List_Table' );
		}
		$wp_list_table->prepare_items();
		$wp_list_table->display();
	}

	/** @see install_theme_information() */
	public static function install_theme_information() {
		global $wp_list_table;

		$theme = themes_api( 'theme_information', array( 'slug' => wp_unslash( $_REQUEST['theme'] ) ) );

		if ( is_wp_error( $theme ) ) {
			wp_die( $theme );
		}

		iframe_header( __( 'Theme Installation' ) );
		if ( ! isset( $wp_list_table ) ) {
			$wp_list_table = _get_list_table( 'WP_Theme_Install_List_Table' );
		}
		$wp_list_table->theme_installer_single( $theme );
		iframe_footer();
		exit;
	}
}
