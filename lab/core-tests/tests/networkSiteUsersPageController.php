<?php

class Tests_Nupress_Network_Site_Users_Page_Controller extends WP_UnitTestCase {
	public function test_adding_an_existing_user_requires_a_username_and_checks_the_nonce() {
		$controller = new WP_Admin_Network_Site_Users_Page_Controller(
			function ( $action, $field ) {
				$this->assertSame( 'add-user', $action );
				$this->assertSame( '_wpnonce_add-user', $field );
			}
		);
		$request = $query = $post = array();

		$this->assertSame(
			'site-users.php?id=42&update=err_add_notfound',
			$controller->update( 42, 'adduser', 'site-users.php?id=42', $request, $query, $post )
		);
	}
}
