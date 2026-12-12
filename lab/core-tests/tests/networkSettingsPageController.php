<?php

class Tests_Nupress_Network_Settings_Page_Controller extends WP_UnitTestCase {
	public function test_save_checks_nonce_and_persists_only_settings_fields() {
		$post       = array( 'site_name' => 'Fixture Network', 'ignored' => 'must not be saved' );
		$calls      = array();
		$controller = new WP_Admin_Network_Settings_Page_Controller(
			$post,
			static function ( $action ) use ( &$calls ) {
				$calls[] = $action;
			},
			static function ( $name, $value ) use ( &$calls ) {
				$calls[$name] = $value;
			}
		);

		$redirect = $controller->save();

		$this->assertSame( 'siteoptions', $calls[0] );
		$this->assertSame( 'Fixture Network', $calls['site_name'] );
		$this->assertSame( 'no', $post['registrationnotification'] );
		$this->assertSame( array(), $calls['menu_items'] );
		$this->assertArrayNotHasKey( 'ignored', $calls );
		$this->assertStringContainsString( 'settings.php?updated=true', $redirect );
	}
}
