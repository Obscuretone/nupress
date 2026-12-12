<?php
/**
 * WordPress Administration Template Footer
 *
 * @package WordPress
 * @subpackage Administration
 */

// Don't load directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @global string $hook_suffix
 */
global $hook_suffix;

$response = WP_Page_Response::for_view(
	ABSPATH . 'views/wp-admin/admin-footer.php',
	array( 'hook_suffix' => &$hook_suffix )
);
$response->send();
