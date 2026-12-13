<?php
/**
 * @group nupress
 * @group upgrade
 */
class Tests_Nupress_SchemaGateway extends WP_UnitTestCase {
	public function test_schema_update_preserves_an_existing_191_character_index_prefix() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table   = $wpdb->prefix . 'nupress_index_prefix';
		$columns = 'slug varchar(255) COLLATE utf8mb4_unicode_ci';
		$create  = "CREATE TABLE $table ($columns, KEY slug_key (slug(191))) ENGINE=InnoDB";
		$desired = "CREATE TABLE $table (\n$columns,\nKEY slug_key (slug)\n) ENGINE=InnoDB";

		remove_filter( 'query', array( $this, '_create_temporary_tables' ) );
		remove_filter( 'query', array( $this, '_drop_temporary_tables' ) );
		try {
			$this->assertTrue( $wpdb->query( $create ) );
			$index = $wpdb->get_row( "SHOW INDEX FROM $table WHERE Key_name = 'slug_key'" );
			$this->assertNotNull( $index );
			$this->assertSame( 191, (int) $index->Sub_part );
			$this->assertSame( array(), dbDelta( $desired, false ) );
		} finally {
			$wpdb->query( "DROP TABLE IF EXISTS $table" );
			add_filter( 'query', array( $this, '_create_temporary_tables' ) );
			add_filter( 'query', array( $this, '_drop_temporary_tables' ) );
		}
	}

	public function test_legacy_options_migration_deduplicates_before_changing_keys() {
		$database = new class() {
			public $options = 'fixture_options';
			public $queries = array();

			public function query( $sql ) {
				$this->queries[] = $sql;
			}
		};

		WP_Schema_Gateway::upgrade_legacy_options_key( $database );

		$this->assertCount( 3, $database->queries );
		$this->assertStringContainsString( 'WHERE o2.option_id > o1.option_id', $database->queries[0] );
		$this->assertStringContainsString( 'ADD PRIMARY KEY(option_id)', $database->queries[1] );
		$this->assertStringContainsString( 'DROP INDEX option_name', $database->queries[2] );
	}
}
