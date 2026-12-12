<?php

/** @group ms-required */
class Tests_Nupress_Network_Upgrade_Page_Controller extends WP_UnitTestCase {
	public function test_batch_uses_requested_offset_and_does_not_call_transport_for_an_empty_batch() {
		$query = array();
		$controller = new WP_Admin_Network_Upgrade_Page_Controller(
			123,
			static function ( $args ) use ( &$query ) {
				$query = $args;
				return array();
			},
			static function () {
				throw new LogicException( 'An empty batch has no site to request.' );
			}
		);
		$error = null;
		$response = $controller( 'upgrade', array( 'n' => '10' ), $error );

		$this->assertInstanceOf( WP_Page_Response::class, $response );
		$this->assertSame( 10, $query['offset'] );
		$this->assertSame( 5, $query['number'] );
		$this->assertNull( $error );
	}
}
