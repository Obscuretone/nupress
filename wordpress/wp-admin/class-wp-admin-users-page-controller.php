<?php
/**
 * Handles actions from the site Users screen.
 *
 * @package WordPress
 * @subpackage Administration
 */

class WP_Admin_Users_Page_Controller {
	public function __construct( private Closure $check_referer ) {}

	public function promote( array &$request, &$redirect, &$update, &$current_user, &$wp_roles ): string {
		($this->check_referer)( 'bulk-users' );

		if ( ! WP_Capabilities_Functions::current_user_can( 'promote_users' ) ) {
			\wp_die( __( 'Sorry, you are not allowed to edit this user.' ), 403 );
		}

		if ( empty( $request['users'] ) ) {
			return $redirect;
		}

		$editable_roles = WP_Admin_User_Functions::get_editable_roles();
		$role           = $request['new_role'];

		// Mock `none` as editable role.
		$editable_roles['none'] = array(
			'name' => __( '&mdash; No role for this site &mdash;' ),
		);

		if ( ! $role || empty( $editable_roles[ $role ] ) ) {
			\wp_die( __( 'Sorry, you are not allowed to give users that role.' ), 403 );
		}

		if ( 'none' === $role ) {
			$role = '';
		}

		$user_ids = array_map( 'intval', (array) $request['users'] );
		$update   = 'promote';

		foreach ( $user_ids as $id ) {
			if ( ! WP_Capabilities_Functions::current_user_can( 'promote_user', $id ) ) {
				\wp_die( __( 'Sorry, you are not allowed to edit this user.' ), 403 );
			}

			// The new role of the current user must also have the promote_users cap, be a multisite super admin and must not be empty.
			if ( $id === $current_user->ID ) {
				if ( '' === $role ) {
					\wp_die( __( 'Sorry, you cannot remove your own role.' ), 403 );
				}

				if ( $wp_roles->role_objects[ $role ]->has_cap( 'promote_users' ) || ( WP_Load_Functions::is_multisite() && WP_Capabilities_Functions::current_user_can( 'manage_network_users' ) ) ) {
					continue;
				}

				$update = 'err_admin_role';
				continue;
			}

			// If the user doesn't already belong to the blog, bail.
			if ( WP_Load_Functions::is_multisite() && ! \is_user_member_of_blog( $id ) ) {
				\wp_die(
					'<h1>' . __( 'An error occurred.' ) . '</h1>' .
					'<p>' . __( 'One of the selected users is not a member of this site.' ) . '</p>',
					403
				);
			}

			$user = get_userdata( $id );

			// If $role is empty, none will be set.
			$user->set_role( $role );
		}

		return \add_query_arg( 'update', $update, $redirect );
	}

	public function delete_users( array &$request, &$redirect, &$current_user ): string {
		if ( WP_Load_Functions::is_multisite() ) {
			\wp_die( __( 'User deletion is not allowed from this screen.' ), 400 );
		}

		($this->check_referer)( 'delete-users' );

		if ( empty( $request['users'] ) ) {
			return $redirect;
		}

		$user_ids = array_map( 'intval', (array) $request['users'] );

		if ( empty( $request['delete_option'] ) ) {
			$url = WP_Link_Template_Functions::self_admin_url( 'users.php?action=delete&users[]=' . implode( '&users[]=', $user_ids ) . '&error=true' );
			$url = str_replace( '&amp;', '&', WP_Functions_Functions::wp_nonce_url( $url, 'bulk-users' ) );
			return $url;
		}

		$result = WP_User_Deletion_Transaction::delete_selected( $user_ids, $current_user->ID, $request['delete_option'], $request['reassign_user'] ?? array() );
		if ( WP_Load_Functions::is_wp_error( $result ) ) {
			\wp_die( $result->get_error_message(), 403 );
		}
		$redirect = \add_query_arg( $result, $redirect );
		return $redirect;
	}

	public function reset_passwords( array &$request, &$redirect, &$update, &$errors, &$current_user ): string {
		($this->check_referer)( 'bulk-users' );

		if ( ! WP_Capabilities_Functions::current_user_can( 'edit_users' ) ) {
			$errors = WP_Error_Factory::create( 'edit_users', __( 'Sorry, you are not allowed to edit users.' ) );
		}

		if ( empty( $request['users'] ) ) {
			return $redirect;
		}

		$user_ids = array_map( 'intval', (array) $request['users'] );

		$reset_count = 0;

		foreach ( $user_ids as $id ) {
			if ( ! WP_Capabilities_Functions::current_user_can( 'edit_user', $id ) ) {
				\wp_die( __( 'Sorry, you are not allowed to edit this user.' ) );
			}

			if ( $id === $current_user->ID ) {
				$update = 'err_admin_reset';
				continue;
			}

			// Send the password reset link.
			$user = get_userdata( $id );
			if ( true === \retrieve_password( $user->user_login ) ) {
				++$reset_count;
			}
		}

		$redirect = \add_query_arg(
			array(
				'reset_count' => $reset_count,
				'update'      => 'resetpassword',
			),
			$redirect
		);
		return $redirect;
	}

	public function remove_users( array &$request, &$redirect, &$update, &$blog_id ): string {
		($this->check_referer)( 'remove-users' );

		if ( ! WP_Load_Functions::is_multisite() ) {
			\wp_die( __( 'You cannot remove users.' ), 400 );
		}

		if ( empty( $request['users'] ) ) {
			return $redirect;
		}

		if ( ! WP_Capabilities_Functions::current_user_can( 'remove_users' ) ) {
			\wp_die( __( 'Sorry, you are not allowed to remove users.' ), 403 );
		}

		$user_ids = array_map( 'intval', (array) $request['users'] );
		$update   = 'remove';

		foreach ( $user_ids as $id ) {
			if ( ! WP_Capabilities_Functions::current_user_can( 'remove_user', $id ) ) {
				$update = 'err_admin_remove';
				continue;
			}

			\remove_user_from_blog( $id, $blog_id );
		}

		$redirect = \add_query_arg( array( 'update' => $update ), $redirect );
		return $redirect;
	}

	public function select_for_delete( array &$request, &$errors, &$current_user ): ?array {
		if ( WP_Load_Functions::is_multisite() ) {
			\wp_die( __( 'User deletion is not allowed from this screen.' ), 400 );
		}

		($this->check_referer)( 'bulk-users' );

		if ( empty( $request['users'] ) && empty( $request['user'] ) ) {
			return null;
		}

		if ( ! WP_Capabilities_Functions::current_user_can( 'delete_users' ) ) {
			$errors = WP_Error_Factory::create( 'edit_users', __( 'Sorry, you are not allowed to delete users.' ) );
		}

		if ( empty( $request['users'] ) ) {
			$user_ids = array( (int) $request['user'] );
		} else {
			$user_ids = array_map( 'intval', (array) $request['users'] );
		}

		$all_user_ids = $user_ids;

		if ( in_array( $current_user->ID, $user_ids, true ) ) {
			$user_ids = array_diff( $user_ids, array( $current_user->ID ) );
		}

		return array( $user_ids, $all_user_ids );
	}

	public function select_for_remove( array &$request, &$error ): ?array {
		($this->check_referer)( 'bulk-users' );

		if ( ! WP_Load_Functions::is_multisite() ) {
			\wp_die( __( 'You cannot remove users.' ), 400 );
		}

		if ( empty( $request['users'] ) && empty( $request['user'] ) ) {
			return null;
		}

		if ( ! WP_Capabilities_Functions::current_user_can( 'remove_users' ) ) {
			$error = WP_Error_Factory::create( 'edit_users', __( 'Sorry, you are not allowed to remove users.' ) );
		}

		if ( empty( $request['users'] ) ) {
			$user_ids = array( (int) $request['user'] );
		} else {
			$user_ids = array_map( 'intval', (array) $request['users'] );
		}

		return $user_ids;
	}
}
