<?php
/**
 * Edit user administration panel.
 *
 * @package WordPress
 * @subpackage Administration
 */

/** WordPress Administration Bootstrap */
require_once __DIR__ . '/admin.php';

/** WordPress Translation Installation API */
WP_Admin_Translation_Install_Functions::register_legacy_functions();

/**
 * @global wpdb    $wpdb                  WordPress database abstraction object.
 * @global array   $_wp_admin_css_colors  Registered admin color schemes.
 * @global WP_Roles $wp_roles             The roles object.
 */
global $wpdb, $_wp_admin_css_colors, $wp_roles;

$action          = ! empty( $_REQUEST['action'] ) ? WP_Formatting_Functions::sanitize_text_field( $_REQUEST['action'] ) : '';
$user_id         = ! empty( $_REQUEST['user_id'] ) ? WP_Load_Functions::absint( $_REQUEST['user_id'] ) : 0;
$wp_http_referer = ! empty( $_REQUEST['wp_http_referer'] ) ? WP_Formatting_Functions::sanitize_url( $_REQUEST['wp_http_referer'] ) : '';

$current_user = wp_get_current_user();

if ( ! defined( 'IS_PROFILE_PAGE' ) ) {
	define( 'IS_PROFILE_PAGE', ( $user_id === $current_user->ID ) );
}

if ( ! $user_id && IS_PROFILE_PAGE ) {
	$user_id = $current_user->ID;
} elseif ( ! $user_id && ! IS_PROFILE_PAGE ) {
	\wp_die( __( 'Invalid user ID.' ) );
} elseif ( ! get_userdata( $user_id ) ) {
	\wp_die( __( 'Invalid user ID.' ) );
}

WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'user-profile' );

if ( WP_User_Functions::wp_is_application_passwords_available_for_user( $user_id ) ) {
	WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'application-passwords' );
}

if ( IS_PROFILE_PAGE ) {
	// Used in the HTML title tag.
	$title = __( 'Profile' );
} else {
	// Used in the HTML title tag.
	/* translators: %s: User's display name. */
	$title = __( 'Edit User %s' );
}

if ( WP_Capabilities_Functions::current_user_can( 'edit_users' ) && ! IS_PROFILE_PAGE ) {
	$submenu_file = 'users.php';
} else {
	$submenu_file = 'profile.php';
}

if ( WP_Capabilities_Functions::current_user_can( 'edit_users' ) && ! \is_user_admin() ) {
	$parent_file = 'users.php';
} else {
	$parent_file = 'profile.php';
}

$profile_help = '<p>' . __( 'Your profile contains information about you (your &#8220;account&#8221;) as well as some personal options related to using WordPress.' ) . '</p>' .
	'<p>' . __( 'You can change your password, turn on keyboard shortcuts, change the color scheme of your WordPress administration screens, and turn off the WYSIWYG (Visual) editor, among other things. You can hide the Toolbar (formerly called the Admin Bar) from the front end of your site, however it cannot be disabled on the admin screens.' ) . '</p>' .
	'<p>' . __( 'You can select the language you wish to use while using the WordPress administration screen without affecting the language site visitors see.' ) . '</p>' .
	'<p>' . __( 'Your username cannot be changed, but you can use other fields to enter your real name or a nickname, and change which name to display on your posts.' ) . '</p>' .
	'<p>' . __( 'You can log out of other devices, such as your phone or a public computer, by clicking the Log Out Everywhere Else button.' ) . '</p>' .
	'<p>' . __( 'Required fields are indicated; the rest are optional. Profile information will only be displayed if your theme is set up to do so.' ) . '</p>' .
	'<p>' . __( 'Remember to click the Update Profile button when you are finished.' ) . '</p>';

\get_current_screen()->add_help_tab(
	array(
		'id'      => 'overview',
		'title'   => __( 'Overview' ),
		'content' => $profile_help,
	)
);

\get_current_screen()->set_help_sidebar(
	'<p><strong>' . __( 'For more information:' ) . '</strong></p>' .
	'<p>' . __( '<a href="https://wordpress.org/documentation/article/users-your-profile-screen/">Documentation on User Profiles</a>' ) . '</p>' .
	'<p>' . __( '<a href="https://wordpress.org/support/forums/">Support forums</a>' ) . '</p>'
);

$wp_http_referer = WP_Functions_Functions::remove_query_arg( array( 'update', 'delete_count', 'user_id' ), $wp_http_referer );

$user_can_edit = WP_Capabilities_Functions::current_user_can( 'edit_posts' ) || WP_Capabilities_Functions::current_user_can( 'edit_pages' );

/**
 * Filters whether to allow administrators on Multisite to edit every user.
 *
 * Enabling the user editing form via this filter also hinges on the user holding
 * the 'manage_network_users' cap, and the logged-in user not matching the user
 * profile open for editing.
 *
 * The filter was introduced to replace the EDIT_ANY_USER constant.
 *
 * @since 3.0.0
 *
 * @param bool $allow Whether to allow editing of any user. Default true.
 */
if ( WP_Load_Functions::is_multisite()
	&& ! WP_Capabilities_Functions::current_user_can( 'manage_network_users' )
	&& $user_id !== $current_user->ID
	&& ! apply_filters( 'enable_edit_any_user_configuration', true )
) {
	\wp_die( __( 'Sorry, you are not allowed to edit this user.' ) );
}

/**
 * @global wpdb $wpdb WordPress database abstraction object.
 */
global $wpdb;

// Execute confirmed email change. See send_confirmation_on_profile_email().
if ( IS_PROFILE_PAGE && isset( $_GET['newuseremail'] ) && $current_user->ID ) {
	if ( WP_User_Profile_Transaction::confirm_email_change( $wpdb, $current_user, $_GET['newuseremail'] ) ) {
		wp_redirect( \add_query_arg( array( 'updated' => 'true' ), WP_Link_Template_Functions::self_admin_url( 'profile.php' ) ) );
		die();
	} else {
		wp_redirect( \add_query_arg( array( 'error' => 'new-email' ), WP_Link_Template_Functions::self_admin_url( 'profile.php' ) ) );
	}
} elseif ( IS_PROFILE_PAGE && ! empty( $_GET['dismiss'] ) && $current_user->ID . '_new_email' === $_GET['dismiss'] ) {
	check_admin_referer( 'dismiss-' . $current_user->ID . '_new_email' );
	WP_User_Functions::delete_user_meta( $current_user->ID, '_new_email' );
	wp_redirect( \add_query_arg( array( 'updated' => 'true' ), WP_Link_Template_Functions::self_admin_url( 'profile.php' ) ) );
	die();
}

switch ( $action ) {
	case 'update':
		check_admin_referer( 'update-user_' . $user_id );

		if ( ! WP_Capabilities_Functions::current_user_can( 'edit_user', $user_id ) ) {
			\wp_die( __( 'Sorry, you are not allowed to edit this user.' ) );
		}

		if ( IS_PROFILE_PAGE ) {
			/**
			 * Fires before the page loads on the 'Profile' editing screen.
			 *
			 * The action only fires if the current user is editing their own profile.
			 *
			 * @since 2.0.0
			 *
			 * @param int $user_id The user ID.
			 */
			do_action( 'personal_options_update', $user_id );
		} else {
			/**
			 * Fires before the page loads on the 'Edit User' screen.
			 *
			 * @since 2.7.0
			 *
			 * @param int $user_id The user ID.
			 */
			do_action( 'edit_user_profile_update', $user_id );
		}

		WP_User_Profile_Transaction::sync_signup_email( $wpdb, $user_id, $user_login ?? null, $_POST['email'] ?? null );

		// Update the user.
		$errors = \edit_user( $user_id );

		// Grant or revoke super admin status if requested.
		if ( WP_Load_Functions::is_multisite() && \is_network_admin()
			&& ! IS_PROFILE_PAGE && WP_Capabilities_Functions::current_user_can( 'manage_network_options' )
			&& ! isset( $super_admins ) && empty( $_POST['super_admin'] ) === WP_Capabilities_Functions::is_super_admin( $user_id )
		) {
			empty( $_POST['super_admin'] ) ? \revoke_super_admin( $user_id ) : \grant_super_admin( $user_id );
		}

		if ( ! WP_Load_Functions::is_wp_error( $errors ) ) {
			$redirect = \add_query_arg( 'updated', true, WP_Link_Template_Functions::get_edit_user_link( $user_id ) );
			if ( $wp_http_referer ) {
				$redirect = \add_query_arg( 'wp_http_referer', urlencode( $wp_http_referer ), $redirect );
			}
			wp_redirect( $redirect );
			exit;
		}

		// Intentional fall-through to display $errors.
	default:
		$profile_user = WP_Admin_User_Functions::get_user_to_edit( $user_id );

		if ( ! WP_Capabilities_Functions::current_user_can( 'edit_user', $user_id ) ) {
			\wp_die( __( 'Sorry, you are not allowed to edit this user.' ) );
		}

		$title    = sprintf( $title, $profile_user->display_name );
		$sessions = WP_Session_Tokens::get_instance( $profile_user->ID );

		require_once ABSPATH . 'wp-admin/admin-header.php';

		$response = WP_Page_Response::for_view(
			ABSPATH . 'views/wp-admin/user-edit.php',
			array(
				'profile_user'            => &$profile_user,
				'user_id'                 => $user_id,
				'title'                   => &$title,
				'sessions'                => $sessions,
				'profile_updated'         => isset( $_GET['updated'] ),
				'profile_error'           => $_GET['error'] ?? null,
				'wp_http_referer'          => $wp_http_referer,
				'errors'                  => $errors ?? null,
				'user_can_edit'           => $user_can_edit,
				'_wp_admin_css_colors'     => &$_wp_admin_css_colors,
				'super_admins_configured' => isset( $super_admins ),
				'current_user'            => &$current_user,
				'wp_roles'                => &$wp_roles,
			)
		);
		$response->send();
		break;
}
