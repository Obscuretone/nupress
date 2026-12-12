<?php
/**
 * Handles requests on the theme installer screen.
 *
 * @package WordPress
 * @subpackage Administration
 */

class WP_Admin_Theme_Install_Page_Controller {
	public function load_favorites(): array {
		$action = 'save_wporg_username_' . WP_User_Functions::get_current_user_id();
		if ( isset( $_GET['_wpnonce'] ) && wp_verify_nonce( WP_Formatting_Functions::wp_unslash( $_GET['_wpnonce'] ), $action ) ) {
			$user = isset( $_GET['user'] ) ? WP_Formatting_Functions::wp_unslash( $_GET['user'] ) : \get_user_option( 'wporg_favorites' );
			WP_User_Functions::update_user_meta( WP_User_Functions::get_current_user_id(), 'wporg_favorites', $user );
		} else {
			$user = \get_user_option( 'wporg_favorites' );
		}

		return array( $action, $user );
	}
}
