<?php

class Tests_Plugins_Page_Controller extends WP_UnitTestCase {
	public function test_single_plugin_deactivation_checks_nonce_and_records_recently_active_plugin() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$plugin = 'hello.php';
		update_option( 'active_plugins', array( $plugin ) );
		$controller = new WP_Admin_Plugins_Page_Controller( static function ( $action ) {
			self::assertSame( 'deactivate-plugin_hello.php', $action );
			self::assertContains( 'hello.php', get_option( 'active_plugins' ) );
		} );
		add_filter( 'wp_redirect', '__return_false' );
		$status = 'all';
		$page = 1;
		$search = '';

		if ( headers_sent() ) {
			$this->expectOutputRegex( "/<meta http-equiv='refresh' content='0;url=plugins.php\\?deactivate=true/" );
		}

		$controller->deactivate( $plugin, $status, $page, $search );

		$this->assertNotContains( $plugin, get_option( 'active_plugins' ) );
		$this->assertArrayHasKey( $plugin, get_option( 'recently_activated' ) );
	}
}
