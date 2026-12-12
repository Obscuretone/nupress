<?php

/** @group ms-required */
class Tests_Nupress_Network_Site_Themes_Page_Controller extends WP_UnitTestCase {
	public function test_bulk_enable_without_a_selection_returns_the_existing_error() {
		$controller = new WP_Admin_Network_Site_Themes_Page_Controller(
			function ( $action ) {
				$this->assertSame( 'bulk-themes', $action );
			}
		);
		$site = get_current_blog_id();
		$action = 'enable-selected';
		$query = $post = array();

		$url = $controller->update( $site, $action, 'site-themes.php', $query, $post );

		$this->assertSame( "site-themes.php?id=$site&error=none", $url );
		$this->assertSame( $site, get_current_blog_id() );
		$this->assertFalse( ms_is_switched() );
	}
}
