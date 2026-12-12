<?php

class Tests_Nupress_Network_Users_Page_Controller extends WP_UnitTestCase {
	public function test_deletion_checks_nonce_and_permissions_before_forwarding_reassignment() {
		$calls      = array();
		$controller = new WP_Admin_Network_Users_Page_Controller(
			static function ( $action ) use ( &$calls ) {
				$calls[] = $action;
			},
			static function ( $capability ) use ( &$calls ) {
				$calls[] = $capability;
				return true;
			},
			static function ( $users, $blogs, $delete ) use ( &$calls ) {
				$calls[] = array( $users, $blogs, $delete );
				return new WP_Error( 'missing_reassign' );
			}
		);
		$post = array( 'user' => array( 42 ), 'blog' => array( 42 => array( 7 => -1 ) ), 'delete' => array( 7 => array( 42 => 'reassign' ) ) );

		$this->assertStringContainsString( 'users.php?error=missing_reassign', $controller->delete( $post ) );
		$this->assertSame(
			array( 'ms-users-delete', 'manage_network_users', 'delete_users', array( $post['user'], $post['blog'], $post['delete'] ) ),
			$calls
		);
	}

	/** @group ms-required */
	public function test_spam_action_rejects_a_network_administrator() {
		$id = self::factory()->user->create();
		grant_super_admin( $id );
		$controller = new WP_Admin_Network_Users_Page_Controller(
			static fn () => null,
			static fn () => true,
			static fn () => null
		);

		$this->expectException( WPDieException::class );
		$this->expectExceptionMessage( 'is a network administrator.' );
		try {
			$controller->set_spam( $id, true );
		} finally {
			revoke_super_admin( $id );
		}
	}

	/** @group ms-required */
	public function test_opt_in_propagates_spam_to_a_child_site_but_preserves_the_main_site() {
		$user_id = self::factory()->user->create();
		$main    = get_main_site_id();
		$child   = self::factory()->blog->create();
		add_user_to_blog( $main, $user_id, 'subscriber' );
		add_user_to_blog( $child, $user_id, 'subscriber' );

		$propagate = static fn ( $enabled, $id ) => $id === $user_id;
		add_filter( 'propagate_network_user_spam_to_blogs', $propagate, 10, 2 );
		$controller = new WP_Admin_Network_Users_Page_Controller(
			static fn () => null,
			static fn () => true,
			static fn () => null
		);

		try {
			$this->assertSame( 'all_spam', $controller->set_spam( $user_id, true ) );
			$this->assertSame( 1, (int) get_site( $child )->spam );
			$this->assertSame( 0, (int) get_site( $main )->spam );

			$this->assertSame( 'all_notspam', $controller->set_spam( $user_id, false ) );
			$this->assertSame( 0, (int) get_site( $child )->spam );
			$this->assertSame( 0, (int) get_site( $main )->spam );
		} finally {
			remove_filter( 'propagate_network_user_spam_to_blogs', $propagate, 10 );
		}
	}

	public function test_bulk_delete_selection_checks_capabilities_and_only_builds_a_confirmation() {
		$calls      = array();
		$controller = new WP_Admin_Network_Users_Page_Controller(
			static function ( $action ) use ( &$calls ) {
				$calls[] = $action;
			},
			static function ( $capability ) use ( &$calls ) {
				$calls[] = $capability;
				return true;
			},
			static function () {
				throw new LogicException( 'Selecting an account must not delete it.' );
			}
		);
		$post    = array( 'action' => 'delete', 'allusers' => array( 42 ) );
		$request = array();

		$this->assertInstanceOf( WP_Page_Response::class, $controller->bulk_action( $post, $request ) );
		$this->assertSame( array( 'manage_network_users', 'bulk-users-network', 'delete_users' ), $calls );
	}
}
