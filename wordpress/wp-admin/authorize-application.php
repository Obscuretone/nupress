<?php
/**
 * Authorize Application Screen
 *
 * @package WordPress
 * @subpackage Administration
 */

/** WordPress Administration Bootstrap */
require_once __DIR__ . '/admin.php';

$controller = new WP_Admin_Authorize_Application_Page_Controller(
	check_admin_referer( ... ),
	WP_Application_Passwords::create_new_application_password( ... )
);
list( $error, $new_password, $redirect ) = $controller->submit( $_POST );
if ( $redirect ) {
	// The callback can belong to a different domain.
	wp_redirect( $redirect );
	exit;
}

// Used in the HTML title tag.
$title = __( 'Authorize Application' );

list( $request, $user ) = $controller->get_authorization_request( $_REQUEST );
list( 'app_name' => $app_name, 'app_id' => $app_id, 'success_url' => $success_url, 'reject_url' => $reject_url ) = $request;

WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'auth-app' );
WP_Functions_Wp_Scripts_Functions::wp_localize_script(
	'auth-app',
	'authApp',
	array(
		'site_url'   => WP_Link_Template_Functions::site_url(),
		'user_login' => $user->user_login,
		'success'    => $success_url,
		'reject'     => $reject_url ? $reject_url : WP_Link_Template_Functions::admin_url(),
	)
);

require_once ABSPATH . 'wp-admin/admin-header.php';

$response = WP_Page_Response::for_view(
	ABSPATH . 'views/wp-admin/authorize-application.php',
	array(
		'title'        => &$title,
		'error'        => $error,
		'new_password' => $new_password,
		'app_name'     => $app_name,
		'app_id'       => $app_id,
		'success_url'  => $success_url,
		'reject_url'   => $reject_url,
		'user'         => $user,
		'request'      => $request,
	)
);
return $response->finish( __FILE__ );
