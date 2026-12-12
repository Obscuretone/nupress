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

	public function test_expiry_removes_only_transients_past_the_cutoff() {
		global $wpdb;

		$cutoff = time();
		foreach ( array( 'expired' => $cutoff - 1, 'current' => $cutoff ) as $suffix => $timeout ) {
			WP_Option_Gateway::upsert( $wpdb, '_transient_nupress_' . $suffix, 'fixture', 'off' );
			WP_Option_Gateway::upsert( $wpdb, '_transient_timeout_nupress_' . $suffix, $timeout, 'off' );
		}

		WP_Option_Gateway::delete_expired_transients( $wpdb, $cutoff );

		$this->assertNull( WP_Option_Gateway::find_value_row( $wpdb, '_transient_nupress_expired' ) );
		$this->assertNull( WP_Option_Gateway::find_value_row( $wpdb, '_transient_timeout_nupress_expired' ) );
		$this->assertSame( 'fixture', WP_Option_Gateway::find_value_row( $wpdb, '_transient_nupress_current' )->option_value );
		$this->assertSame( (string) $cutoff, WP_Option_Gateway::find_value_row( $wpdb, '_transient_timeout_nupress_current' )->option_value );
	}

	public function test_lock_insert_leaves_an_existing_lock_in_place() {
		global $wpdb;

		$option = 'nupress_migration_fixture.lock';

		$this->assertSame( 1, WP_Option_Gateway::insert_lock( $wpdb, $option, 100, 'off' ) );
		$this->assertSame( 0, WP_Option_Gateway::insert_lock( $wpdb, $option, 200, 'off' ) );
		$this->assertSame( '100', WP_Option_Gateway::find_value_row( $wpdb, $option )->option_value );
		$this->assertSame( 'off', WP_Option_Gateway::get_autoload( $wpdb, $option ) );
	}
}
