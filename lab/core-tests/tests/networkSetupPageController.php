<?php

class Tests_Network_Setup_Page_Controller extends WP_UnitTestCase {
	public function test_only_a_standalone_wildcard_dns_error_allows_configuration_to_be_shown() {
		$result = new WP_Error( 'no_wildcard_dns', 'Wildcard DNS unavailable.' );
		$install_count = 0;
		$controller = new WP_Admin_Network_Setup_Page_Controller(
			static fn () => false,
			static fn () => 'example.org',
			static function () use ( &$install_count ) {
				++$install_count;
			},
			static function () use ( $result, &$install_count ) {
				self::assertGreaterThan( 0, $install_count );
				return $result;
			}
		);
		$post = array( 'email' => 'admin@example.org', 'sitename' => 'Test Network' );

		$this->assertSame( array( true, $result ), $controller->setup( true, $post ) );

		$result->add( 'another_error', 'Another setup error.' );
		$this->assertSame( array( false, $result ), $controller->setup( true, $post ) );
		$this->assertSame( 2, $install_count );
	}
}
