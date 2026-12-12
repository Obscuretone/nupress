<?php
/**
 * Coordinates database maintenance operations.
 *
 * @package WordPress
 */

class WP_Database_Repair_Transaction {
	public static function tables( $wpdb ) {
		$tables = $wpdb->tables();

		/**
		 * Filters additional database tables to repair.
		 *
		 * @since 3.0.0
		 *
		 * @param string[] $tables Array of prefixed table names to be repaired.
		 */
		return array_merge( $tables, (array) apply_filters( 'tables_to_repair', array() ) );
	}

	public static function repair( $wpdb, $table, &$optimize, $previous_repairs_okay ): Generator {
		$check = WP_Schema_Gateway::check_table( $wpdb, $table )->Msg_text ?? '';
		yield 'check' => $check;

		if ( 'OK' !== $check ) {
			$repair = WP_Schema_Gateway::repair_table( $wpdb, $table )->Msg_text ?? '';
			yield 'repair' => $repair;
			if ( 'OK' !== $repair ) {
				return $repair;
			}
		}

		if ( $previous_repairs_okay && $optimize ) {
			$analyze = WP_Schema_Gateway::analyze_table( $wpdb, $table )->Msg_text ?? '';
			yield 'analyze' => $analyze;

			if ( 'Table is already up to date' !== $analyze ) {
				$result = WP_Schema_Gateway::optimize_table( $wpdb, $table );
				$optimize = (bool) $result;
				yield 'optimize' => $result->Msg_text ?? '';
			}
		}

		return null;
	}
}
