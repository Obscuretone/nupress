<?php
/**
 * Implements functions declared in wp-trackback.php.
 *
 * @package WordPress
 */

class WP_Page_Wp_Trackback_Functions {
	/** @see trackback_response() */
	public static function trackback_response( $error = 0, $error_message = '' ) {
		WP_Page_Response::for_headers( array( 'Content-Type: text/xml; charset=' . \get_option( 'blog_charset' ) ) )->send();

		WP_Page_Response::for_view(
			ABSPATH . 'views/wp-trackback.php',
			array( 'error' => (bool) $error, 'error_message' => $error_message )
		)->send();

		if ( $error ) {
			die();
		}
	}
}
