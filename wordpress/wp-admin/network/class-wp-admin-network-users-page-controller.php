<?php
/**
 * Handles submissions from the Network Users screen.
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

	public function single_delete_confirmation( array &$query, array &$post ): WP_Page_Response|array {
		$this->check_network_access();
		($this->check_referer)( 'deleteuser' );

		$id = (int) $query['id'];
		if ( $id > 1 ) {
			$post['allusers'] = array( $id );
			return $this->delete_confirmation( $post['allusers'] );
		}

		return array( 'location' => WP_Link_Template_Functions::network_admin_url( 'users.php' ), 'safe' => false );
	}

	public function bulk_action( array &$post, array &$request ): WP_Page_Response|array {
		$this->check_network_access();

		if ( ! isset( $post['action'], $post['allusers'] ) ) {
			$location = WP_Link_Template_Functions::network_admin_url( 'users.php' );
			if ( ! empty( $request['paged'] ) ) {
				$location = \add_query_arg( 'paged', (int) $request['paged'], $location );
			}
			return array( 'location' => $location, 'safe' => false );
		}

		($this->check_referer)( 'bulk-users-network' );
		$action = $post['action'];
		$users  = (array) $post['allusers'];

		$userfunction = '';
		foreach ( $users as $user_id ) {
			if ( empty( $user_id ) ) {
				continue;
			}

			switch ( $action ) {
				case 'delete':
					if ( ! ($this->current_user_can)( 'delete_users' ) ) {
						\wp_die( __( 'Sorry, you are not allowed to access this page.' ), 403 );
					}
					return $this->delete_confirmation( $users );
				case 'spam':
				case 'notspam':
					$userfunction = $this->set_spam( $user_id, 'spam' === $action );
					break;
			}
		}

		if ( ! in_array( $action, array( 'delete', 'spam', 'notspam' ), true ) ) {
			$sendback = \wp_get_referer();
			$user_ids = (array) $post['allusers'];

			/** This action is documented in wp-admin/network/site-themes.php */
			$location = apply_filters( 'handle_network_bulk_actions-' . \get_current_screen()->id, $sendback, $action, $user_ids, 0 ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores
		} else {
			$location = \add_query_arg(
				array( 'updated' => 'true', 'action' => $userfunction ),
				\wp_get_referer()
			);
		}

		return array( 'location' => $location, 'safe' => true );
	}

	private function check_network_access(): void {
		if ( ! ($this->current_user_can)( 'manage_network_users' ) ) {
			\wp_die( __( 'Sorry, you are not allowed to access this page.' ), 403 );
		}
	}

	private function delete_confirmation( array &$users ): WP_Page_Response {
		return WP_Page_Response::for_view(
			ABSPATH . 'views/wp-admin/network/user-delete-confirm.php',
			array( 'users' => &$users )
		);
	}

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

	public function set_spam( $user_id, bool $spam ): string {
		$user = get_userdata( $user_id );
		if ( WP_Capabilities_Functions::is_super_admin( $user->ID ) ) {
			\wp_die(
				sprintf(
					/* translators: %s: User login. */
					__( 'Warning! User cannot be modified. The user %s is a network administrator.' ),
					WP_Formatting_Functions::esc_html( $user->user_login )
				),
				403
			);
		}

		if ( ! $spam ) {
			// Prime site membership before running the unspam filter.
			\get_blogs_of_user( $user_id, true );
		}

		$spam_status = $spam ? '1' : '0';

		/**
		 * Filters whether to propagate the blog status when a user is marked as spam.
		 *
		 * @since 7.0.0
		 *
		 * @param bool $propagate Whether to propagate the blog status. Default false.
		 * @param int  $user_id   User ID.
		 */
		if ( apply_filters( 'propagate_network_user_spam_to_blogs', false, $user_id ) ) {
			foreach ( \get_blogs_of_user( $user_id, true ) as $details ) {
				if ( ! WP_Functions_Functions::is_main_site( $details->userblog_id )
					&& ( $spam || WP_Load_Functions::get_current_network_id() === $details->site_id )
				) {
					\update_blog_status( $details->userblog_id, 'spam', $spam_status );
				}
			}
		}

		$user_data         = $user->to_array();
		$user_data['spam'] = $spam_status;
		WP_User_Functions::wp_update_user( $user_data );

		return $spam ? 'all_spam' : 'all_notspam';
	}
}
