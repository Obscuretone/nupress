<?php

/** @group nupress */
class Tests_Nupress_Post_Link_Transaction extends WP_UnitTestCase {
	public function test_existing_trackback_is_removed_from_the_queue_without_sending_it_again() {
		$url     = 'https://example.org/podcast.mp3';
		$post_id = self::factory()->post->create( array( 'to_ping' => $url, 'pinged' => $url ) );

		do_trackbacks( $post_id );
		clean_post_cache( $post_id );

		$this->assertSame( '', trim( get_post( $post_id )->to_ping ) );
		$this->assertSame( $url, trim( get_post( $post_id )->pinged ) );
	}
}
