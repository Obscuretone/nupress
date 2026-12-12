<?php

class Tests_Nupress_Network_Site_New_Page_Controller extends WP_UnitTestCase {
	public function test_invalid_form_is_rejected_after_checking_the_nonce() {
		$post       = array( 'blog' => 'invalid' );
		$controller = new WP_Admin_Network_Site_New_Page_Controller(
			$post,
			function ( $action, $field ) {
				$this->assertSame( 'add-blog', $action );
				$this->assertSame( '_wpnonce_add-blog', $field );
			},
			static function () {
				throw new LogicException( 'An invalid form must not create a site.' );
			}
		);

		$database = null;
		$this->expectException( WPDieException::class );
		$this->expectExceptionMessage( 'Cannot create an empty site.' );
		$controller->create( $database );
	}
}
