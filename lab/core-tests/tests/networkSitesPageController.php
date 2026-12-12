<?php

class Tests_Nupress_Network_Sites_Page_Controller extends WP_UnitTestCase {
	public function test_archiving_and_unarchiving_update_the_selected_site() {
		$calls      = array();
		$controller = new WP_Admin_Network_Sites_Page_Controller(
			static function ( $id, $field, $value ) use ( &$calls ) {
				$calls[] = array( $id, $field, $value );
			}
		);

		$controller->update_site( 42, 'archiveblog' );
		$controller->update_site( 42, 'unarchiveblog' );

		$this->assertSame( array( array( 42, 'archived', '1' ), array( 42, 'archived', '0' ) ), $calls );
	}
}
