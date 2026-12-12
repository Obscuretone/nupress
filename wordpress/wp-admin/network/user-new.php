<?php
/**
 * Add User network administration panel.
 *
 * @package WordPress
 * @subpackage Multisite
 * @since 3.1.0
 */

/** Load WordPress Administration Bootstrap */
require_once __DIR__ . '/admin.php';

if ( ! WP_Capabilities_Functions::current_user_can( 'create_users' ) ) {
	\wp_die( __( 'Sorry, you are not allowed to add users to this network.' ) );
}

\get_current_screen()->add_help_tab(
	array(
		'id'      => 'overview',
		'title'   => __( 'Overview' ),
		'content' =>
			'<p>' . __( 'Add User will set up a new user account on the network and send that person an email with username and password.' ) . '</p>' .
			'<p>' . __( 'Users who are signed up to the network without a site are added as subscribers to the main or primary dashboard site, giving them profile pages to manage their accounts. These users will only see Dashboard and My Sites in the main navigation until a site is created for them.' ) . '</p>',
	)
);

\get_current_screen()->set_help_sidebar(
	'<p><strong>' . __( 'For more information:' ) . '</strong></p>' .
	'<p>' . __( '<a href="https://codex.wordpress.org/Network_Admin_Users_Screen">Documentation on Network Users</a>' ) . '</p>' .
	'<p>' . __( '<a href="https://wordpress.org/support/forum/multisite/">Support forums</a>' ) . '</p>'
);

if ( isset( $_REQUEST['action'] ) && 'add-user' === $_REQUEST['action'] ) {
	$controller = new WP_Admin_Network_User_New_Page_Controller(
		check_admin_referer( ... ),
		\wpmu_validate_user_signup( ... )
	);
	$redirect = $controller->create( $_POST, $add_user_errors );
	if ( null !== $redirect ) {
		wp_redirect( $redirect );
		exit;
	}
}

$message = '';
if ( isset( $_GET['update'] ) ) {
	if ( 'added' === $_GET['update'] ) {
		$edit_link = '';
		if ( isset( $_GET['user_id'] ) ) {
			$user_id_new = WP_Load_Functions::absint( $_GET['user_id'] );
			if ( $user_id_new ) {
				$edit_link = WP_Formatting_Functions::esc_url( \add_query_arg( 'wp_http_referer', urlencode( WP_Formatting_Functions::wp_unslash( $_SERVER['REQUEST_URI'] ) ), WP_Link_Template_Functions::get_edit_user_link( $user_id_new ) ) );
			}
		}

		$message = __( 'User added.' );

		if ( $edit_link ) {
			$message .= sprintf( ' <a href="%s">%s</a>', $edit_link, __( 'Edit user' ) );
		}
	}
}

// Used in the HTML title tag.
$title       = __( 'Add User' );
$parent_file = 'users.php';

require_once ABSPATH . 'wp-admin/admin-header.php';

$response = WP_Page_Response::for_view(
	ABSPATH . 'views/wp-admin/network/user-new.php',
	array(
		'message'         => $message,
		'add_user_errors' => $add_user_errors ?? null,
	)
);
return $response->finish( __FILE__ );
