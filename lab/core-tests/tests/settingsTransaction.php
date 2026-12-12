<?php

/** @group nupress */
class Tests_Nupress_Settings_Transaction extends WP_UnitTestCase {
	public function test_general_settings_normalize_and_save_utc_offset() {
		$values = array( 'timezone_string' => 'UTC-3.5' );

		WP_Settings_Transaction::normalize_general_settings( $values );
		WP_Settings_Transaction::save( array( 'timezone_string', 'gmt_offset' ), $values, false );

		$this->assertSame( '', get_option( 'timezone_string' ) );
		$this->assertSame( -3.5, (float) get_option( 'gmt_offset' ) );
	}
}
