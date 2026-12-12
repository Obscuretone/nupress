<?php
/**
 * Implements functions declared in setup-config.php.
 *
 * @package WordPress
 */

class WP_Admin_Page_Setup_Config_Functions {
	/** @see setup_config_display_header() */
	public static function setup_config_display_header( $body_classes = array() ) {
		$body_classes   = (array) $body_classes;
		$body_classes[] = 'wp-core-ui';
		$body_classes[] = 'admin-color-modern';

		if ( \is_rtl() ) {
			$body_classes[] = 'rtl';
		}

		WP_Page_Response::for_headers( array( 'Content-Type: text/html; charset=utf-8' ) )->send();
		$response = WP_Page_Response::for_view(
			ABSPATH . 'views/wp-admin/setup-config-header.php',
			array( 'body_classes' => $body_classes )
		);
		$response->send();
	}
}
