<?php
/**
 * Handles Profile and Edit User form actions.
 *
 * @package WordPress
 * @subpackage Administration
 */

class WP_Admin_User_Edit_Page_Controller {
	public function __construct(
		private bool $is_profile_page,
		private Closure $check_referer
	) {}

	public function handle_email_change( &$wpdb, &$current_user, array &$query ): bool {
		// Execute confirmed email change. See send_confirmation_on_profile_email().
		if ( $this->is_profile_page && isset( $query['newuseremail'] ) && $current_user->ID ) {
			if ( WP_User_Profile_Transaction::confirm_email_change( $wpdb, $current_user, $query['newuseremail'] ) ) {
				wp_redirect( \add_query_arg( array( 'updated' => 'true' ), WP_Link_Template_Functions::self_admin_url( 'profile.php' ) ) );
				return true;
			} else {
				wp_redirect( \add_query_arg( array( 'error' => 'new-email' ), WP_Link_Template_Functions::self_admin_url( 'profile.php' ) ) );
			}
		} elseif ( $this->is_profile_page && ! empty( $query['dismiss'] ) && $current_user->ID . '_new_email' === $query['dismiss'] ) {
			($this->check_referer)( 'dismiss-' . $current_user->ID . '_new_email' );
			WP_User_Functions::delete_user_meta( $current_user->ID, '_new_email' );
			wp_redirect( \add_query_arg( array( 'updated' => 'true' ), WP_Link_Template_Functions::self_admin_url( 'profile.php' ) ) );
			return true;
		}

		return false;
	}

	public function update( &$wpdb, &$user_id, &$user_login, array &$post, &$super_admins, &$wp_http_referer, &$errors ): ?string {
		($this->check_referer)( 'update-user_' . $user_id );

		if ( ! WP_Capabilities_Functions::current_user_can( 'edit_user', $user_id ) ) {
			\wp_die( __( 'Sorry, you are not allowed to edit this user.' ) );
		}

		if ( $this->is_profile_page ) {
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

		WP_User_Profile_Transaction::sync_signup_email( $wpdb, $user_id, $user_login ?? null, $post['email'] ?? null );

		// Update the user.
		$errors = \edit_user( $user_id );

		// Grant or revoke super admin status if requested.
		if ( WP_Load_Functions::is_multisite() && \is_network_admin()
			&& ! $this->is_profile_page && WP_Capabilities_Functions::current_user_can( 'manage_network_options' )
			&& ! isset( $super_admins ) && empty( $post['super_admin'] ) === WP_Capabilities_Functions::is_super_admin( $user_id )
		) {
			empty( $post['super_admin'] ) ? \revoke_super_admin( $user_id ) : \grant_super_admin( $user_id );
		}

		if ( ! WP_Load_Functions::is_wp_error( $errors ) ) {
			$redirect = \add_query_arg( 'updated', true, WP_Link_Template_Functions::get_edit_user_link( $user_id ) );
			if ( $wp_http_referer ) {
				$redirect = \add_query_arg( 'wp_http_referer', urlencode( $wp_http_referer ), $redirect );
			}
			return $redirect;
		}

		return null;
	}
}
