<?php
/**
 * Multisite users administration panel.
 *
 * @package WordPress
 * @subpackage Multisite
 * @since 3.0.0
 */

/** Load WordPress Administration Bootstrap */
require_once __DIR__ . '/admin.php';

if ( ! WP_Capabilities_Functions::current_user_can( 'manage_network_users' ) ) {
	\wp_die( __( 'Sorry, you are not allowed to access this page.' ), 403 );
}

if ( isset( $_GET['action'] ) ) {
	/** This action is documented in wp-admin/network/edit.php */
	do_action( 'wpmuadminedit' );

	$controller = new WP_Admin_Network_Users_Page_Controller(
		check_admin_referer( ... ),
		WP_Capabilities_Functions::current_user_can( ... ),
		WP_User_Deletion_Transaction::delete_network_users( ... )
	);

	$result = null;
	switch ( $_GET['action'] ) {
		case 'deleteuser':
			$result = $controller->single_delete_confirmation( $_GET, $_POST );
			break;

		case 'allusers':
			$result = $controller->bulk_action( $_POST, $_REQUEST );
			break;

		case 'dodelete':
			wp_redirect( $controller->delete( $_POST ) );
			exit;
	}
	if ( isset( $result ) ) {
		if ( $result instanceof WP_Page_Response ) {
			// Used in the HTML title tag.
			$title       = __( 'Users' );
			$parent_file = 'users.php';

			require_once ABSPATH . 'wp-admin/admin-header.php';
			global $hook_suffix;
			return WP_Admin_Template_Functions::with_admin_footer( $result, $hook_suffix )->finish( __FILE__, true );
		} elseif ( $result['safe'] ) {
			wp_safe_redirect( $result['location'] );
		} else {
			wp_redirect( $result['location'] );
		}
		exit;
	}
}

$wp_list_table = \_get_list_table( 'WP_MS_Users_List_Table' );
$pagenum       = $wp_list_table->get_pagenum();
$wp_list_table->prepare_items();
$total_pages = $wp_list_table->get_pagination_arg( 'total_pages' );

if ( $pagenum > $total_pages && $total_pages > 0 ) {
	wp_redirect( \add_query_arg( 'paged', $total_pages ) );
	exit;
}

// Used in the HTML title tag.
$title       = __( 'Users' );
$parent_file = 'users.php';

WP_Admin_Screen_Functions::add_screen_option( 'per_page' );

\get_current_screen()->add_help_tab(
	array(
		'id'      => 'overview',
		'title'   => __( 'Overview' ),
		'content' =>
			'<p>' . __( 'This table shows all users across the network and the sites to which they are assigned.' ) . '</p>' .
			'<p>' . __( 'Hover over any user on the list to make the edit links appear. The Edit link on the left will take you to their Edit User profile page; the Edit link on the right by any site name goes to an Edit Site screen for that site.' ) . '</p>' .
			'<p>' . __( 'You can also go to the user&#8217;s profile page by clicking on the individual username.' ) . '</p>' .
			'<p>' . __( 'You can sort the table by clicking on any of the table headings.' ) . '</p>' .
			'<p>' . __( 'The bulk action will permanently delete selected users, or mark/unmark those selected as spam. Spam users will have posts removed and will be unable to sign up again with the same email addresses.' ) . '</p>' .
			'<p>' . __( 'You can make an existing user an additional super admin by going to the Edit User profile page and checking the box to grant that privilege.' ) . '</p>',
	)
);

\get_current_screen()->set_help_sidebar(
	'<p><strong>' . __( 'For more information:' ) . '</strong></p>' .
	'<p>' . __( '<a href="https://codex.wordpress.org/Network_Admin_Users_Screen">Documentation on Network Users</a>' ) . '</p>' .
	'<p>' . __( '<a href="https://wordpress.org/support/forum/multisite/">Support forums</a>' ) . '</p>'
);

\get_current_screen()->set_screen_reader_content(
	array(
		'heading_views'      => __( 'Filter users list' ),
		'heading_pagination' => __( 'Users list navigation' ),
		'heading_list'       => __( 'Users list' ),
	)
);

require_once ABSPATH . 'wp-admin/admin-header.php';

if ( isset( $_REQUEST['updated'] ) && 'true' === $_REQUEST['updated'] && ! empty( $_REQUEST['action'] ) ) {
	$message = '';
	switch ( $_REQUEST['action'] ) {
		case 'delete':
			$message = __( 'User deleted.' );
			break;
		case 'all_spam':
			$message = __( 'Users marked as spam.' );
			break;
		case 'all_notspam':
			$message = __( 'Users removed from spam.' );
			break;
		case 'all_delete':
			$message = __( 'Users deleted.' );
			break;
		case 'add':
			$message = __( 'User added.' );
			break;
	}

	WP_Functions_Functions::wp_admin_notice(
		$message,
		array(
			'type'        => 'success',
			'dismissible' => true,
			'id'          => 'message',
		)
	);
}

if ( isset( $_REQUEST['error'] ) && 'missing_reassign' === $_REQUEST['error'] ) {
	WP_Functions_Functions::wp_admin_notice(
		__( 'No users were deleted because no user was selected for content reassignment.' ),
		array(
			'type'        => 'error',
			'dismissible' => true,
			'id'          => 'message',
		)
	);
}

$response = WP_Page_Response::for_view(
	ABSPATH . 'views/wp-admin/network/users.php',
	array(
		'can_create_users' => WP_Capabilities_Functions::current_user_can( 'create_users' ),
		'usersearch'       => $usersearch,
		'wp_list_table'    => $wp_list_table,
	)
);
return $response->finish( __FILE__ );
