<?php

class Tests_Setup_Config_Page_Controller extends WP_UnitTestCase {
	public function test_invalid_prefix_is_rejected_before_the_database_is_replaced() {
		global $wpdb, $wp_locale;

		$database = $wpdb;
		$locale = $wp_locale;
		$controller = new WP_Admin_Setup_Config_Page_Controller();
		$post = array( 'dbname' => '', 'uname' => '', 'pwd' => '', 'dbhost' => '', 'prefix' => 'bad-prefix' );
		$request = array();
		$config = array();
		$language = '';

		try {
			$controller->configure( $post, $request, $config, $language );
			$this->fail( 'An invalid prefix must terminate setup.' );
		} catch ( WPDieException $exception ) {
			$this->assertStringContainsString( 'Table Prefix', $exception->getMessage() );
			$this->assertStringContainsString( 'numbers, letters, and underscores', $exception->getMessage() );
			$this->assertSame( $database, $wpdb );
		} finally {
			$wp_locale = $locale;
		}
	}
}
