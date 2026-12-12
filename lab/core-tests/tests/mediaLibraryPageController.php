<?php

class Tests_Media_Library_Page_Controller extends WP_UnitTestCase {
	public function test_list_mode_is_saved_and_an_invalid_mode_preserves_it() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'author' ) ) );
		$controller = new WP_Admin_Media_Library_Page_Controller( static function () {
			self::fail( 'Changing the list preference does not submit a bulk action.' );
		} );
		$query = array( 'mode' => 'list' );
		$mode = null;

		$controller->select_mode( $query, $mode );
		$this->assertSame( 'list', $mode );
		$this->assertSame( 'list', get_user_option( 'media_library_mode' ) );

		$query['mode'] = 'unsupported';
		$controller->select_mode( $query, $mode );
		$this->assertSame( 'list', $mode );
	}
}
