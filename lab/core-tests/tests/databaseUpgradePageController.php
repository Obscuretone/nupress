<?php

class Tests_Database_Upgrade_Page_Controller extends WP_UnitTestCase {
	public function test_upgrade_captures_output_and_rejects_an_external_return_url() {
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$controller = new WP_Admin_Database_Upgrade_Page_Controller( static function () {
			echo 'Disposable upgrade output.';
		} );
		$query = array( 'backto' => urlencode( 'https://untrusted.example.test/' ) );
		$goback = '';
		$backto = '';
		$output = '';

		$controller->prepare_step( 1, $query, $goback, $backto, $output );

		$this->assertSame( 'Disposable upgrade output.', $output );
		$this->assertSame( __get_option( 'home' ) . '/', $backto );
	}
}
