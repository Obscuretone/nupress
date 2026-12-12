<?php
/**
 * Handles Comment Post to WordPress and prevents duplicate comment posting.
 *
 * @package WordPress
 */

if ( 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
	$protocol = $_SERVER['SERVER_PROTOCOL'];
	if ( ! in_array( $protocol, array( 'HTTP/1.1', 'HTTP/2', 'HTTP/2.0', 'HTTP/3' ), true ) ) {
		$protocol = 'HTTP/1.0';
	}

	require_once __DIR__ . '/wp-includes/class-wp-page-response.php';
	WP_Page_Response::for_headers(
		array(
			'Allow: POST',
			"$protocol 405 Method Not Allowed",
			'Content-Type: text/plain',
		)
	)->send();
	exit;
}

/** Sets up the WordPress Environment. */
require __DIR__ . '/wp-load.php';

WP_Functions_Functions::nocache_headers();

$controller = new WP_Comments_Post_Page_Controller(
	$_POST,
	WP_Comment_Functions::wp_handle_comment_submission( ... ),
	wp_get_current_user( ... )
);
$result = $controller( $comment, $user, $cookies_consent );
if ( null !== $result ) {
	wp_safe_redirect( $result['location'] );
}
exit;
