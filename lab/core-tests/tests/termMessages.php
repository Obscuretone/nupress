<?php

class Tests_Term_Messages extends WP_UnitTestCase {
	public function test_request_uses_taxonomy_messages_and_falls_back_for_unknown_taxonomies() {
		$filter = static function ( $messages ) {
			$messages['fixture_taxonomy'] = array( 1 => 'Fixture term added.' );
			return $messages;
		};
		add_filter( 'term_updated_messages', $filter );

		try {
			$this->assertSame( 'Fixture term added.', WP_Admin_Term_Messages::for_request( 'fixture_taxonomy', '1' ) );
			$this->assertSame( __( 'Item updated.' ), WP_Admin_Term_Messages::for_request( 'unregistered_taxonomy', '3' ) );
			$this->assertFalse( WP_Admin_Term_Messages::for_request( 'fixture_taxonomy', '3' ) );
			$this->assertFalse( WP_Admin_Term_Messages::for_request( 'category', null ) );
		} finally {
			remove_filter( 'term_updated_messages', $filter );
		}
	}
}
