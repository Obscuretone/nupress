<?php
/**
 * Handles membership actions for an individual network site.
 *
 * @package WordPress
 * @subpackage Multisite
 */

class WP_Admin_Network_Site_Users_Page_Controller {
	public function __construct( private Closure $check_referer ) {}

	public function update( int $id, string $action, $referer, array &$request, array &$query, array &$post ): string {
		$update = null;

		switch ( $action ) {
			case 'newuser':
				($this->check_referer)( 'add-user', '_wpnonce_add-new-user' );
				$user = $post['user'];
				if ( ! is_array( $post['user'] ) || empty( $user['username'] ) || empty( $user['email'] ) ) {
					$update = 'err_new';
				} else {
					$password = wp_generate_password( 12, false );
					$user_id  = WP_MS_Functions_Functions::wpmu_create_user( WP_Formatting_Functions::esc_html( strtolower( $user['username'] ) ), $password, WP_Formatting_Functions::esc_html( $user['email'] ) );

					if ( false === $user_id ) {
						$update = 'err_new_dup';
					} else {
						$result = WP_MS_Functions_Functions::add_user_to_blog( $id, $user_id, $post['new_role'] );

						if ( WP_Load_Functions::is_wp_error( $result ) ) {
							$update = 'err_add_fail';
						} else {
							$update = 'newuser';

							/**
							 * Fires after a user has been created via the network site-users.php page.
							 *
							 * @since 4.4.0
							 *
							 * @param int $user_id ID of the newly created user.
							 */
							do_action( 'network_site_users_created_user', $user_id );
						}
					}
				}
				break;

			case 'adduser':
				($this->check_referer)( 'add-user', '_wpnonce_add-user' );
				if ( ! empty( $post['newuser'] ) ) {
					$update  = 'adduser';
					$newuser = $post['newuser'];
					$user    = get_user_by( 'login', $newuser );
					if ( $user && $user->exists() ) {
						if ( ! \is_user_member_of_blog( $user->ID, $id ) ) {
							$result = WP_MS_Functions_Functions::add_user_to_blog( $id, $user->ID, $post['new_role'] );

							if ( WP_Load_Functions::is_wp_error( $result ) ) {
								$update = 'err_add_fail';
							}
						} else {
							$update = 'err_add_member';
						}
					} else {
						$update = 'err_add_notfound';
					}
				} else {
					$update = 'err_add_notfound';
				}
				break;

			case 'remove':
				if ( ! WP_Capabilities_Functions::current_user_can( 'remove_users' ) ) {
					\wp_die( __( 'Sorry, you are not allowed to remove users.' ), 403 );
				}

				($this->check_referer)( 'bulk-users' );

				$update = 'remove';
				if ( isset( $request['users'] ) ) {
					$userids = $request['users'];

					foreach ( $userids as $user_id ) {
						$user_id = (int) $user_id;
						\remove_user_from_blog( $user_id, $id );
					}
				} elseif ( isset( $query['user'] ) ) {
					\remove_user_from_blog( $query['user'] );
				} else {
					$update = 'err_remove';
				}
				break;

			case 'promote':
				($this->check_referer)( 'bulk-users' );

				if ( ! WP_Capabilities_Functions::current_user_can( 'promote_users' ) ) {
					\wp_die( __( 'Sorry, you are not allowed to edit this user.' ), 403 );
				}

				$editable_roles = WP_Admin_User_Functions::get_editable_roles();
				$role           = $request['new_role'];

				// Mock `none` as editable role.
				$editable_roles['none'] = array(
					'name' => __( '&mdash; No role for this site &mdash;' ),
				);

				if ( empty( $editable_roles[ $role ] ) ) {
					\wp_die( __( 'Sorry, you are not allowed to give users that role.' ), 403 );
				}

				if ( 'none' === $role ) {
					$role = '';
				}

				if ( isset( $request['users'] ) ) {
					$userids = $request['users'];
					$update  = 'promote';
					foreach ( $userids as $user_id ) {
						$user_id = (int) $user_id;

						if ( ! WP_Capabilities_Functions::current_user_can( 'promote_user', $user_id ) ) {
							\wp_die( __( 'Sorry, you are not allowed to edit this user.' ), 403 );
						}

						// If the user doesn't already belong to the blog, bail.
						if ( ! \is_user_member_of_blog( $user_id ) ) {
							\wp_die(
								'<h1>' . __( 'An error occurred.' ) . '</h1>' .
								'<p>' . __( 'One of the selected users is not a member of this site.' ) . '</p>',
								403
							);
						}

						$user = get_userdata( $user_id );

						// If $role is empty, none will be set.
						$user->set_role( $role );
					}
				} else {
					$update = 'err_promote';
				}
				break;
			default:
				if ( ! isset( $request['users'] ) ) {
					break;
				}
				($this->check_referer)( 'bulk-users' );
				$userids = $request['users'];

				/** This action is documented in wp-admin/network/site-themes.php */
				$referer = apply_filters( 'handle_network_bulk_actions-' . \get_current_screen()->id, $referer, $action, $userids, $id ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores

				$update = $action;
				break;
		}


		return \add_query_arg( 'update', $update, $referer );
	}
}
