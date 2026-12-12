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
}
