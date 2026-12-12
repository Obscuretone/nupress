<?php
/**
 * @group nupress
 * @group post
 */
class Tests_Nupress_PostGateway extends WP_UnitTestCase {
	public function test_deleting_a_page_moves_children_and_attachments_to_its_parent() {
		$root_id    = self::factory()->post->create( array( 'post_type' => 'page' ) );
		$parent_id  = self::factory()->post->create( array( 'post_type' => 'page', 'post_parent' => $root_id ) );
		$child_id   = self::factory()->post->create( array( 'post_type' => 'page', 'post_parent' => $parent_id ) );
		$attachment = self::factory()->attachment->create( array( 'post_parent' => $parent_id ) );
		$comment_id = self::factory()->comment->create( array( 'comment_post_ID' => $parent_id ) );
		add_post_meta( $parent_id, 'nupress_fixture', 'value' );

		$this->assertInstanceOf( WP_Post::class, wp_delete_post( $parent_id, true ) );
		$this->assertNull( get_post( $parent_id ) );
		$this->assertSame( $root_id, (int) get_post( $child_id )->post_parent );

		// Attachment reparenting updates the stored row without invalidating its cache.
		wp_cache_delete( $attachment, 'posts' );
		$this->assertSame( $root_id, (int) get_post( $attachment )->post_parent );
		$this->assertNull( get_comment( $comment_id ) );
		$this->assertSame( array(), get_post_meta( $parent_id, 'nupress_fixture' ) );
	}
}
