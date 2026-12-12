<?php

class Tests_Post_Page_Controller extends WP_UnitTestCase {
	public function test_post_trash_restore_and_delete_actions_use_their_own_nonces() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$post_id = self::factory()->post->create( array( 'post_status' => 'draft' ) );
		$type = get_post_type_object( 'post' );
		$sendback = admin_url( 'edit.php' );
		$nonce_actions = array();
		$controller = new WP_Admin_Post_Page_Controller(
			static function ( $action ) use ( &$nonce_actions ) {
				$nonce_actions[] = $action;
			}
		);

		$post = get_post( $post_id );
		$this->assertSame( add_query_arg( array( 'trashed' => 1, 'ids' => $post_id ), $sendback ), $controller->trash( $post_id, $post, $type, $sendback ) );
		$this->assertSame( 'trash', get_post_status( $post_id ) );

		$post = get_post( $post_id );
		$restored_url = add_query_arg( array( 'untrashed' => 1, 'ids' => $post_id ), $sendback );
		$this->assertSame( $restored_url, $controller->untrash( $post_id, $post, $type, $sendback ) );
		$this->assertSame( 'draft', get_post_status( $post_id ) );

		$post = get_post( $post_id );
		$sendback = admin_url( 'edit.php' );
		$this->assertSame( add_query_arg( 'deleted', 1, $sendback ), $controller->delete( $post_id, $post, $type, $sendback ) );
		$this->assertNull( get_post( $post_id ) );
		$this->assertSame( array( "trash-post_$post_id", "untrash-post_$post_id", "delete-post_$post_id" ), $nonce_actions );
	}

	public function test_custom_fields_preference_toggles_after_its_nonce_check() {
		$user_id = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $user_id );
		$nonce_checks = 0;
		$controller = new WP_Admin_Post_Page_Controller(
			static function ( $action, $field ) use ( &$nonce_checks ) {
				self::assertSame( 'toggle-custom-fields', $action );
				self::assertSame( 'toggle-custom-fields-nonce', $field );
				++$nonce_checks;
			}
		);

		$controller->toggle_custom_fields();
		$this->assertTrue( (bool) get_user_meta( $user_id, 'enable_custom_fields', true ) );
		$controller->toggle_custom_fields();
		$this->assertFalse( (bool) get_user_meta( $user_id, 'enable_custom_fields', true ) );
		$this->assertSame( 2, $nonce_checks );
	}

	public function test_quick_draft_ends_the_request_when_the_user_cannot_create_posts() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'subscriber' ) ) );
		$controller = new WP_Admin_Post_Page_Controller( static function () {
			self::fail( 'A user without permission should never reach the save nonce check.' );
		} );
		$request = array( '_wpnonce' => wp_create_nonce( 'add-post' ) );
		$post_data = array();
		$post = null;

		$this->assertSame( array( true, null ), $controller->save_quick_draft( $request, $post_data, $post ) );
		$this->assertSame( array(), $post_data );
	}

	public function test_taking_the_edit_lock_checks_the_nonce_before_storing_the_owner() {
		$user_id = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $user_id );
		$post_id = self::factory()->post->create();
		$controller = new WP_Admin_Post_Page_Controller(
			static function ( $action ) use ( $post_id ) {
				self::assertSame( "lock-post_$post_id", $action );
				self::assertSame( '', get_post_meta( $post_id, '_edit_lock', true ) );
			}
		);

		$this->assertSame( get_edit_post_link( $post_id, 'url' ), $controller->take_edit_lock( $post_id ) );
		$lock = explode( ':', get_post_meta( $post_id, '_edit_lock', true ) );
		$this->assertSame( $user_id, (int) $lock[1] );
	}
}
