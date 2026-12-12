<?php
/**
 * My Sites dashboard.
 *
 * @package WordPress
 * @subpackage Multisite
 * @since 3.0.0
 */

require_once __DIR__ . '/admin.php';

if ( ! WP_Load_Functions::is_multisite() ) {
	\wp_die( __( 'Multisite support is not enabled.' ) );
}

if ( ! WP_Capabilities_Functions::current_user_can( 'read' ) ) {
	\wp_die( __( 'Sorry, you are not allowed to access this page.' ) );
}

$action = $_POST['action'] ?? 'splash';
$blogs  = \get_blogs_of_user( $current_user->ID );

$controller = new WP_Admin_My_Sites_Page_Controller(
	check_admin_referer( ... ),
	WP_MS_Site_Functions::get_site( ... ),
	WP_User_Functions::update_user_meta( ... )
);
$updated = $controller->update( $action, $_POST, $current_user );

// Used in the HTML title tag.
$title       = __( 'My Sites' );
$parent_file = 'index.php';

\get_current_screen()->add_help_tab(
	array(
		'id'      => 'overview',
		'title'   => __( 'Overview' ),
		'content' =>
			'<p>' . __( 'This screen shows an individual user all of their sites in this network, and also allows that user to set a primary site. They can use the links under each site to visit either the front end or the dashboard for that site.' ) . '</p>',
	)
);

\get_current_screen()->set_help_sidebar(
	'<p><strong>' . __( 'For more information:' ) . '</strong></p>' .
	'<p>' . __( '<a href="https://codex.wordpress.org/Dashboard_My_Sites_Screen">Documentation on My Sites</a>' ) . '</p>' .
	'<p>' . __( '<a href="https://wordpress.org/support/forums/">Support forums</a>' ) . '</p>'
);

require_once ABSPATH . 'wp-admin/admin-header.php';

$response = WP_Page_Response::for_view(
	ABSPATH . 'views/wp-admin/my-sites.php',
	array(
		'title'   => &$title,
		'updated' => $updated,
		'blogs'   => &$blogs,
	)
);
return $response->finish( __FILE__ );
