<?php
/**
 * Multisite delete site panel.
 *
 * @package WordPress
 * @subpackage Multisite
 * @since 3.0.0
 */

require_once __DIR__ . '/admin.php';

if ( ! WP_Load_Functions::is_multisite() ) {
	\wp_die( __( 'Multisite support is not enabled.' ) );
}

if ( ! WP_Capabilities_Functions::current_user_can( 'delete_site' ) ) {
	\wp_die( __( 'Sorry, you are not allowed to delete this site.' ) );
}

$controller = new WP_Admin_MS_Delete_Site_Page_Controller(
	WP_Admin_MS_Functions::wpmu_delete_blog( ... ),
	check_admin_referer( ... )
);
$controller->confirm_deletion( $_GET );

$blog = WP_MS_Site_Functions::get_site();
$user = wp_get_current_user();

// Used in the HTML title tag.
$title       = __( 'Delete Site' );
$parent_file = 'tools.php';

require_once ABSPATH . 'wp-admin/admin-header.php';

$confirmation_requested = $controller->request_confirmation( $_POST, $user );

$response = WP_Page_Response::for_view(
	ABSPATH . 'views/wp-admin/ms-delete-site.php',
	array(
		'title'                  => $title,
		'confirmation_requested' => $confirmation_requested,
		'network_name'           => \get_network()->site_name,
		'site_address'           => $blog->domain . $blog->path,
	)
);
return $response->finish( __FILE__ );
