<?php

/** @group nupress */
class Tests_Nupress_Install_Schema_Transaction extends WP_UnitTestCase {
	public function test_add_column_checks_the_schema_after_executing_ddl() {
		$database = new class() {
			public $queries = array();

			public function get_col( $sql, $column ) {
				return array( 'existing_column' );
			}

			public function query( $sql ) {
				$this->queries[] = $sql;
				return true;
			}
		};

		$ddl = 'ALTER TABLE fixture ADD COLUMN new_column int';
		$this->assertFalse( WP_Install_Schema_Transaction::maybe_add_column( $database, 'fixture', 'new_column', $ddl ) );
		$this->assertSame( array( $ddl ), $database->queries );
	}
}
