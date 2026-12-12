<?php

class Tests_Install_Page_Controller extends WP_UnitTestCase {
	public function test_mismatched_passwords_return_to_the_form_before_installing() {
		$message = null;
		$controller = new WP_Admin_Install_Page_Controller(
			static function ( $error ) use ( &$message ) {
				$message = $error;
			},
			static function () {
				self::fail( 'Mismatched passwords must never reach the installer.' );
			}
		);
		$post = array(
			'user_name'       => 'fixture-admin',
			'admin_password'  => 'first-fixture-value',
			'admin_password2' => 'second-fixture-value',
			'admin_email'     => 'install@example.test',
		);
		$database = null;
		$language = 'en_US';

		$this->assertNull( $controller->submit( $post, $database, $language ) );
		$this->assertSame( 'Your passwords do not match. Please try again.', $message );
	}
}
