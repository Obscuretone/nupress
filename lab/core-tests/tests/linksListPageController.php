<?php

class Tests_Links_List_Page_Controller extends WP_UnitTestCase {
	public function test_bulk_delete_uses_the_existing_selected_count_in_its_redirect() {
		$checked = null;
		$controller = new WP_Admin_Links_List_Page_Controller( static function ( $action ) use ( &$checked ) {
			$checked = $action;
		} );
		$action = 'delete';
		$request = array( 'linkcheck' => array( 999999 ) );

		$this->assertSame( admin_url( 'link-manager.php?deleted=1' ), $controller->bulk_action( $action, $request ) );
		$this->assertSame( 'bulk-bookmarks', $checked );
	}
}
