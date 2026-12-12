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
}
