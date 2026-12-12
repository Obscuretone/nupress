<?php

class Tests_Nupress_Trackback_Page_Controller extends WP_UnitTestCase {
	public function test_missing_trackback_post_id_returns_the_protocol_error() {
		$controller = new WP_Trackback_Page_Controller(
			array(),
			array(),
			'/wp-trackback.php',
			function ( $error, $message ) {
				$this->assertSame( 1, $error );
				$this->expectExceptionMessage( 'I really need an ID for this to work.' );
				throw new RuntimeException( $message );
			}
		);

		$database = null;
		$post_id  = null;
		$this->expectException( RuntimeException::class );
		$controller( $database, array(), $post_id );
	}
}
