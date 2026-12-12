<?php

/** @group nupress */
class Tests_Nupress_Bulk_Post_Transaction extends WP_UnitTestCase {
	public function test_trash_stops_at_a_post_the_user_cannot_delete() {
		$previous_user = get_current_user_id();
		$author        = self::factory()->user->create( array( 'role' => 'author' ) );
		$own_post      = self::factory()->post->create( array( 'post_author' => $author ) );
		$other_post    = self::factory()->post->create();

		try {
			wp_set_current_user( $author );
			$result = WP_Bulk_Post_Transaction::trash( array( $own_post, $other_post ) );

			$this->assertWPError( $result );
			$this->assertSame( 'trash', get_post_status( $own_post ) );
			$this->assertSame( 'publish', get_post_status( $other_post ) );
		} finally {
			wp_set_current_user( $previous_user );
		}
	}

	public function test_media_delete_cannot_delete_a_regular_post() {
		$previous_user = get_current_user_id();
		$post_id       = self::factory()->post->create();

		try {
			wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
			$result = WP_Bulk_Post_Transaction::delete( array( $post_id ), true );

			$this->assertWPError( $result );
			$this->assertSame( 'publish', get_post_status( $post_id ) );
		} finally {
			wp_set_current_user( $previous_user );
		}
	}
}
