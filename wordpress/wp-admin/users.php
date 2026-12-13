<?php
/**
 * User administration panel
 *
 * @package WordPress
 * @subpackage Administration
 * @since 1.0.0
 */

/** WordPress Administration Bootstrap */
require_once __DIR__ . '/admin.php';

/**
 * @global WP_User    $current_user The current user, set during authentication.
 * @global WP_Roles   $wp_roles     The roles object.
 * @global wpdb       $wpdb         WordPress database abstraction object.
 * @global string     $usersearch   User search query, set by WP_Users_List_Table.
 * @global int        $blog_id      The current site (blog) ID on multisite.
 */
global $current_user, $wp_roles, $wpdb, $usersearch, $blog_id;

if ( ! WP_Capabilities_Functions::current_user_can( 'list_users' ) ) {
	\wp_die(
		'<h1>' . __( 'You need a higher level of permission.' ) . '</h1>' .
		'<p>' . __( 'Sorry, you are not allowed to list users.' ) . '</p>',
		403
	);
}

$wp_list_table = \_get_list_table( 'WP_Users_List_Table' );
$pagenum       = $wp_list_table->get_pagenum();

// Used in the HTML title tag.
$title       = __( 'Users' );
$parent_file = 'users.php';

WP_Admin_Screen_Functions::add_screen_option( 'per_page' );

// Contextual help - choose Help on the top right of admin panel to preview this.
\get_current_screen()->add_help_tab(
	array(
		'id'      => 'overview',
		'title'   => __( 'Overview' ),
		'content' => '<p>' . __( 'This screen lists all the existing users for your site. Each user has one of five defined roles as set by the site admin: Site Administrator, Editor, Author, Contributor, or Subscriber. Users with roles other than Administrator will see fewer options in the dashboard navigation when they are logged in, based on their role.' ) . '</p>' .
		'<p>' . __( 'To add a new user for your site, click the Add User button at the top of the screen or Add User in the Users menu section.' ) . '</p>',
	)
);

\get_current_screen()->add_help_tab(
	array(
		'id'      => 'screen-content',
		'title'   => __( 'Screen Content' ),
		'content' => '<p>' . __( 'You can customize the display of this screen in a number of ways:' ) . '</p>' .
						'<ul>' .
						'<li>' . __( 'You can hide/display columns based on your needs and decide how many users to list per screen using the Screen Options tab.' ) . '</li>' .
						'<li>' . __( 'You can filter the list of users by User Role using the text links above the users list to show All, Administrator, Editor, Author, Contributor, or Subscriber. The default view is to show all users. Unused User Roles are not listed.' ) . '</li>' .
						'<li>' . __( 'You can view all posts made by a user by clicking on the number under the Posts column.' ) . '</li>' .
						'</ul>',
	)
);

$help = '<p>' . __( 'Hovering over a row in the users list will display action links that allow you to manage users. You can perform the following actions:' ) . '</p>' .
	'<ul>' .
	'<li>' . __( '<strong>Edit</strong> takes you to the editable profile screen for that user. You can also reach that screen by clicking on the username.' ) . '</li>';

if ( WP_Load_Functions::is_multisite() ) {
	$help .= '<li>' . __( '<strong>Remove</strong> allows you to remove a user from your site. It does not delete their content. You can also remove multiple users at once by using bulk actions.' ) . '</li>';
} else {
	$help .= '<li>' . __( '<strong>Delete</strong> brings you to the Delete Users screen for confirmation, where you can permanently remove a user from your site and delete their content. You can also delete multiple users at once by using bulk actions.' ) . '</li>';
}

$help .= '<li>' . __( '<strong>View</strong> takes you to a public author archive which lists all the posts published by the user.' ) . '</li>';

if ( WP_Capabilities_Functions::current_user_can( 'edit_users' ) ) {
	$help .= '<li>' . __( '<strong>Send password reset</strong> sends the user an email with a link to set a new password.' ) . '</li>';
}

$help .= '</ul>';

\get_current_screen()->add_help_tab(
	array(
		'id'      => 'action-links',
		'title'   => __( 'Available Actions' ),
		'content' => $help,
	)
);
unset( $help );

\get_current_screen()->set_help_sidebar(
	'<p><strong>' . __( 'For more information:' ) . '</strong></p>' .
	'<p>' . __( '<a href="https://wordpress.org/documentation/article/users-screen/">Documentation on Managing Users</a>' ) . '</p>' .
	'<p>' . __( '<a href="https://wordpress.org/documentation/article/roles-and-capabilities/">Descriptions of Roles and Capabilities</a>' ) . '</p>' .
	'<p>' . __( '<a href="https://wordpress.org/support/forums/">Support forums</a>' ) . '</p>'
);

\get_current_screen()->set_screen_reader_content(
	array(
		'heading_views'      => __( 'Filter users list' ),
		'heading_pagination' => __( 'Users list navigation' ),
		'heading_list'       => __( 'Users list' ),
	)
);

if ( empty( $_REQUEST ) ) {
	$redirect = '';
	$referer  = '<input type="hidden" name="wp_http_referer" value="' . WP_Formatting_Functions::esc_attr( WP_Formatting_Functions::wp_unslash( $_SERVER['REQUEST_URI'] ) ) . '" />';
} elseif ( isset( $_REQUEST['wp_http_referer'] ) ) {
	$redirect = WP_Functions_Functions::remove_query_arg( array( 'wp_http_referer', 'updated', 'delete_count' ), WP_Formatting_Functions::wp_unslash( $_REQUEST['wp_http_referer'] ) );
	$referer  = '<input type="hidden" name="wp_http_referer" value="' . WP_Formatting_Functions::esc_attr( $redirect ) . '" />';
} else {
	$redirect = 'users.php';
	$referer  = '';
}

$update = '';

$controller = WP_Page_Controller_Factories::for_page( __FILE__, 'admin-users', $_lab_page_factory ?? null )();

switch ( $wp_list_table->current_action() ) {

	/* Bulk Dropdown menu Role changes */
	case 'promote':
		wp_redirect( $controller->promote( $_REQUEST, $redirect, $update, $current_user, $wp_roles ) );
		exit;

	case 'dodelete':
		wp_redirect( $controller->delete_users( $_REQUEST, $redirect, $current_user ) );
		exit;

	case 'resetpassword':
		wp_redirect( $controller->reset_passwords( $_REQUEST, $redirect, $update, $errors, $current_user ) );
		exit;

	case 'delete':
		$selection = $controller->select_for_delete( $_REQUEST, $errors, $current_user );
		if ( null === $selection ) {
			wp_redirect( $redirect );
			exit;
		}
		list( $user_ids, $all_user_ids ) = $selection;

		require_once ABSPATH . 'wp-admin/admin-header.php';
		$response = WP_Page_Response::for_view(
			ABSPATH . 'views/wp-admin/users-confirm-delete.php',
			array(
				'referer'      => &$referer,
				'all_user_ids' => &$all_user_ids,
				'user_ids'     => &$user_ids,
				'current_user' => &$current_user,
				'wpdb'         => &$wpdb,
			)
		);
		global $hook_suffix;
		return WP_Admin_Template_Functions::with_admin_footer( $response, $hook_suffix )->finish( __FILE__ );

	case 'doremove':
		wp_redirect( $controller->remove_users( $_REQUEST, $redirect, $update, $blog_id ) );
		exit;

	case 'remove':
		$selection = $controller->select_for_remove( $_REQUEST, $error );
		if ( null === $selection ) {
			wp_redirect( $redirect );
			exit;
		}
		$user_ids = $selection;

		require_once ABSPATH . 'wp-admin/admin-header.php';
		$response = WP_Page_Response::for_view(
			ABSPATH . 'views/wp-admin/users-confirm-remove.php',
			array(
				'referer'  => &$referer,
				'user_ids' => &$user_ids,
			)
		);
		global $hook_suffix;
		return WP_Admin_Template_Functions::with_admin_footer( $response, $hook_suffix )->finish( __FILE__ );

	default:
		if ( ! empty( $_GET['_wp_http_referer'] ) ) {
			wp_redirect( WP_Functions_Functions::remove_query_arg( array( '_wp_http_referer', '_wpnonce' ), WP_Formatting_Functions::wp_unslash( $_SERVER['REQUEST_URI'] ) ) );
			exit;
		}

		if ( $wp_list_table->current_action() && ! empty( $_REQUEST['users'] ) ) {
			$screen   = \get_current_screen()->id;
			$sendback = \wp_get_referer();
			$user_ids = array_map( 'intval', (array) $_REQUEST['users'] );

			/** This action is documented in wp-admin/edit.php */
			$sendback = apply_filters( "handle_bulk_actions-{$screen}", $sendback, $wp_list_table->current_action(), $user_ids ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores

			wp_safe_redirect( $sendback );
			exit;
		}

		$wp_list_table->prepare_items();
		$total_pages = $wp_list_table->get_pagination_arg( 'total_pages' );

		if ( $pagenum > $total_pages && $total_pages > 0 ) {
			wp_redirect( \add_query_arg( 'paged', $total_pages ) );
			exit;
		}

		require_once ABSPATH . 'wp-admin/admin-header.php';

		$messages = array();
		if ( isset( $_GET['update'] ) ) :
			$delete_count = isset( $_GET['delete_count'] ) ? (int) $_GET['delete_count'] : 0;

			switch ( $_GET['update'] ) {
				case 'del':
				case 'del_many':
					if ( 1 === $delete_count ) {
						$message = __( 'User deleted.' );
					} else {
						/* translators: %s: Number of users. */
						$message = _n( '%s user deleted.', '%s users deleted.', $delete_count );
					}
					$message    = sprintf( $message, \number_format_i18n( $delete_count ) );
					$messages[] = WP_Functions_Functions::wp_get_admin_notice(
						$message,
						array(
							'id'                 => 'message',
							'additional_classes' => array( 'updated' ),
							'dismissible'        => true,
						)
					);
					break;
				case 'add':
					$message = __( 'New user created.' );
					$user_id = $_GET['id'] ?? false;
					if ( $user_id && WP_Capabilities_Functions::current_user_can( 'edit_user', $user_id ) ) {
						$message .= sprintf(
							' <a href="%1$s">%2$s</a>',
							WP_Formatting_Functions::esc_url(
								\add_query_arg(
									'wp_http_referer',
									urlencode( WP_Formatting_Functions::wp_unslash( $_SERVER['REQUEST_URI'] ) ),
									WP_Link_Template_Functions::self_admin_url( 'user-edit.php?user_id=' . $user_id )
								)
							),
							__( 'Edit user' )
						);
					}

					$messages[] = WP_Functions_Functions::wp_get_admin_notice(
						$message,
						array(
							'id'                 => 'message',
							'additional_classes' => array( 'updated' ),
							'dismissible'        => true,
						)
					);
					break;
				case 'resetpassword':
					$reset_count = isset( $_GET['reset_count'] ) ? (int) $_GET['reset_count'] : 0;
					if ( 1 === $reset_count ) {
						$message = __( 'Password reset link sent.' );
					} else {
						/* translators: %s: Number of users. */
						$message = _n( 'Password reset links sent to %s user.', 'Password reset links sent to %s users.', $reset_count );
					}
					$message    = sprintf( $message, \number_format_i18n( $reset_count ) );
					$messages[] = WP_Functions_Functions::wp_get_admin_notice(
						$message,
						array(
							'id'                 => 'message',
							'additional_classes' => array( 'updated' ),
							'dismissible'        => true,
						)
					);
					break;
				case 'promote':
					$messages[] = WP_Functions_Functions::wp_get_admin_notice(
						__( 'Changed roles.' ),
						array(
							'id'                 => 'message',
							'additional_classes' => array( 'updated' ),
							'dismissible'        => true,
						)
					);
					break;
				case 'err_admin_role':
					$messages[] = WP_Functions_Functions::wp_get_admin_notice(
						__( 'You cannot change your own role to one that does not allow managing other users. Your role was not changed.' ),
						array(
							'id'                 => 'message',
							'additional_classes' => array( 'error' ),
							'dismissible'        => true,
						)
					);
					if ( $delete_count > 0 ) {
						$messages[] = WP_Functions_Functions::wp_get_admin_notice(
							__( 'Other user roles have been changed.' ),
							array(
								'id'                 => 'message',
								'additional_classes' => array( 'updated' ),
								'dismissible'        => true,
							)
						);
					}
					break;
				case 'err_admin_del':
					$messages[] = WP_Functions_Functions::wp_get_admin_notice(
						__( 'You cannot delete the current user.' ),
						array(
							'id'                 => 'message',
							'additional_classes' => array( 'error' ),
							'dismissible'        => true,
						)
					);
					if ( $delete_count > 0 ) {
						$messages[] = WP_Functions_Functions::wp_get_admin_notice(
							__( 'Other users have been deleted.' ),
							array(
								'id'                 => 'message',
								'additional_classes' => array( 'updated' ),
								'dismissible'        => true,
							)
						);
					}
					break;
				case 'err_missing_reassign':
					$messages[] = WP_Functions_Functions::wp_get_admin_notice(
						__( 'Users could not be deleted because no user was selected for content reassignment.' ),
						array(
							'id'                 => 'message',
							'additional_classes' => array( 'error' ),
							'dismissible'        => true,
						)
					);
					if ( $delete_count > 0 ) {
						$messages[] = WP_Functions_Functions::wp_get_admin_notice(
							__( 'Other users have been deleted.' ),
							array(
								'id'                 => 'message',
								'additional_classes' => array( 'updated' ),
								'dismissible'        => true,
							)
						);
					}
					break;
				case 'remove':
					$messages[] = WP_Functions_Functions::wp_get_admin_notice(
						__( 'User removed from this site.' ),
						array(
							'id'                 => 'message',
							'additional_classes' => array( 'updated', 'fade' ),
							'dismissible'        => true,
						)
					);
					break;
				case 'err_admin_remove':
					$messages[] = WP_Functions_Functions::wp_get_admin_notice(
						__( 'You cannot remove the current user.' ),
						array(
							'id'                 => 'message',
							'additional_classes' => array( 'error' ),
							'dismissible'        => true,
						)
					);
					$messages[] = WP_Functions_Functions::wp_get_admin_notice(
						__( 'Other users have been removed.' ),
						array(
							'id'                 => 'message',
							'additional_classes' => array( 'updated', 'fade' ),
							'dismissible'        => true,
						)
					);
					break;
			}
		endif;

		$response = WP_Page_Response::for_view(
			ABSPATH . 'views/wp-admin/users.php',
			array(
				'title'         => &$title,
				'errors'        => $errors ?? null,
				'messages'      => $messages,
				'usersearch'    => $usersearch,
				'wp_list_table' => $wp_list_table,
				'role_filter'   => $_REQUEST['role'] ?? '',
			)
		);
		global $hook_suffix;
		return WP_Admin_Template_Functions::with_admin_footer( $response, $hook_suffix )->finish( __FILE__ );

} // End of the $doaction switch.

require_once ABSPATH . 'wp-admin/admin-footer.php';
