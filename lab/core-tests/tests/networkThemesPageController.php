<?php

class Tests_Nupress_Network_Themes_Page_Controller extends WP_UnitTestCase {
	public function test_bulk_enable_checks_nonce_and_passes_the_selection_to_the_writer() {
		$calls      = array();
		$controller = new WP_Admin_Network_Themes_Page_Controller(
			static function ( $action ) use ( &$calls ) {
				$calls[] = $action;
			},
			static function ( $themes ) use ( &$calls ) {
				$calls[] = $themes;
			},
			static function () {
				throw new LogicException( 'Enabling themes must not disable them.' );
			}
		);
		$query = array();
		$post  = array( 'checked' => array( 'theme-one', 'theme-two' ) );

		$this->assertSame(
			array( 'location' => 'themes.php?enabled=2', 'safe' => true ),
			$controller->availability( 'enable-selected', 'themes.php', $query, $post )
		);
		$this->assertSame( array( 'bulk-themes', $post['checked'] ), $calls );
	}

	public function test_update_selection_checks_nonce_and_prefers_query_themes() {
		$controller = new WP_Admin_Network_Themes_Page_Controller(
			function ( $action ) {
				$this->assertSame( 'bulk-themes', $action );
			},
			static fn () => null,
			static fn () => null
		);
		$query = array( 'themes' => 'one,two' );
		$post  = array( 'checked' => array( 'three' ) );

		$this->assertSame( array( 'one', 'two' ), $controller->update_selection( $query, $post ) );
	}

	/** @group ms-required */
	public function test_active_theme_is_excluded_after_nonce_check() {
		$user_id = self::factory()->user->create();
		grant_super_admin( $user_id );
		wp_set_current_user( $user_id );
		$controller = new WP_Admin_Network_Themes_Page_Controller(
			function ( $action ) {
				$this->assertSame( 'bulk-themes', $action );
			},
			static fn () => null,
			static fn () => null
		);
		$request = array( 'checked' => array( get_option( 'stylesheet' ) ) );

		try {
			$this->assertSame( array( 'error' => 'main' ), $controller->delete_selection( $request ) );
		} finally {
			revoke_super_admin( $user_id );
		}
	}

	public function test_confirmed_delete_forwards_selection_and_preserves_list_filters() {
		$controller = new WP_Admin_Network_Themes_Page_Controller(
			static fn () => null,
			static fn () => null,
			static fn () => null
		);
		$request = array( 'checked' => array( 'one', 'two' ), '_wpnonce' => 'fixture-nonce', 'paged' => 2 );
		$deleted = array();

		$redirect = $controller->delete_selected(
			array( 'two' ),
			$request,
			'fixture',
			function ( $theme, $retry ) use ( &$deleted ) {
				$deleted[] = $theme;
				$this->assertStringContainsString( 'verify-delete=1', $retry );
				$this->assertStringContainsString( '_wpnonce=fixture-nonce', $retry );
			}
		);

		$this->assertSame( array( 'two' ), $deleted );
		$this->assertStringContainsString( 'themes.php?deleted=1&paged=2&s=fixture', $redirect );
	}

	public function test_custom_bulk_action_without_selection_returns_the_existing_error() {
		$controller = new WP_Admin_Network_Themes_Page_Controller(
			static function () {
				throw new LogicException( 'An empty selection must not dispatch a bulk action.' );
			},
			static fn () => null,
			static fn () => null
		);
		$post = array();

		$this->assertSame( 'themes.php?error=none', $controller->custom_bulk_action( 'fixture-action', 'themes.php', $post ) );
	}
}
