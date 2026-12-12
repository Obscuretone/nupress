<?php

/**
 * @group ms-required
 */
class Tests_MS_Delete_Site_Page_Controller extends WP_UnitTestCase {
	public function test_only_a_matching_confirmation_link_deletes_the_current_site() {
		$deleted = array();
		$controller = new WP_Admin_MS_Delete_Site_Page_Controller(
			static function ( $site_id ) use ( &$deleted ) {
				$deleted[] = $site_id;
			},
			static function () {
				self::fail( 'Following an email confirmation link should not check the form nonce.' );
			}
		);

		update_option( 'delete_blog_hash', 'fixture-hash' );
		$controller->confirm_deletion( array() );
		$this->assertSame( array(), $deleted );

		try {
			$controller->confirm_deletion( array( 'h' => 'stale-hash' ) );
			$this->fail( 'A stale link must terminate the request.' );
		} catch ( WPDieException $exception ) {
			$this->assertStringContainsString( 'the link you clicked is stale', $exception->getMessage() );
		}
		$this->assertSame( array(), $deleted );

		try {
			$controller->confirm_deletion( array( 'h' => 'fixture-hash' ) );
			$this->fail( 'A valid link must terminate the request.' );
		} catch ( WPDieException $exception ) {
			$this->assertStringContainsString( 'your site has been deleted', $exception->getMessage() );
		}
		$this->assertSame( array( get_current_blog_id() ), $deleted );
	}
}
