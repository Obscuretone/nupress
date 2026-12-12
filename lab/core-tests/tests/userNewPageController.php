<?php

class Tests_User_New_Page_Controller extends WP_UnitTestCase {
	public function test_missing_existing_account_checks_nonce_and_redirects_to_the_add_form() {
		$checked = null;
		$controller = new WP_Admin_User_New_Page_Controller( static function ( $action, $field ) use ( &$checked ) {
			$checked = array( $action, $field );
		} );
		$request = array( 'email' => 'missing-user@example.test' );
		$post = array();
		$site = get_current_blog_id();

		$this->assertSame( 'user-new.php?update=does_not_exist', $controller->add_existing( $request, $post, $site ) );
		$this->assertSame( array( 'add-user', '_wpnonce_add-user' ), $checked );
	}
}
