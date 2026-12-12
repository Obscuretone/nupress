<?php

class Tests_Nupress_Network_Site_Info_Page_Controller extends WP_UnitTestCase {
	public function test_nonce_is_checked_before_switching_to_the_selected_site() {
		$current_site = get_current_blog_id();
		$controller   = new WP_Admin_Network_Site_Info_Page_Controller(
			function ( $action ) use ( $current_site ) {
				$this->assertSame( 'edit-site', $action );
				$this->assertSame( $current_site, get_current_blog_id() );
				throw new RuntimeException( 'Rejected fixture request.' );
			}
		);

		$site = new WP_Site( (object) array( 'blog_id' => 42 ) );
		$post = array();

		$this->expectException( RuntimeException::class );
		$this->expectExceptionMessage( 'Rejected fixture request.' );
		$controller->save( 42, $site, false, 'http', $post );
	}
}
