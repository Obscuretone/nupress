<?php

class Tests_Privacy_Settings_Page_Controller extends WP_UnitTestCase {
	public function test_create_checks_nonce_before_creating_and_selecting_a_draft() {
		$page_id = self::factory()->post->create( array( 'post_type' => 'page', 'post_status' => 'draft' ) );
		$nonce_action = null;
		$controller = new WP_Admin_Privacy_Settings_Page_Controller(
			static function ( $action ) use ( &$nonce_action ) {
				$nonce_action = $action;
			},
			static function ( $post, $return_error ) use ( &$nonce_action, $page_id ) {
				self::assertSame( 'create-privacy-page', $nonce_action );
				self::assertSame( 'draft', $post['post_status'] );
				self::assertSame( 'page', $post['post_type'] );
				self::assertTrue( $return_error );
				return $page_id;
			}
		);
		$action = 'create-privacy-page';
		$post = array();

		$this->assertSame(
			admin_url( 'post.php?post=' . $page_id . '&action=edit' ),
			$controller->update_policy( $action, $post )
		);
		$this->assertSame( $page_id, (int) get_option( 'wp_page_for_privacy_policy' ) );
	}
}
