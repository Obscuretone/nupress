<?php

class Tests_Options_Page_Controller extends WP_UnitTestCase {
	public function test_admin_email_changes_only_when_the_hash_matches() {
		$controller = new WP_Admin_Options_Page_Controller( static function () {
			self::fail( 'Email confirmation should use the stored hash.' );
		} );
		$original_email = get_option( 'admin_email' );
		add_filter( 'pre_wp_mail', '__return_true' );
		update_option( 'new_admin_email', 'new@example.test' );
		update_option( 'adminhash', array( 'hash' => 'fixture-hash', 'newemail' => 'new@example.test' ) );

		$query = array( 'adminhash' => 'stale-hash' );
		$this->assertSame( 'options-general.php?updated=false', $controller->handle_admin_email( $query ) );
		$this->assertSame( $original_email, get_option( 'admin_email' ) );

		$query['adminhash'] = 'fixture-hash';
		$this->assertSame( 'options-general.php?updated=true&admin_email_updated=true', $controller->handle_admin_email( $query ) );
		$this->assertSame( 'new@example.test', get_option( 'admin_email' ) );
		$this->assertFalse( get_option( 'adminhash' ) );
		$this->assertFalse( get_option( 'new_admin_email' ) );
	}
}
