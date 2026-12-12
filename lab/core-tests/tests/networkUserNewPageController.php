<?php

/** @group ms-required */
class Tests_Nupress_Network_User_New_Page_Controller extends WP_UnitTestCase {
	public function test_invalid_signup_preserves_validation_errors_for_the_form() {
		wp_set_current_user( self::factory()->user->create() );
		grant_super_admin( get_current_user_id() );

		$calls      = array();
		$validation = new WP_Error( 'invalid_email', 'Synthetic invalid email.' );
		$controller = new WP_Admin_Network_User_New_Page_Controller(
			static function ( $action, $field ) use ( &$calls ) {
				$calls[] = array( $action, $field );
			},
			static function ( $username, $email ) use ( &$calls, $validation ) {
				$calls[] = array( $username, $email );
				return array( 'errors' => $validation );
			}
		);
		$post = array( 'user' => array( 'username' => 'fixture-user', 'email' => 'invalid' ) );
		$errors = null;

		$this->assertNull( $controller->create( $post, $errors ) );
		$this->assertSame( $validation, $errors );
		$this->assertSame(
			array( array( 'add-user', '_wpnonce_add-user' ), array( 'fixture-user', 'invalid' ) ),
			$calls
		);
	}
}
