<?php

class Tests_Nupress_Comments_Post_Page_Controller extends WP_UnitTestCase {
	public function test_cookie_action_receives_consent_before_returning_the_comment_redirect() {
		$post       = array( 'redirect_to' => 'https://example.test/post', 'wp-comment-cookies-consent' => 'yes' );
		$submitted  = new WP_Comment( (object) array( 'comment_ID' => 42 ) );
		$author     = new WP_User();
		$cookies    = array();
		$record     = static function ( $comment, $user, $consent ) use ( &$cookies ) {
			$cookies = array( $comment, $user, $consent );
		};
		$controller = new WP_Comments_Post_Page_Controller( $post, static fn () => $submitted, static fn () => $author );

		$cookie_writer_priority = has_action( 'set_comment_cookies', 'wp_set_comment_cookies' );
		if ( false !== $cookie_writer_priority ) {
			remove_action( 'set_comment_cookies', 'wp_set_comment_cookies', $cookie_writer_priority );
		}
		add_action( 'set_comment_cookies', $record, 10, 3 );
		try {
			$comment = $user = $consent = null;
			$result = $controller( $comment, $user, $consent );
			$this->assertSame( array( 'location' => 'https://example.test/post#comment-42' ), $result );
			$this->assertSame( array( $submitted, $author, true ), $cookies );
		} finally {
			remove_action( 'set_comment_cookies', $record, 10 );
			if ( false !== $cookie_writer_priority ) {
				add_action( 'set_comment_cookies', 'wp_set_comment_cookies', $cookie_writer_priority, 3 );
			}
		}
	}
}
