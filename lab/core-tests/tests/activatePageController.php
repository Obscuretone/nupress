<?php

class Tests_Nupress_Activate_Page_Controller extends WP_UnitTestCase {
	public function test_mismatched_keys_are_rejected_before_activation() {
		$controller = new WP_Activate_Page_Controller(
			array( 'key' => 'fixture-query-key' ),
			array( 'key' => 'fixture-form-key' ),
			array(),
			'wp-activate-fixture',
			'/wp-activate.php',
			static function () {
				throw new LogicException( 'Activation must stop when the keys differ.' );
			}
		);

		$key = $result = null;
		$this->expectException( WPDieException::class );
		$this->expectExceptionMessage( 'A key value mismatch has been detected.' );
		$controller( array( 'already_active', 'blog_taken' ), $key, $result );
	}
}
