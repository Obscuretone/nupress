<?php

class Tests_Nupress_Network_Site_Settings_Page_Controller extends WP_UnitTestCase {
	public function test_save_checks_nonce_before_updating_the_selected_site() {
		$calls = array();
		$controller = new WP_Admin_Network_Site_Settings_Page_Controller(
			static function ( $action ) use ( &$calls ) {
				$calls[] = $action;
			},
			static function ( $id, $options ) use ( &$calls ) {
				$calls[] = array( $id, $options );
			}
		);
		$options = array( 'blogname' => 'Fixture Site' );

		$this->assertSame( 'site-settings.php?update=updated&id=7', $controller->save( 7, $options ) );
		$this->assertSame( array( 'edit-site', array( 7, $options ) ), $calls );
	}
}
