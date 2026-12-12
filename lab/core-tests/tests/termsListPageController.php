<?php

class Tests_Terms_List_Page_Controller extends WP_UnitTestCase {
	public function test_legacy_edit_action_returns_the_direct_term_editor_url() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$id = self::factory()->term->create( array( 'taxonomy' => 'post_tag' ) );
		$table = $this->createMock( WP_Terms_List_Table::class );
		$table->method( 'current_action' )->willReturn( 'edit' );
		$controller = new WP_Admin_Terms_List_Page_Controller( static function () {
			self::fail( 'Opening the existing editor does not submit a write action.' );
		} );
		$request = array( 'tag_ID' => $id );
		$post = array();
		$taxonomy = 'post_tag';
		$tax = get_taxonomy( $taxonomy );
		$post_type = 'post';
		$referer = admin_url( 'edit-tags.php?taxonomy=post_tag' );
		$location = false;

		$this->assertTrue( $controller->handle( $table, $request, $post, $tax, $taxonomy, $post_type, $referer, $location ) );
		$this->assertSame( get_edit_term_link( $id, $taxonomy, $post_type ), $location );
	}
}
