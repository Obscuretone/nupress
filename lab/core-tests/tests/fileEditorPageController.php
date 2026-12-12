<?php

class Tests_File_Editor_Page_Controller extends WP_UnitTestCase {
	public function test_failed_write_retains_editor_content_only_after_nonce_verification() {
		$error = new WP_Error( 'write_failed' );
		$nonce_valid = false;
		$controller = new WP_Admin_File_Editor_Page_Controller(
			static function ( $submission ) use ( $error ) {
				self::assertSame( "/* It's the fixture. */", $submission['newcontent'] );
				return $error;
			},
			static function ( $action, $field, $stop ) use ( &$nonce_valid ) {
				self::assertSame( array( 'edit-plugin_fixture/main.css', 'nonce', false ), array( $action, $field, $stop ) );
				return $nonce_valid;
			}
		);
		$post = wp_slash( array( 'newcontent' => "/* It's the fixture. */" ) );
		$action = static fn () => 'edit-plugin_fixture/main.css';

		$this->assertSame( array( $error, null ), $controller->save( $post, $action ) );
		$nonce_valid = true;
		$this->assertSame( array( $error, "/* It's the fixture. */" ), $controller->save( $post, $action ) );
	}
}
