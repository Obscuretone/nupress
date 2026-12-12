<?php
/**
 * Handles deletion submissions from the Network Users screen.
 *
 * @package WordPress
 * @subpackage Multisite
 */

class WP_Admin_Network_Users_Page_Controller {
	public function __construct(
		private Closure $check_referer,
		private Closure $current_user_can,
		private Closure $delete_users
	) {}

	public function delete( array &$post ): string {
		($this->check_referer)( 'ms-users-delete' );
		if ( ! ( ($this->current_user_can)( 'manage_network_users' ) && ($this->current_user_can)( 'delete_users' ) ) ) {
			\wp_die( __( 'Sorry, you are not allowed to access this page.' ), 403 );
		}

		$result = ($this->delete_users)(
			$post['user'] ?? array(),
			$post['blog'] ?? array(),
			$post['delete'] ?? array()
		);
		if ( WP_Load_Functions::is_wp_error( $result ) ) {
			return \add_query_arg( 'error', $result->get_error_code(), WP_Link_Template_Functions::network_admin_url( 'users.php' ) );
		}

		if ( 1 === $result ) {
			$deletefunction = 'delete';
		} else {
			$deletefunction = 'all_delete';
		}

		return \add_query_arg(
			array(
				'updated' => 'true',
				'action'  => $deletefunction,
			),
			WP_Link_Template_Functions::network_admin_url( 'users.php' )
		);
	}
}
