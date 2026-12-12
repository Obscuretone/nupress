<?php
/**
 * @group nupress
 * @group option
 */
class Tests_Nupress_OptionGateway extends WP_UnitTestCase {
	public function test_writes_preserve_raw_values_and_autoload() {
		global $wpdb;

		$option = 'nupress_gateway_fixture';

		$this->assertSame( 1, WP_Option_Gateway::upsert( $wpdb, $option, '', 'off' ) );
		$this->assertSame( '', WP_Option_Gateway::find_value_row( $wpdb, $option )->option_value );
		$this->assertSame( 'off', WP_Option_Gateway::find_autoload_row( $wpdb, $option )->autoload );

		$this->assertSame( 1, WP_Option_Gateway::update( $wpdb, $option, array( 'option_value' => '0', 'autoload' => 'on' ) ) );
		$this->assertSame( '0', WP_Option_Gateway::find_value_row( $wpdb, $option )->option_value );
		$this->assertSame( 'on', WP_Option_Gateway::get_autoload( $wpdb, $option ) );

		$this->assertSame( 1, WP_Option_Gateway::delete( $wpdb, $option ) );
		$this->assertNull( WP_Option_Gateway::find_value_row( $wpdb, $option ) );
	}

	public function test_cron_reads_the_database_even_when_the_option_is_cached() {
		global $wpdb;

		$option = '_transient_doing_cron';
		$using_external_cache = wp_using_ext_object_cache( false );

		try {
			update_option( $option, 'old-lock', false );
			$this->assertSame( 'old-lock', get_option( $option ) );
			WP_Option_Gateway::update( $wpdb, $option, array( 'option_value' => 'new-lock' ) );

			$this->assertSame( 'old-lock', get_option( $option ) );
			$this->assertSame( 'new-lock', WP_Page_Wp_Cron_Functions::_get_cron_lock( $wpdb ) );
		} finally {
			delete_option( $option );
			wp_using_ext_object_cache( $using_external_cache );
		}
	}
}
