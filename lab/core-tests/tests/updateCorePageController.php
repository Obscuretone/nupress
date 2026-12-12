<?php

class Tests_Update_Core_Page_Controller extends WP_UnitTestCase {
	public function test_bulk_upgrade_prefers_query_selection_and_preserves_nonce() {
		$user_id = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $user_id );
		if ( is_multisite() ) {
			grant_super_admin( $user_id );
		}
		add_filter( 'file_mod_allowed', '__return_true' );
		$checked = null;
		$controller = new WP_Admin_Update_Core_Page_Controller( static function ( $action ) use ( &$checked ) {
			$checked = $action;
		} );
		$query = array( 'plugins' => 'hello.php,example/example.php' );
		$post = array( 'checked' => array( 'ignored.php' ) );
		$items = array();

		try {
			$url = html_entity_decode( $controller->bulk_upgrade_url( 'plugins', $query, $post, $items ) );
			parse_str( wp_parse_url( $url, PHP_URL_QUERY ), $parameters );

			$this->assertSame( 'upgrade-core', $checked );
			$this->assertSame( array( 'hello.php', 'example/example.php' ), $items );
			$this->assertSame( 'update-selected', $parameters['action'] );
			$this->assertSame( implode( ',', $items ), $parameters['plugins'] );
			$this->assertSame( 1, wp_verify_nonce( $parameters['_wpnonce'], 'bulk-update-plugins' ) );
		} finally {
			if ( is_multisite() ) {
				revoke_super_admin( $user_id );
			}
		}
	}
}
