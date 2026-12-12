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
}
