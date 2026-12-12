<?php

class Tests_Comments_List_Page_Controller extends WP_UnitTestCase {
	public function test_bulk_trash_checks_nonce_and_carries_selected_ids_in_the_redirect() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$post_id = self::factory()->post->create();
		$id = self::factory()->comment->create( array( 'comment_post_ID' => $post_id ) );
		$checked = null;
		$controller = new WP_Admin_Comments_List_Page_Controller( static function ( $action ) use ( &$checked, $id ) {
			$checked = $action;
			self::assertNotSame( 'trash', wp_get_comment_status( $id ) );
		} );
		$action = 'trash';
		$request = array( 'ids' => (string) $id );
		$ids = array();
		$page = 2;

		$url = $controller->bulk_action( $action, $request, $ids, $page );
		parse_str( wp_parse_url( $url, PHP_URL_QUERY ), $query );

		$this->assertSame( 'bulk-comments', $checked );
		$this->assertSame( 'trash', wp_get_comment_status( $id ) );
		$this->assertSame( (string) $id, $query['ids'] );
		$this->assertSame( '1', $query['trashed'] );
		$this->assertSame( '2', $query['paged'] );
	}
}
