<?php

class Tests_Nupress_Async_Upload_Page_Controller extends WP_UnitTestCase {
	public function test_upload_error_uses_filename_after_filter() {
		$files = array( 'async-upload' => array( 'name' => 'original.jpg' ) );
		$controller = new WP_Admin_Async_Upload_Page_Controller(
			array(),
			$files,
			'__return_true'(...),
			'__return_null'(...),
			'__return_true'(...),
			static function () use ( &$files ) {
				$files['async-upload']['name'] = 'filtered.jpg';
				return new WP_Error( 'upload_error', 'Fixture error' );
			},
			static function () use ( &$files ) {
				return $files;
			}
		);

		$post = null;
		$this->assertStringContainsString( 'filtered.jpg', get_echo( $controller( $post )->send(...) ) );
	}

	public function test_short_upload_checks_nonce_and_uses_only_editable_parent() {
		$calls      = array();
		$controller = new WP_Admin_Async_Upload_Page_Controller(
			array( 'post_id' => '24', 'short' => 1 ),
			array(),
			static fn ( $capability ) => 'upload_files' === $capability,
			static fn ( $id ) => (object) array( 'ID' => $id ),
			static function ( $action ) use ( &$calls ) {
				$calls[] = $action;
			},
			static function ( $field, $parent ) use ( &$calls ) {
				$calls[] = array( $field, $parent );
				return 81;
			}
		);

		$post     = null;
		$response = $controller( $post );
		$this->assertSame( array( 'media-form', array( 'async-upload', 0 ) ), $calls );

		ob_start();
		try {
			$response->send();
			$this->assertSame( '81', ob_get_contents() );
		} finally {
			ob_end_clean();
		}
	}
}
