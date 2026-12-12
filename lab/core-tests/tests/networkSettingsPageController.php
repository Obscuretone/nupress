<?php

class Tests_Nupress_Network_Settings_Page_Controller extends WP_UnitTestCase {
	public function test_save_checks_nonce_and_persists_only_settings_fields() {
		$post       = array( 'site_name' => 'Fixture Network', 'ignored' => 'must not be saved' );
		$calls      = array();
		$controller = new WP_Admin_Network_Settings_Page_Controller(
			$post,
			static function ( $action ) use ( &$calls ) {
				$calls[] = $action;
			},
			static function ( $name, $value ) use ( &$calls ) {
				$calls[$name] = $value;
			}
		);

		$redirect = $controller->save();

		$this->assertSame( 'siteoptions', $calls[0] );
		$this->assertSame( 'Fixture Network', $calls['site_name'] );
		$this->assertSame( 'no', $post['registrationnotification'] );
		$this->assertSame( array(), $calls['menu_items'] );
		$this->assertArrayNotHasKey( 'ignored', $calls );
		$this->assertStringContainsString( 'settings.php?updated=true', $redirect );
	}

	public function test_email_confirmation_uses_the_pending_address_only_for_a_matching_key() {
		$pending        = array( 'hash' => 'fixture-confirmation', 'newemail' => 'new-admin@example.test' );
		$previous_email = get_site_option( 'admin_email' );
		$this->create_pending_email_change( $pending );

		$post       = array();
		$controller = new WP_Admin_Network_Settings_Page_Controller(
			$post,
			static fn () => null,
			static fn () => null
		);

		$this->assertStringContainsString( 'updated=false', $controller->update_admin_email( array( 'network_admin_hash' => 'different-key' ) ) );
		$this->assertSame( $previous_email, get_site_option( 'admin_email' ) );
		$this->assertSame( $pending, get_site_option( 'network_admin_hash' ) );

		$redirect = $controller->update_admin_email( array( 'network_admin_hash' => $pending['hash'] ) );

		$this->assertStringContainsString( 'network_admin_email_updated=true', $redirect );
		$this->assertSame( $pending['newemail'], get_site_option( 'admin_email' ) );
		$this->assertFalse( get_site_option( 'network_admin_hash' ) );
		$this->assertFalse( get_site_option( 'new_admin_email' ) );
	}

	public function test_email_dismissal_checks_nonce_before_clearing_the_pending_change() {
		$pending        = array( 'hash' => 'fixture-dismissal', 'newemail' => 'pending-admin@example.test' );
		$previous_email = get_site_option( 'admin_email' );
		$this->create_pending_email_change( $pending );

		$post       = array();
		$controller = new WP_Admin_Network_Settings_Page_Controller(
			$post,
			function ( $action ) use ( $pending ) {
				$this->assertSame( 'dismiss_new_network_admin_email', $action );
				$this->assertSame( $pending, get_site_option( 'network_admin_hash' ) );
			},
			static fn () => null
		);

		$this->assertSame(
			network_admin_url( 'settings.php' ),
			$controller->update_admin_email( array( 'dismiss' => 'new_network_admin_email' ) )
		);
		$this->assertSame( $previous_email, get_site_option( 'admin_email' ) );
		$this->assertFalse( get_site_option( 'network_admin_hash' ) );
		$this->assertFalse( get_site_option( 'new_admin_email' ) );
	}

	private function create_pending_email_change( array $pending ): void {
		$prevent_mail = static fn () => true;
		add_filter( 'pre_wp_mail', $prevent_mail );
		try {
			update_site_option( 'new_admin_email', $pending['newemail'] );
			update_site_option( 'network_admin_hash', $pending );
		} finally {
			remove_filter( 'pre_wp_mail', $prevent_mail );
		}
	}
}
