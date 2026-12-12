<?php

/**
 * @group nupress
 * @group ms-required
 */
class Tests_Nupress_Network_User_Deletion_Transaction extends WP_UnitTestCase {
	public function test_invalid_reassignment_leaves_the_user_and_content_in_place() {
		$site_id = get_current_blog_id();
		$user_id = self::factory()->user->create( array( 'role' => 'author' ) );
		$post_id = self::factory()->post->create( array( 'post_author' => $user_id ) );

		$result = WP_User_Deletion_Transaction::delete_network_users(
			array( $user_id ),
			array( $user_id => array( $site_id => -1 ) ),
			array( $site_id => array( $user_id => 'reassign' ) )
		);

		$this->assertWPError( $result );
		$this->assertSame( 'missing_reassign', $result->get_error_code() );
		$this->assertTrue( is_user_member_of_blog( $user_id, $site_id ) );
		$this->assertSame( $user_id, (int) get_post( $post_id )->post_author );
	}
}
