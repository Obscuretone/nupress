<?php

/** @group nupress */
class Tests_Nupress_Database_Repair_Transaction extends WP_UnitTestCase {
	public function test_failed_repair_reports_problem_without_optimizing() {
		$database = new class() {
			public $operations = array();

			public function prepare( $query, $table ) {
				return str_replace( '%i', $table, $query );
			}

			public function get_row( $query ) {
				$this->operations[] = $query;

				return (object) array( 'Msg_text' => 'Table needs attention' );
			}
		};
		$optimize = true;
		$steps    = WP_Database_Repair_Transaction::repair( $database, 'fixture', $optimize, true );

		$this->assertSame(
			array( 'check' => 'Table needs attention', 'repair' => 'Table needs attention' ),
			iterator_to_array( $steps )
		);
		$this->assertSame( 'Table needs attention', $steps->getReturn() );
		$this->assertSame( array( 'CHECK TABLE fixture', 'REPAIR TABLE fixture' ), $database->operations );
	}
}
