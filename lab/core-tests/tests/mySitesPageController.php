<?php

class Tests_Nupress_My_Sites_Page_Controller extends WP_UnitTestCase {
	public function test_primary_site_update_checks_nonce_before_looking_up_and_saving_the_site() {
		$calls      = array();
		$controller = new WP_Admin_My_Sites_Page_Controller(
			static function ( $action ) use ( &$calls ) {
				$calls[] = $action;
			},
			static function ( $id ) use ( &$calls ) {
				$calls[] = $id;
				return (object) array( 'domain' => 'example.test' );
			},
			static function ( $user_id, $key, $value ) use ( &$calls ) {
				$calls[] = array( $user_id, $key, $value );
			}
		);

		$post = array( 'primary_blog' => '7' );
		$user = (object) array( 'ID' => 42 );

		$this->assertTrue( $controller->update( 'updateblogsettings', $post, $user ) );
		$this->assertSame( array( 'update-my-sites', 7, array( 42, 'primary_blog', 7 ) ), $calls );
	}
}
