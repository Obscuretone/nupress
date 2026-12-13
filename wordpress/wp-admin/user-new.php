<?php
/**
 * New User Administration Screen.
 *
 * @package WordPress
 * @subpackage Administration
 */

/** WordPress Administration Bootstrap */
require_once __DIR__ . '/admin.php';

/**
 * @global wpdb $wpdb    WordPress database abstraction object.
 * @global int  $blog_id The current site (blog) ID on multisite.
 */
global $wpdb, $blog_id;

if ( WP_Load_Functions::is_multisite() ) {
	if ( ! WP_Capabilities_Functions::current_user_can( 'create_users' ) && ! WP_Capabilities_Functions::current_user_can( 'promote_users' ) ) {
		\wp_die(
			'<h1>' . __( 'You need a higher level of permission.' ) . '</h1>' .
			'<p>' . __( 'Sorry, you are not allowed to add users to this network.' ) . '</p>',
			403
		);
	}
} elseif ( ! WP_Capabilities_Functions::current_user_can( 'create_users' ) ) {
	\wp_die(
		'<h1>' . __( 'You need a higher level of permission.' ) . '</h1>' .
		'<p>' . __( 'Sorry, you are not allowed to create users.' ) . '</p>',
		403
	);
}

if ( WP_Load_Functions::is_multisite() ) {
	\add_filter( 'wpmu_signup_user_notification_email', 'admin_created_user_email' );
}

$controller = WP_Page_Controller_Factories::for_page( __FILE__, 'admin-user-new', $_lab_page_factory ?? null )();
if ( isset( $_REQUEST['action'] ) && 'adduser' === $_REQUEST['action'] ) {
	wp_redirect( $controller->add_existing( $_REQUEST, $_POST, $blog_id ) );
	exit;
} elseif ( isset( $_REQUEST['action'] ) && 'createuser' === $_REQUEST['action'] ) {
	$redirect = $controller->create( $_REQUEST, $_POST, $wpdb, $add_user_errors );
	if ( null !== $redirect ) {
		wp_redirect( $redirect );
		exit;
	}
}

// Used in the HTML title tag.
$title       = __( 'Add User' );
$parent_file = 'users.php';

$do_both = false;
if ( WP_Load_Functions::is_multisite() && WP_Capabilities_Functions::current_user_can( 'promote_users' ) && WP_Capabilities_Functions::current_user_can( 'create_users' ) ) {
	$do_both = true;
}

$help = '<p>' . __( 'To add a new user to your site, fill in the form on this screen and click the Add User button at the bottom.' ) . '</p>';

if ( WP_Load_Functions::is_multisite() ) {
	$help .= '<p>' . __( 'Because this is a multisite installation, you may add accounts that already exist on the Network by specifying a username or email, and defining a role. For more options, such as specifying a password, you have to be a Network Administrator and use the hover link under an existing user&#8217;s name to Edit the user profile under Network Admin > All Users.' ) . '</p>' .
	'<p>' . __( 'New users will receive an email letting them know they&#8217;ve been added as a user for your site. This email will also contain their password. Check the box if you do not want the user to receive a welcome email.' ) . '</p>';
} else {
	$help .= '<p>' . __( 'New users are automatically assigned a password, which they can change after logging in. You can view or edit the assigned password by clicking the Show Password button. The username cannot be changed once the user has been added.' ) . '</p>' .

	'<p>' . __( 'By default, new users will receive an email letting them know they&#8217;ve been added as a user for your site. This email will also contain a password reset link. Uncheck the box if you do not want to send the new user a welcome email.' ) . '</p>';
}

$help .= '<p>' . __( 'Remember to click the Add User button at the bottom of this screen when you are finished.' ) . '</p>';

\get_current_screen()->add_help_tab(
	array(
		'id'      => 'overview',
		'title'   => __( 'Overview' ),
		'content' => $help,
	)
);

\get_current_screen()->add_help_tab(
	array(
		'id'      => 'user-roles',
		'title'   => __( 'User Roles' ),
		'content' => '<p>' . __( 'Here is a basic overview of the different user roles and the permissions associated with each one:' ) . '</p>' .
							'<ul>' .
							'<li>' . __( 'Subscribers can read comments/comment/receive newsletters, etc. but cannot create regular site content.' ) . '</li>' .
							'<li>' . __( 'Contributors can write and manage their posts but not publish posts or upload media files.' ) . '</li>' .
							'<li>' . __( 'Authors can publish and manage their own posts, and are able to upload files.' ) . '</li>' .
							'<li>' . __( 'Editors can publish posts, manage posts as well as manage other people&#8217;s posts, etc.' ) . '</li>' .
							'<li>' . __( 'Administrators have access to all the administration features.' ) . '</li>' .
							'</ul>',
	)
);

\get_current_screen()->set_help_sidebar(
	'<p><strong>' . __( 'For more information:' ) . '</strong></p>' .
	'<p>' . __( '<a href="https://wordpress.org/documentation/article/users-add-new-screen/">Documentation on Adding New Users</a>' ) . '</p>' .
	'<p>' . __( '<a href="https://wordpress.org/support/forums/">Support forums</a>' ) . '</p>'
);

WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'wp-ajax-response' );
WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'user-profile' );

/**
 * Filters whether to enable user auto-complete for non-super admins in Multisite.
 *
 * @since 3.4.0
 *
 * @param bool $enable Whether to enable auto-complete for non-super admins. Default false.
 */
if ( WP_Load_Functions::is_multisite() && WP_Capabilities_Functions::current_user_can( 'promote_users' ) && ! WP_MS_Functions_Functions::wp_is_large_network( 'users' )
	&& ( WP_Capabilities_Functions::current_user_can( 'manage_network_users' ) || apply_filters( 'autocomplete_users_for_site_admins', false ) )
) {
	WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'user-suggest' );
}

require_once ABSPATH . 'wp-admin/admin-header.php';

if ( isset( $_GET['update'] ) ) {
	$messages = array();
	if ( WP_Load_Functions::is_multisite() ) {
		$edit_link = '';
		if ( ( isset( $_GET['user_id'] ) ) ) {
			$user_id_new = WP_Load_Functions::absint( $_GET['user_id'] );
			if ( $user_id_new ) {
				$edit_link = WP_Formatting_Functions::esc_url( \add_query_arg( 'wp_http_referer', urlencode( WP_Formatting_Functions::wp_unslash( $_SERVER['REQUEST_URI'] ) ), WP_Link_Template_Functions::get_edit_user_link( $user_id_new ) ) );
			}
		}

		switch ( $_GET['update'] ) {
			case 'newuserconfirmation':
				$messages[] = __( 'Invitation email sent to new user. A confirmation link must be clicked before their account is created.' );
				break;
			case 'add':
				$messages[] = __( 'Invitation email sent to user. A confirmation link must be clicked for them to be added to your site.' );
				break;
			case 'addnoconfirmation':
				$message = __( 'User has been added to your site.' );

				if ( $edit_link ) {
					$message .= sprintf( ' <a href="%s">%s</a>', $edit_link, __( 'Edit user' ) );
				}

				$messages[] = $message;
				break;
			case 'addexisting':
				$messages[] = __( 'That user is already a member of this site.' );
				break;
			case 'could_not_add':
				$add_user_errors = WP_Error_Factory::create( 'could_not_add', __( 'That user could not be added to this site.' ) );
				break;
			case 'created_could_not_add':
				$add_user_errors = WP_Error_Factory::create( 'created_could_not_add', __( 'User has been created, but could not be added to this site.' ) );
				break;
			case 'does_not_exist':
				$add_user_errors = WP_Error_Factory::create( 'does_not_exist', __( 'The requested user does not exist.' ) );
				break;
			case 'enter_email':
				$add_user_errors = WP_Error_Factory::create( 'enter_email', __( 'Please enter a valid email address.' ) );
				break;
		}
	} else {
		if ( 'add' === $_GET['update'] ) {
			$messages[] = __( 'User added.' );
		}
	}
}

// Load up the passed data, else set to a default.
$creating = isset( $_POST['createuser'] );

$new_user_login             = $creating && isset( $_POST['user_login'] ) ? WP_Formatting_Functions::wp_unslash( $_POST['user_login'] ) : '';
$new_user_firstname         = $creating && isset( $_POST['first_name'] ) ? WP_Formatting_Functions::wp_unslash( $_POST['first_name'] ) : '';
$new_user_lastname          = $creating && isset( $_POST['last_name'] ) ? WP_Formatting_Functions::wp_unslash( $_POST['last_name'] ) : '';
$new_user_email             = $creating && isset( $_POST['email'] ) ? WP_Formatting_Functions::wp_unslash( $_POST['email'] ) : '';
$new_user_uri               = $creating && isset( $_POST['url'] ) ? WP_Formatting_Functions::wp_unslash( $_POST['url'] ) : '';
$new_user_role              = $creating && isset( $_POST['role'] ) ? WP_Formatting_Functions::wp_unslash( $_POST['role'] ) : '';
$new_user_send_notification = $creating && ! isset( $_POST['send_user_notification'] ) ? false : true;
$new_user_ignore_pass       = $creating && isset( $_POST['noconfirmation'] ) ? WP_Formatting_Functions::wp_unslash( $_POST['noconfirmation'] ) : '';

$response = WP_Page_Response::for_view(
	ABSPATH . 'views/wp-admin/user-new.php',
	array(
		'do_both'                    => $do_both,
		'creating'                   => $creating,
		'new_user_login'             => $new_user_login,
		'new_user_firstname'         => $new_user_firstname,
		'new_user_lastname'          => $new_user_lastname,
		'new_user_email'             => $new_user_email,
		'new_user_uri'               => $new_user_uri,
		'new_user_role'              => $new_user_role,
		'new_user_send_notification' => $new_user_send_notification,
		'new_user_ignore_pass'       => $new_user_ignore_pass,
		'errors'                     => $errors ?? null,
		'add_user_errors'            => $add_user_errors ?? null,
		'messages'                   => $messages ?? array(),
	)
);
return $response->finish( __FILE__ );
