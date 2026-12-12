<?php
/**
 * Handle Trackbacks and Pingbacks Sent to WordPress
 *
 * @since 0.71
 *
 * @package WordPress
 * @subpackage Trackbacks
 */

if ( empty( $wp ) ) {
	require_once __DIR__ . '/wp-load.php';
	\wp( array( 'tb' => '1' ) );
}

// Always run as an unauthenticated user.
wp_set_current_user( 0 );

/**
 * Response to a trackback.
 *
 * Responds with an error or success XML message.
 *
 * @since 0.71
 *
 * @param int|bool $error         Whether there was an error.
 *                                Default 0. Accepts 0 or 1, true or false.
 * @param string   $error_message Error message if an error occurred. Default empty string.
 * @return void Never returns if `$error` is truthy, as the function dies after
 *              sending the error response.
 * @phpstan-return ( $error is 0|false ? void : never )
 */
function trackback_response( $error = 0, $error_message = '' ) {
	return WP_Page_Wp_Trackback_Functions::trackback_response( $error, $error_message );
}

/** @global wpdb $wpdb WordPress database abstraction object. */
global $wpdb, $posts;

$controller = new WP_Trackback_Page_Controller(
	$_GET,
	$_POST,
	$_SERVER['REQUEST_URI'],
	WP_Page_Wp_Trackback_Functions::trackback_response( ... )
);
$controller( $wpdb, $posts, $post_id );
