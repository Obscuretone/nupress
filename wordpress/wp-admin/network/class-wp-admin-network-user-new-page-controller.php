<?php
/**
 * Handles creation of network user accounts.
 *
 * @package WordPress
 * @subpackage Multisite
 */

class WP_Admin_Network_User_New_Page_Controller {
	public function __construct(
		private Closure $check_referer,
		private Closure $validate_signup
	) {}

	public function create( array &$post, &$add_user_errors ): ?string {
		($this->check_referer)( 'add-user', '_wpnonce_add-user' );

		if ( ! WP_Capabilities_Functions::current_user_can( 'manage_network_users' ) ) {
			\wp_die( __( 'Sorry, you are not allowed to access this page.' ), 403 );
		}

		if ( ! is_array( $post['user'] ) ) {
			\wp_die( __( 'Cannot create an empty user.' ) );
		}

		$user = WP_Formatting_Functions::wp_unslash( $post['user'] );

		$user_details = ($this->validate_signup)( $user['username'], $user['email'] );

		if ( WP_Load_Functions::is_wp_error( $user_details['errors'] ) && $user_details['errors']->has_errors() ) {
			$add_user_errors = $user_details['errors'];
		} else {
			$password = wp_generate_password( 12, false );
			$user_id  = WP_MS_Functions_Functions::wpmu_create_user( WP_Formatting_Functions::esc_html( strtolower( $user['username'] ) ), $password, WP_Formatting_Functions::sanitize_email( $user['email'] ) );

			if ( ! $user_id ) {
				$add_user_errors = WP_Error_Factory::create( 'add_user_fail', __( 'Cannot add user.' ) );
			} else {
				/**
				 * Fires after a new user has been created via the network user-new.php page.
				 *
				 * @since 4.4.0
				 *
				 * @param int $user_id ID of the newly created user.
				 */
				do_action( 'network_user_new_created_user', $user_id );

				return \add_query_arg(
					array( 'update' => 'added', 'user_id' => $user_id ),
					'user-new.php'
				);
			}
		}

		return null;
	}
}
