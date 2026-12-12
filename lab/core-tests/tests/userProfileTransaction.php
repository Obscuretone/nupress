<?php

/** @group nupress */
class Tests_Nupress_User_Profile_Transaction extends WP_UnitTestCase {
	public function test_email_confirmation_consumes_only_a_matching_request() {
		global $wpdb;

		$user_id = self::factory()->user->create();
		$user    = get_userdata( $user_id );
		$request = array( 'hash' => 'test-confirmation', 'newemail' => 'updated@example.org' );
		update_user_meta( $user_id, '_new_email', $request );

		$this->assertFalse( WP_User_Profile_Transaction::confirm_email_change( $wpdb, $user, 'wrong-token' ) );
		$this->assertSame( $request, get_user_meta( $user_id, '_new_email', true ) );
		$this->assertTrue( WP_User_Profile_Transaction::confirm_email_change( $wpdb, $user, $request['hash'] ) );
		$this->assertSame( $request['newemail'], get_userdata( $user_id )->user_email );
		$this->assertFalse( metadata_exists( 'user', $user_id, '_new_email' ) );
	}
}
