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

	public function test_creating_a_menu_checks_nonce_and_returns_its_editor_url() {
		$nonce = null;
		$controller = new WP_Admin_Nav_Menus_Page_Controller( static function ( $action, $field ) use ( &$nonce ) {
			$nonce = array( $action, $field );
		} );
		$request = array();
		$post = array( 'menu-name' => 'Controller Test Menu' );
		$id = 0;
		$title = '';
		$locations = array();
		$assignments = array();
		$messages = array();

		$redirect = $controller->save_menu( $request, $post, $id, $title, $locations, $assignments, $messages );

		$this->assertSame( array( 'update-nav_menu', 'update-nav-menu-nonce' ), $nonce );
		$this->assertGreaterThan( 0, $id );
		$this->assertSame( 'Controller Test Menu', wp_get_nav_menu_object( $id )->name );
		$this->assertSame( $title, wp_get_nav_menu_object( $id )->name );
		$this->assertSame( admin_url( 'nav-menus.php?menu=' . $id ), $redirect );
	}
}
