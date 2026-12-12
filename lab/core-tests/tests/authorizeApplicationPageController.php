<?php

class Tests_Authorize_Application_Page_Controller extends WP_UnitTestCase {
	public function test_rejection_checks_nonce_and_does_not_create_a_password() {
		$nonce_action = null;
		$controller = new WP_Admin_Authorize_Application_Page_Controller(
			static function ( $action ) use ( &$nonce_action ) {
				$nonce_action = $action;
			},
			static function () {
				self::fail( 'Rejecting authorization must not create a password.' );
			}
		);
		$post = array(
			'action'      => 'authorize_application_password',
			'app_name'    => 'Fixture Application',
			'app_id'      => '',
			'success_url' => '',
			'reject_url'  => '',
			'reject'      => '1',
		);

		$this->assertSame( array( null, '', admin_url() ), $controller->submit( $post ) );
		$this->assertSame( 'authorize_application_password', $nonce_action );
	}
}
