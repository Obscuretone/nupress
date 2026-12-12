<?php

class Tests_Nupress_Xmlrpc_Page_Controller extends WP_UnitTestCase {
	public function test_discovery_returns_a_response_using_the_site_charset() {
		$requested_option = null;
		$controller       = new WP_Xmlrpc_Page_Controller(
			static function ( $option ) use ( &$requested_option ) {
				$requested_option = $option;
				return 'UTF-8';
			},
			static function () {
				throw new LogicException( 'Discovery must not create an XML-RPC server.' );
			}
		);

		$this->assertInstanceOf( WP_Page_Response::class, $controller->discovery() );
		$this->assertSame( 'blog_charset', $requested_option );
	}

	public function test_server_factory_receives_the_filtered_server_class() {
		$filter = static fn () => 'Fixture_Xmlrpc_Server';
		add_filter( 'wp_xmlrpc_server_class', $filter );
		$controller = new WP_Xmlrpc_Page_Controller(
			static function () {
				throw new LogicException( 'Server selection must not read a discovery option.' );
			},
			static fn ( $class ) => (object) array( 'selected_class' => $class )
		);

		$server_class = null;
		try {
			$server = $controller->create_server( $server_class );
			$this->assertSame( 'Fixture_Xmlrpc_Server', $server_class );
			$this->assertSame( $server_class, $server->selected_class );
		} finally {
			remove_filter( 'wp_xmlrpc_server_class', $filter );
		}
	}
}
