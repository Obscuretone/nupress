<?php

class Tests_Posts_List_Page_Controller extends WP_UnitTestCase {
	public function test_empty_selection_checks_nonce_and_preserves_pagination() {
		$checked = null;
		$controller = new WP_Admin_Posts_List_Page_Controller( static function ( $action ) use ( &$checked ) {
			$checked = $action;
		} );
		$action = 'trash';
		$request = array();
		$query = array();
		$parent = 'edit.php';
		$page = 3;
		$new_file = 'post-new.php';
		$type = 'post';

		$this->assertSame( admin_url( 'edit.php?paged=3' ), $controller->bulk_action( $action, $request, $query, $parent, $page, $new_file, $type ) );
		$this->assertSame( 'bulk-posts', $checked );
	}
}
