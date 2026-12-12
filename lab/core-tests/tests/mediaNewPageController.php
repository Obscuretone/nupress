<?php

class Tests_Nupress_Media_New_Page_Controller extends WP_UnitTestCase {
	public function test_form_uses_an_editable_post_and_ignores_an_uneditable_one() {
		$get_post = static fn ( $id ) => (object) array( 'ID' => $id );
		$can      = static fn ( $capability, $id = null ) => 'upload_files' === $capability || 23 === $id;

		$editable = new WP_Admin_Media_New_Page_Controller( array( 'post_id' => '23' ), array(), array(), $can, $get_post );
		$denied   = new WP_Admin_Media_New_Page_Controller( array( 'post_id' => '24' ), array(), array(), $can, $get_post );

		$this->assertSame( 23, $editable() );
		$this->assertSame( 0, $denied() );
	}

	public function test_submitted_form_returns_the_redirect_result() {
		$controller = new WP_Admin_Media_New_Page_Controller(
			array(),
			array( 'html-upload' => 'Upload' ),
			array(),
			static fn () => true,
			static fn () => null
		);

		$this->assertNull( $controller() );
	}
}
