<?php
/**
 * Privacy administration panel.
 *
 * @package WordPress
 * @subpackage Administration
 */

/** WordPress Administration Bootstrap */
require_once __DIR__ . '/admin.php';

// Used in the HTML title tag.
$title = __( 'Privacy' );

require_once ABSPATH . 'wp-admin/admin-header.php';

$response = WP_Page_Response::for_view( ABSPATH . 'views/wp-admin/privacy.php', array() );
return $response->finish( __FILE__ );
