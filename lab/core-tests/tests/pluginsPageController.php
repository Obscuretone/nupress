<?php

class Tests_Plugins_Page_Controller extends WP_UnitTestCase {
	public function test_single_plugin_deactivation_checks_nonce_and_records_recently_active_plugin() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		if ( is_multisite() ) {
			update_site_option( 'menu_items', array( 'plugins' => 1 ) );
		}
		$plugin = 'hello.php';
		update_option( 'active_plugins', array( $plugin ) );
		$controller = new WP_Admin_Plugins_Page_Controller( static function ( $action ) {
			self::assertSame( 'deactivate-plugin_hello.php', $action );
			self::assertContains( 'hello.php', get_option( 'active_plugins' ) );
		} );
		add_filter( 'wp_redirect', '__return_false' );
		$status = 'all';
		$page = 1;
		$search = '';

		if ( headers_sent() ) {
			$this->expectOutputRegex( "/<meta http-equiv='refresh' content='0;url=plugins.php\\?deactivate=true/" );
		}

		$controller->deactivate( $plugin, $status, $page, $search );

		$this->assertNotContains( $plugin, get_option( 'active_plugins' ) );
		$this->assertArrayHasKey( $plugin, get_option( 'recently_activated' ) );
	}

	public function test_bulk_auto_updates_drop_removed_plugins_from_the_option() {
		$user_id = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $user_id );
		$original_screen = get_current_screen();
		if ( is_multisite() ) {
			grant_super_admin( $user_id );
			set_current_screen( 'plugins-network' );
		}
		add_filter( 'file_mod_allowed', '__return_true' );
		add_filter( 'plugins_auto_update_enabled', '__return_true' );
		update_site_option( 'auto_update_plugins', array( 'removed.php' ) );
		add_filter( 'all_plugins', static fn () => array( 'hello.php' => array() ) );
		add_filter( 'wp_redirect', '__return_false' );
		$controller = new WP_Admin_Plugins_Page_Controller( static function ( $action ) {
			self::assertSame( 'bulk-plugins', $action );
		} );
		$action = 'enable-auto-update-selected';
		$plugin = '';
		$plugins = array();
		$status = 'all';
		$page = 1;
		$search = '';
		$post = array( 'checked' => array( 'hello.php' ) );

		try {
			$controller->update_auto_updates( $action, $plugin, $plugins, $status, $page, $search, $post );
			$this->assertSame( array( 1 => 'hello.php' ), get_site_option( 'auto_update_plugins' ) );

			$action = 'disable-auto-update-selected';
			$controller->update_auto_updates( $action, $plugin, $plugins, $status, $page, $search, $post );
			$this->assertSame( array(), get_site_option( 'auto_update_plugins' ) );
		} finally {
			if ( is_multisite() ) {
				set_current_screen( $original_screen );
				revoke_super_admin( $user_id );
			}
		}
	}

	public function test_update_selection_checks_nonce_and_prefers_query_list() {
		$controller = new WP_Admin_Plugins_Page_Controller( static function ( $action ) {
			self::assertSame( 'bulk-plugins', $action );
		} );
		$query = array( 'plugins' => 'hello.php,example/example.php' );
		$post = array( 'checked' => array( 'other.php' ) );

		$this->assertSame( array( 'hello.php', 'example/example.php' ), $controller->update_selection( $query, $post ) );
		$query = array();
		$this->assertSame( array( 'other.php' ), $controller->update_selection( $query, $post ) );
	}

	public function test_custom_bulk_handler_receives_selected_plugins_after_nonce_check() {
		$old_screen = get_current_screen();
		set_current_screen( 'plugins' );
		$nonce_action = null;
		$controller = new WP_Admin_Plugins_Page_Controller( static function ( $action ) use ( &$nonce_action ) {
			$nonce_action = $action;
		} );
		add_filter( 'handle_bulk_actions-plugins', static function ( $url, $action, $plugins ) use ( &$nonce_action ) {
			self::assertSame( 'bulk-plugins', $nonce_action );
			self::assertSame( 'fixture-action', $action );
			self::assertSame( array( 'hello.php' ), $plugins );

			return admin_url( 'plugins.php?fixture-handled=1' );
		}, 10, 3 );
		$redirect = null;
		add_filter( 'wp_redirect', static function ( $url ) use ( &$redirect ) {
			$redirect = $url;

			return false;
		} );
		$action = 'fixture-action';
		$plugins = array();
		$post = array( 'checked' => array( 'hello.php' ) );

		try {
			$controller->custom_bulk_action( $action, $plugins, $post );
			$this->assertSame( admin_url( 'plugins.php?fixture-handled=1' ), $redirect );
		} finally {
			set_current_screen( $old_screen );
		}
	}
}
