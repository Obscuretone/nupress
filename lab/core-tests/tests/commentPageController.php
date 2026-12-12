<?php

class Tests_Nupress_Comment_Page_Controller extends WP_UnitTestCase {
	public function test_save_checks_nonce_before_editing_and_returns_the_comment_anchor() {
		$calls      = array();
		$controller = new WP_Admin_Comment_Page_Controller(
			array(),
			array( 'comment_ID' => '42', 'comment_post_ID' => '7' ),
			static function ( $action ) use ( &$calls ) {
				$calls[] = $action;
			},
			static fn () => null,
			static fn () => true,
			static function () use ( &$calls ) {
				$calls[] = 'edit_comment';
				return 42;
			}
		);

		$id = 0;
		$this->assertSame( 'edit-comments.php?p=7#comment-42', $controller->save( $id ) );
		$this->assertSame( 42, $id );
		$this->assertSame( array( 'update-comment_42', 'edit_comment' ), $calls );
	}
}
