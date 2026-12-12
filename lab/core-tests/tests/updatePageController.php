<?php

class Tests_Update_Page_Controller extends WP_UnitTestCase {
	public function test_bulk_selection_decodes_query_items_after_checking_its_nonce() {
		$user_id = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $user_id );
		if ( is_multisite() ) {
			grant_super_admin( $user_id );
		}
		add_filter( 'file_mod_allowed', '__return_true' );
		$checked = null;
		$controller = new WP_Admin_Update_Page_Controller( static function ( $action ) use ( &$checked ) {
			$checked = $action;
		} );
		$query = array( 'plugins' => 'hello.php,example%2Fexample.php' );
		$post = array( 'checked' => array( 'ignored.php' ) );

		try {
			$this->assertSame( array( 'hello.php', 'example/example.php' ), $controller->bulk_selection( 'plugins', $query, $post ) );
			$this->assertSame( 'bulk-update-plugins', $checked );
		} finally {
			if ( is_multisite() ) {
				revoke_super_admin( $user_id );
			}
		}
	}

	public function test_plugin_upload_rejects_a_non_archive_after_checking_its_nonce() {
		$user_id = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $user_id );
		if ( is_multisite() ) {
			grant_super_admin( $user_id );
		}
		add_filter( 'file_mod_allowed', '__return_true' );
		$checked = null;
		$controller = new WP_Admin_Update_Page_Controller( static function ( $action ) use ( &$checked ) {
			$checked = $action;
		} );
		$files = array( 'pluginzip' => array( 'name' => 'fixture.txt' ) );

		try {
			try {
				$controller->prepare_plugin_upload( $files );
				$this->fail( 'A non-archive upload must be rejected.' );
			} catch ( WPDieException $error ) {
				$this->assertStringContainsString( 'Only .zip archives may be uploaded.', $error->getMessage() );
			}
			$this->assertSame( 'plugin-upload', $checked );
		} finally {
			if ( is_multisite() ) {
				revoke_super_admin( $user_id );
			}
		}
	}
}
