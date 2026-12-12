<?php

class Tests_Nupress_Link_Page_Controller extends WP_UnitTestCase {
	public function test_add_checks_the_nonce_before_calling_the_link_writer() {
		$calls      = array();
		$controller = new WP_Admin_Link_Page_Controller(
			'add',
			'link-manager.php',
			array(),
			array(),
			static function ( $action ) use ( &$calls ) {
				$calls[] = $action;
			},
			static function () use ( &$calls ) {
				$calls[] = 'add_link';
				return false;
			}
		);

		$id = 0;
		$this->assertArrayHasKey( 'redirect', $controller( $id, array() ) );
		$this->assertSame( array( 'add-bookmark', 'add_link' ), $calls );
	}
}
