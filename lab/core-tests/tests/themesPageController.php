<?php

class Tests_Themes_Page_Controller extends WP_UnitTestCase {
	public function test_activation_checks_the_nonce_before_rejecting_a_missing_theme() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$nonce_action = null;
		$controller = new WP_Admin_Themes_Page_Controller( static function ( $action ) use ( &$nonce_action ) {
			$nonce_action = $action;
		} );
		$query = array( 'action' => 'activate', 'stylesheet' => 'nupress-missing-theme' );
		$original = get_stylesheet();

		try {
			$controller->handle( $query );
			$this->fail( 'A missing theme should not activate.' );
		} catch ( WPDieException $error ) {
			$this->assertStringContainsString( 'The requested theme does not exist.', $error->getMessage() );
		}

		$this->assertSame( 'switch-theme_nupress-missing-theme', $nonce_action );
		$this->assertSame( $original, get_stylesheet() );
	}
}
