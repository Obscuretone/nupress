<?php

class Tests_Nupress_Signup_Page_Controller extends WP_UnitTestCase {
	public function test_disallowed_signup_stages_return_the_matching_notice() {
		$post          = array( 'signup_for' => 'user' );
		$controller    = new WP_Signup_Page_Controller( $post );
		$active_signup = 'blog';

		$this->assertSame(
			'User registration has been disabled.',
			$controller->render_stage( 'validate-user-signup', $active_signup, null )
		);

		$active_signup = 'user';
		$this->assertSame(
			'Site registration has been disabled.',
			$controller->render_stage( 'validate-blog-signup', $active_signup, null )
		);
	}
}
