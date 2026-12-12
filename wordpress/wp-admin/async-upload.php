<?php
/**
 * Server-side file upload handler from wp-plupload or other asynchronous upload methods.
 *
 * @package WordPress
 * @subpackage Administration
 */

if ( isset( $_REQUEST['action'] ) && 'upload-attachment' === $_REQUEST['action'] ) {
	define( 'DOING_AJAX', true );
}

if ( ! defined( 'WP_ADMIN' ) ) {
	define( 'WP_ADMIN', true );
}

/** Load WordPress Bootstrap */
require_once dirname( __DIR__ ) . '/wp-load.php';

require_once ABSPATH . 'wp-admin/admin.php';

WP_Page_Response::for_headers( array( 'Content-Type: text/plain; charset=' . \get_option( 'blog_charset' ) ) )->send();

if ( isset( $_REQUEST['action'] ) && 'upload-attachment' === $_REQUEST['action'] ) {
	WP_Admin_Ajax_Actions_Functions::register_legacy_functions();

	WP_Functions_Functions::send_nosniff_header();
	WP_Functions_Functions::nocache_headers();

	\wp_ajax_upload_attachment();
	die( '0' );
}

$controller = new WP_Admin_Async_Upload_Page_Controller(
	$_REQUEST,
	$_FILES,
	WP_Capabilities_Functions::current_user_can( ... ),
	\get_post( ... ),
	check_admin_referer( ... ),
	\media_handle_upload( ... )
);
$response = $controller( $post );
return $response->finish( __FILE__ );
