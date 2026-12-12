<?php

class Tests_Users_Page_Controller extends WP_UnitTestCase {
	public function test_bulk_role_change_checks_nonce_and_preserves_the_acting_administrator() {
		$admin_id = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$target_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		wp_set_current_user( $admin_id );
		$controller = new WP_Admin_Users_Page_Controller( static function ( $action ) use ( $target_id ) {
			self::assertSame( 'bulk-users', $action );
			self::assertSame( array( 'subscriber' ), get_userdata( $target_id )->roles );
		} );
		$request = array( 'users' => array( $admin_id, $target_id ), 'new_role' => 'editor' );
		$redirect = admin_url( 'users.php' );
		$update = '';
		$current_user = wp_get_current_user();
		$roles = wp_roles();

		$this->assertSame( add_query_arg( 'update', 'err_admin_role', $redirect ), $controller->promote( $request, $redirect, $update, $current_user, $roles ) );
		$this->assertSame( array( 'administrator' ), get_userdata( $admin_id )->roles );
		$this->assertSame( array( 'editor' ), get_userdata( $target_id )->roles );
	}
}
