<?php

class Tests_Nav_Menus_Page_Controller extends WP_UnitTestCase {
	public function test_saving_menu_locations_checks_nonce_and_preserves_other_locations() {
		$checked = null;
		$controller = new WP_Admin_Nav_Menus_Page_Controller( static function ( $action ) use ( &$checked ) {
			$checked = $action;
		} );
		$post = array( 'menu-locations' => array( 'primary' => '13' ) );
		$locations = array( 'footer' => 7 );
		$messages = array();

		$controller->update_locations( $post, $locations, $messages );

		$this->assertSame( 'save-menu-locations', $checked );
		$this->assertSame( array( 'footer' => 7, 'primary' => 13 ), get_theme_mod( 'nav_menu_locations' ) );
		$this->assertCount( 1, $messages );
	}
}
