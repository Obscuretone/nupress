<?php
/**
 * Contribute administration panel.
 *
 * @package WordPress
 * @subpackage Administration
 */

/** WordPress Administration Bootstrap */
require_once __DIR__ . '/admin.php';

// Used in the HTML title tag.
$title = __( 'Get Involved' );

require_once ABSPATH . 'wp-admin/admin-header.php';

$response = WP_Page_Response::for_view( ABSPATH . 'views/wp-admin/contribute.php', array() );
return $response->finish( __FILE__ );
