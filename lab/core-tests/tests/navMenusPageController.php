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

	public function test_moving_an_item_down_and_back_up_preserves_menu_hierarchy() {
		$nonce_actions = array();
		$controller = new WP_Admin_Nav_Menus_Page_Controller( static function ( $action ) use ( &$nonce_actions ) {
			$nonce_actions[] = $action;
		} );
		$menu = wp_create_nav_menu( 'Controller Move Menu' );
		$first = wp_update_nav_menu_item( $menu, 0, array(
			'menu-item-title'    => 'First',
			'menu-item-url'      => 'https://example.test/first',
			'menu-item-type'     => 'custom',
			'menu-item-status'   => 'publish',
			'menu-item-position' => 1,
		) );
		$second = wp_update_nav_menu_item( $menu, 0, array(
			'menu-item-title'    => 'Second',
			'menu-item-url'      => 'https://example.test/second',
			'menu-item-type'     => 'custom',
			'menu-item-status'   => 'publish',
			'menu-item-position' => 2,
		) );
		$request = array( 'menu' => $menu, 'menu-item' => $first );

		$controller->move_item_down( $request );
		$this->assertSame( $second, (int) get_post_meta( $first, '_menu_item_menu_item_parent', true ) );
		$this->assertSame( 2, (int) get_post( $first )->menu_order );

		$controller->move_item_up( $request );
		$this->assertSame( 0, (int) get_post_meta( $first, '_menu_item_menu_item_parent', true ) );
		$this->assertSame( 1, (int) get_post( $first )->menu_order );
		$this->assertSame( array( 'move-menu_item', 'move-menu_item' ), $nonce_actions );
	}
}
