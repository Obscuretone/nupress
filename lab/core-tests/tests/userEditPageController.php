<?php

class Tests_User_Edit_Page_Controller extends WP_UnitTestCase {
	public function test_dismissing_pending_email_checks_nonce_before_removing_it() {
		global $wpdb;

		$user = self::factory()->user->create_and_get();
		update_user_meta( $user->ID, '_new_email', array( 'newemail' => 'pending@example.test' ) );
		$checked = null;
		$controller = new WP_Admin_User_Edit_Page_Controller( true, static function ( $action ) use ( $user, &$checked ) {
			$checked = $action;
			self::assertNotEmpty( get_user_meta( $user->ID, '_new_email', true ) );
		} );
		add_filter( 'wp_redirect', '__return_false' );
		$query = array( 'dismiss' => $user->ID . '_new_email' );

		$this->assertTrue( $controller->handle_email_change( $wpdb, $user, $query ) );
		$this->assertSame( 'dismiss-' . $user->ID . '_new_email', $checked );
		$this->assertSame( '', get_user_meta( $user->ID, '_new_email', true ) );
	}
}
