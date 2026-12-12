<?php
/**
 * @group nupress
 * @group user
 */
class Tests_Nupress_UserGateway extends WP_UnitTestCase {
	public function test_email_update_refreshes_a_warmed_user_lookup() {
		$old_email = 'gateway-before@example.test';
		$new_email = 'gateway-after@example.test';
		$id        = self::factory()->user->create( array( 'user_email' => $old_email ) );

		$this->assertSame( $id, get_user_by( 'email', $old_email )->ID );
		$this->assertSame( $id, wp_update_user( array( 'ID' => $id, 'user_email' => $new_email ) ) );

		$this->assertFalse( get_user_by( 'email', $old_email ) );
		$this->assertSame( $id, get_user_by( 'email', $new_email )->ID );
		$this->assertSame( $new_email, get_userdata( $id )->user_email );
	}
}
