<?php

class Tests_Nupress_Links_Opml_Page_Controller extends WP_UnitTestCase {
	public function test_uses_request_category_and_returns_the_response() {
		$category_args = array();
		$bookmark_args = array();
		$controller    = new WP_Links_Opml_Page_Controller(
			array( 'link_cat' => '%32%37' ),
			static function ( $args ) use ( &$category_args ) {
				$category_args[] = $args;
				return array( (object) array( 'term_id' => 27, 'name' => 'Selected links' ) );
			},
			static function ( $args ) use ( &$bookmark_args ) {
				$bookmark_args[] = $args;
				return array();
			}
		);

		$response = $controller();

		$this->assertInstanceOf( WP_Page_Response::class, $response );
		$this->assertSame(
			array( array( 'taxonomy' => 'link_category', 'hierarchical' => 0, 'include' => 27 ) ),
			$category_args
		);
		$this->assertSame( array( array( 'category' => 27 ) ), $bookmark_args );
	}
}
