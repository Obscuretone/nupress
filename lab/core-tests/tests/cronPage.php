<?php

class Tests_Cron_Page extends WP_UnitTestCase {
	public function test_ready_job_runs_only_for_the_cron_lock_owner() {
		$wpdb = _wp_current_database();
		$hook = 'nupress_test_cron_owner';
		$runs = 0;
		$callback = static function () use ( &$runs ) {
			++$runs;
		};

		add_action( $hook, $callback );
		$timestamp = time() - 1;
		wp_schedule_single_event( $timestamp, $hook );
		$ready = wp_get_ready_cron_jobs();
		$jobs = static fn () => array( $timestamp => array( $hook => $ready[ $timestamp ][ $hook ] ) );
		add_filter( 'pre_get_ready_cron_jobs', $jobs );
		set_transient( 'doing_cron', 'test-owner' );

		try {
			$doing_wp_cron = '';
			$query = array( 'doing_wp_cron' => 'wrong-owner' );
			$this->assertFalse( WP_Page_Wp_Cron_Functions::run_ready_jobs( $wpdb, $doing_wp_cron, $query ) );
			$this->assertSame( 0, $runs );
			$this->assertSame( 'test-owner', get_transient( 'doing_cron' ) );

			$doing_wp_cron = '';
			$query = array( 'doing_wp_cron' => 'test-owner' );
			$this->assertTrue( WP_Page_Wp_Cron_Functions::run_ready_jobs( $wpdb, $doing_wp_cron, $query ) );
			$this->assertSame( 1, $runs );
			$this->assertFalse( get_transient( 'doing_cron' ) );
			$this->assertFalse( wp_next_scheduled( $hook ) );
		} finally {
			remove_filter( 'pre_get_ready_cron_jobs', $jobs );
			wp_clear_scheduled_hook( $hook );
			delete_transient( 'doing_cron' );
			remove_action( $hook, $callback );
		}
	}
}
