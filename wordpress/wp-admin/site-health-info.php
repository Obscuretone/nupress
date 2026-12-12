<?php
/**
 * Tools Administration Screen.
 *
 * @package WordPress
 * @subpackage Administration
 */

// Don't load directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_Debug_Data' ) ) {
	class_exists( 'WP_Debug_Data' );
}
if ( ! class_exists( 'WP_Site_Health' ) ) {
	class_exists( 'WP_Site_Health' );
}

$health_check_site_status = WP_Site_Health::get_instance();

WP_Debug_Data::check_for_updates();

$response = WP_Page_Response::for_view(
	ABSPATH . 'views/wp-admin/site-health-info.php',
	array( 'info' => WP_Debug_Data::debug_data() )
);
$response->send();
