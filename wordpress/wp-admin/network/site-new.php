<?php
/**
 * Add Site Administration Screen
 *
 * @package WordPress
 * @subpackage Multisite
 * @since 3.1.0
 */

/** Load WordPress Administration Bootstrap */
require_once __DIR__ . '/admin.php';

/** WordPress Translation Installation API */
WP_Admin_Translation_Install_Functions::register_legacy_functions();

if ( ! WP_Capabilities_Functions::current_user_can( 'create_sites' ) ) {
	\wp_die( __( 'Sorry, you are not allowed to add sites to this network.' ) );
}

\get_current_screen()->add_help_tab(
	array(
		'id'      => 'overview',
		'title'   => __( 'Overview' ),
		'content' =>
			'<p>' . __( 'This screen is for Super Admins to add new sites to the network. This is not affected by the registration settings.' ) . '</p>' .
			'<p>' . __( 'If the admin email for the new site does not exist in the database, a new user will also be created.' ) . '</p>',
	)
);

\get_current_screen()->set_help_sidebar(
	'<p><strong>' . __( 'For more information:' ) . '</strong></p>' .
	'<p>' . __( '<a href="https://developer.wordpress.org/advanced-administration/multisite/admin/#network-admin-sites-screen">Documentation on Site Management</a>' ) . '</p>' .
	'<p>' . __( '<a href="https://wordpress.org/support/forum/multisite/">Support forums</a>' ) . '</p>'
);

$controller = new WP_Admin_Network_Site_New_Page_Controller(
	$_POST,
	check_admin_referer( ... ),
	WP_MS_Functions_Functions::wpmu_create_blog( ... )
);
if ( isset( $_REQUEST['action'] ) && 'add-site' === $_REQUEST['action'] ) {
	global $wpdb;

	$redirect = $controller->create( $wpdb );
	if ( null !== $redirect ) {
		wp_redirect( $redirect );
		exit;
	}
}

$messages = $controller->messages( $_GET );

// Used in the HTML title tag.
$title       = __( 'Add Site' );
$parent_file = 'sites.php';

WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'user-suggest' );

require_once ABSPATH . 'wp-admin/admin-header.php';

$response = WP_Page_Response::for_view(
	ABSPATH . 'views/wp-admin/network/site-new.php',
	array( 'messages' => $messages )
);
return $response->finish( __FILE__ );
