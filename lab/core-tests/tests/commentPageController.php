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

	public function test_already_approved_comment_redirects_without_a_confirmation_form() {
		$controller = new WP_Admin_Comment_Page_Controller(
			array(),
			array(),
			static fn () => null,
			static fn () => null,
			static fn ( $capability, $id ) => 'edit_comment' === $capability && 42 === $id,
			static fn () => null
		);
		$comment = (object) array( 'comment_ID' => 42, 'comment_approved' => '1' );

		$this->assertSame(
			admin_url( 'edit-comments.php?same=42' ),
			$controller->moderation_redirect( 'approve', 42, $comment )
		);
		$this->assertNull( $controller->moderation_redirect( 'trash', 42, $comment ) );
	}
}
