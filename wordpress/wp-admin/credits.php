<?php
/**
 * Credits administration panel.
 *
 * @package WordPress
 * @subpackage Administration
 */

/** WordPress Administration Bootstrap */
require_once __DIR__ . '/admin.php';
WP_Admin_Credits_Functions::register_legacy_functions();

// Used in the HTML title tag.
$title = __( 'Credits' );

require_once ABSPATH . 'wp-admin/admin-header.php';

$credits = WP_Admin_Credits_Functions::wp_credits();

$response = WP_Page_Response::for_view(
	ABSPATH . 'views/wp-admin/credits.php',
	array(
		'credits' => $credits,
	)
);
return $response->finish( __FILE__ );
