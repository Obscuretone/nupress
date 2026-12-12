<?php

/** @group nupress */
class Tests_Nupress_Upgrade_Transaction extends WP_UnitTestCase {
	public function test_upgrader_rejects_active_locks_and_reclaims_expired_locks() {
		$lock = 'nupress-transaction';

		$this->assertTrue( WP_Upgrader::create_lock( $lock ) );
		$this->assertFalse( WP_Upgrader::create_lock( $lock ) );

		update_option( $lock . '.lock', time() - 2 * HOUR_IN_SECONDS );
		$this->assertTrue( WP_Upgrader::create_lock( $lock ) );
		$this->assertTrue( WP_Upgrader::release_lock( $lock ) );
	}
}
