<?php
/**
 * @group nupress
 * @group user
 */
class Tests_Nupress_UserGateway extends WP_UnitTestCase {
	public function test_email_update_refreshes_a_warmed_user_lookup() {
		$old_email = 'gateway-before@example.test';
		$new_email = 'gateway-after@example.test';
		$id        = self::factory()->user->create( array( 'user_email' => $old_email ) );

		$this->assertSame( $id, get_user_by( 'email', $old_email )->ID );
		$this->assertSame( $id, wp_update_user( array( 'ID' => $id, 'user_email' => $new_email ) ) );

		$this->assertFalse( get_user_by( 'email', $old_email ) );
		$this->assertSame( $id, get_user_by( 'email', $new_email )->ID );
		$this->assertSame( $new_email, get_userdata( $id )->user_email );
	}

	public function test_user_query_uses_clauses_modified_before_execution() {
		global $wpdb;

		$ids   = self::factory()->user->create_many( 2 );
		$query = new WP_User_Query();
		$limit = static function ( $current_query ) use ( $query, $wpdb, $ids ) {
			if ( $query === $current_query ) {
				$current_query->query_where .= $wpdb->prepare( " AND {$wpdb->users}.ID = %d", $ids[0] );
			}
		};

		add_action( 'pre_user_query', $limit );
		try {
			$query->prepare_query( array( 'include' => $ids, 'fields' => 'ID', 'number' => 1 ) );
			$query->query();

			$this->assertSame( array( $ids[0] ), array_map( 'intval', $query->get_results() ) );
			$this->assertSame( 1, $query->get_total() );
			$this->assertStringContainsString( "{$wpdb->users}.ID = {$ids[0]}", $query->request );
		} finally {
			remove_action( 'pre_user_query', $limit );
		}
	}

	public function test_reassigning_a_deleted_users_bookmark_refreshes_a_warmed_lookup() {
		$owner = self::factory()->user->create();
		$new_owner = self::factory()->user->create();
		$link = wp_insert_link(
			array(
				'link_name'  => 'Gateway bookmark',
				'link_url'   => 'https://example.test/gateway-bookmark',
				'link_owner' => $owner,
			)
		);

		$this->assertSame( $owner, (int) get_bookmark( $link )->link_owner );
		$this->assertTrue( wp_delete_user( $owner, $new_owner ) );
		$this->assertSame( $new_owner, (int) get_bookmark( $link )->link_owner );
	}
}
