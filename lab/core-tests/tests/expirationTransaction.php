<?php

/** @group nupress */
class Tests_Nupress_Expiration_Transaction extends WP_UnitTestCase {
	public function test_auto_draft_cleanup_only_deletes_expired_drafts() {
		$expired = self::factory()->post->create(
			array(
				'post_status' => 'auto-draft',
				'post_date'   => '2001-01-01 00:00:00',
			)
		);
		$recent = self::factory()->post->create( array( 'post_status' => 'auto-draft' ) );

		wp_delete_auto_drafts();

		$this->assertNull( get_post( $expired ) );
		$this->assertSame( 'auto-draft', get_post_status( $recent ) );
	}

	public function test_transient_cleanup_keeps_unexpired_options() {
		global $wpdb;

		update_option( '_transient_nupress_expired', 'expired' );
		update_option( '_transient_timeout_nupress_expired', time() - 60 );
		update_option( '_transient_nupress_current', 'current' );
		update_option( '_transient_timeout_nupress_current', time() + HOUR_IN_SECONDS );

		delete_expired_transients( true );

		$this->assertNull( WP_Option_Gateway::find_value_row( $wpdb, '_transient_nupress_expired' ) );
		$this->assertSame( 'current', WP_Option_Gateway::find_value_row( $wpdb, '_transient_nupress_current' )->option_value );
	}
}
