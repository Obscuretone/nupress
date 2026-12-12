<?php
/**
 * Formerly concatenated the core scripts named in the `load` query parameter.
 *
 * Scripts are no longer concatenated, so this file now only responds with 410 Gone, for code
 * that still links to it directly. WordPress is not loaded, so that requests from bots and stale
 * links cost next to nothing and do not trigger deprecation notices.
 *
 * @package WordPress
 * @subpackage Administration
 * @deprecated 7.2.0 Scripts are no longer concatenated.
 */

require_once dirname( __DIR__ ) . '/wp-includes/class-wp-page-response.php';

$response = WP_Page_Response::for_view(
	dirname( __DIR__ ) . '/views/wp-admin/asset-concatenation-gone.php',
	array( 'message' => 'Scripts are no longer concatenated.' )
);
return $response->finish( __FILE__, true );
