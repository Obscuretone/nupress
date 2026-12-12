<?php

/**
 * @group nupress
 * @group comment
 */
class Tests_Nupress_Comment_Moderation_Transaction extends WP_UnitTestCase {
	public function test_bulk_approval_counts_only_comments_the_user_can_edit() {
		$post_id = self::factory()->post->create();
		$comment = self::factory()->comment->create( array( 'comment_post_ID' => $post_id, 'comment_approved' => '0' ) );
		$user_id = get_current_user_id();

		try {
			wp_set_current_user( self::factory()->user->create( array( 'role' => 'subscriber' ) ) );
			$counts = WP_Comment_Moderation_Transaction::apply( 'approve', array( $comment ) );
			$this->assertSame( 0, $counts['approved'] );
			$this->assertSame( '0', get_comment( $comment )->comment_approved );

			wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
			$counts = WP_Comment_Moderation_Transaction::apply( 'approve', array( $comment ) );
			$this->assertSame( 1, $counts['approved'] );
			$this->assertSame( '1', get_comment( $comment )->comment_approved );
		} finally {
			wp_set_current_user( $user_id );
		}
	}
}
