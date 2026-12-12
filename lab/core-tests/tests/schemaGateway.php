<?php
/**
 * @group nupress
 * @group upgrade
 */
class Tests_Nupress_SchemaGateway extends WP_UnitTestCase {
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
