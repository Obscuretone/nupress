<?php

class Tests_Nupress_Network_Sites_Page_Controller extends WP_UnitTestCase {
	public function test_archiving_and_unarchiving_update_the_selected_site() {
		$calls      = array();
		$controller = new WP_Admin_Network_Sites_Page_Controller(
			static function ( $id, $field, $value ) use ( &$calls ) {
				$calls[] = array( $id, $field, $value );
			},
			static fn () => null,
			static fn () => null
		);

		$controller->update_site( 42, 'archiveblog' );
		$controller->update_site( 42, 'unarchiveblog' );

		$this->assertSame( array( array( 42, 'archived', '1' ), array( 42, 'archived', '0' ) ), $calls );
	}

	/** @group ms-required */
	public function test_bulk_delete_checks_nonce_and_preserves_the_main_site() {
		$calls      = array();
		$controller = new WP_Admin_Network_Sites_Page_Controller(
			static fn () => null,
			static function ( $action ) use ( &$calls ) {
				$calls[] = $action;
			},
			static function () {
				throw new LogicException( 'The main site must never be deleted.' );
			}
		);
		$post = array( 'site_ids' => array( get_main_site_id() ) );

		$this->assertSame( '', $controller->delete_sites( $post ) );
		$this->assertSame( array( 'ms-delete-sites' ), $calls );
	}
}
