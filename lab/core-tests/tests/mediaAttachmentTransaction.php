<?php

/** @group nupress */
class Tests_Nupress_Media_Attachment_Transaction extends WP_UnitTestCase {
	public function test_attaching_and_detaching_refreshes_the_attachment_parent() {
		global $wpdb;

		$previous_user = get_current_user_id();
		$post_id       = self::factory()->post->create();
		$attachment_id = self::factory()->attachment->create();

		try {
			wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
			$this->assertSame( 0, (int) get_post( $attachment_id )->post_parent );

			$this->assertSame( 1, WP_Media_Attachment_Transaction::change_parent( $wpdb, array( $attachment_id ), $post_id ) );
			$this->assertSame( $post_id, (int) get_post( $attachment_id )->post_parent );

			$this->assertSame( 1, WP_Media_Attachment_Transaction::change_parent( $wpdb, array( $attachment_id ), $post_id, 'detach' ) );
			$this->assertSame( 0, (int) get_post( $attachment_id )->post_parent );
		} finally {
			wp_set_current_user( $previous_user );
		}
	}
}
