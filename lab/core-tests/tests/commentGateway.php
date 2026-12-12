<?php
/**
 * @group nupress
 * @group comment
 */
class Tests_Nupress_CommentGateway extends WP_UnitTestCase {
	public function test_comment_url_is_matched_on_the_requested_post() {
		global $wpdb;

		$post_id       = self::factory()->post->create();
		$other_post_id = self::factory()->post->create();
		$author_url    = 'https://example.test/trackback?from=fixture';

		self::factory()->comment->create(
			array(
				'comment_post_ID'    => $post_id,
				'comment_author_url' => $author_url,
				'comment_type'       => 'trackback',
			)
		);

		$this->assertTrue( WP_Comment_Gateway::has_comment_from_url( $wpdb, $post_id, $author_url ) );
		$this->assertFalse( WP_Comment_Gateway::has_comment_from_url( $wpdb, $other_post_id, $author_url ) );
		$this->assertFalse( WP_Comment_Gateway::has_comment_from_url( $wpdb, $post_id, 'https://example.test/other' ) );
	}

	public function test_deleting_a_comment_reparents_its_children_and_removes_metadata() {
		$post_id = self::factory()->post->create();
		$parent_id = self::factory()->comment->create( array( 'comment_post_ID' => $post_id ) );
		$middle_id = self::factory()->comment->create( array( 'comment_post_ID' => $post_id, 'comment_parent' => $parent_id ) );
		$child_id = self::factory()->comment->create( array( 'comment_post_ID' => $post_id, 'comment_parent' => $middle_id ) );
		add_comment_meta( $middle_id, 'nupress_fixture', 'value' );

		$this->assertSame( $middle_id, (int) get_comment( $child_id )->comment_parent );
		$this->assertTrue( wp_delete_comment( $middle_id, true ) );
		$this->assertNull( get_comment( $middle_id ) );
		$this->assertSame( $parent_id, (int) get_comment( $child_id )->comment_parent );
		$this->assertSame( array(), get_comment_meta( $middle_id, 'nupress_fixture' ) );
	}
}
