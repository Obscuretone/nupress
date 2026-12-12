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

	public function test_duplicate_lookup_honors_parent_and_optional_email() {
		global $wpdb;

		$post_id = self::factory()->post->create();
		$id      = self::factory()->comment->create(
			array(
				'comment_post_ID'      => $post_id,
				'comment_author'       => 'Fixture',
				'comment_author_email' => 'author@example.test',
				'comment_content'      => 'Duplicate fixture',
			)
		);

		$this->assertSame( $id, (int) WP_Comment_Gateway::find_duplicate_id( $wpdb, $post_id, 0, 'Fixture', null, 'Duplicate fixture' ) );
		$this->assertSame( $id, (int) WP_Comment_Gateway::find_duplicate_id( $wpdb, $post_id, 0, 'Fixture', 'author@example.test', 'Duplicate fixture' ) );
		$this->assertNull( WP_Comment_Gateway::find_duplicate_id( $wpdb, $post_id, 0, 'Fixture', 'other@example.test', 'Duplicate fixture' ) );
		$this->assertNull( WP_Comment_Gateway::find_duplicate_id( $wpdb, $post_id, $id, 'Fixture', null, 'Duplicate fixture' ) );
	}

	public function test_query_gateway_uses_filtered_clauses_and_retains_the_request() {
		global $wpdb;

		$post_id = self::factory()->post->create();
		$id      = self::factory()->comment->create( array( 'comment_post_ID' => $post_id ) );
		self::factory()->comment->create( array( 'comment_post_ID' => $post_id ) );

		$query  = new WP_Comment_Query();
		$filter = function ( $clauses, $current_query ) use ( $wpdb, $id, $query ) {
			$this->assertSame( $query, $current_query );
			$clauses['where'] .= $wpdb->prepare( " AND {$wpdb->comments}.comment_ID = %d", $id );
			return $clauses;
		};

		add_filter( 'comments_clauses', $filter, 10, 2 );
		try {
			$this->assertSame( array( $id ), $query->query( array( 'post_id' => $post_id, 'fields' => 'ids' ) ) );
			$this->assertStringContainsString( "{$wpdb->comments}.comment_ID = {$id}", $query->request );
		} finally {
			remove_filter( 'comments_clauses', $filter, 10 );
		}
	}
}
