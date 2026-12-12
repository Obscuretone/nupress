<?php
/**
 * Database schema inspection and changes.
 *
 * @package WordPress
 */

class WP_Schema_Gateway {
	public static function maybe_create_table( &$wpdb, $table_name, $create_ddl ) {
		$query = $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table_name ) );

		if ( $wpdb->get_var( $query ) === $table_name ) {
			return true;
		}

		// Didn't find it, so try to create it.
		$wpdb->query( $create_ddl );

		// We cannot directly tell that whether this succeeded!
		if ( $wpdb->get_var( $query ) === $table_name ) {
			return true;
		}

		return false;
	}

	public static function drop_index( &$wpdb, $table, $index ) {
		$wpdb->hide_errors();

		$wpdb->query( "ALTER TABLE `$table` DROP INDEX `$index`" );

		// Now we need to take out all the extra ones we may have created.
		for ( $i = 0; $i < 25; $i++ ) {
			$wpdb->query( "ALTER TABLE `$table` DROP INDEX `{$index}_$i`" );
		}

		$wpdb->show_errors();

		return true;
	}

	public static function maybe_add_column( &$wpdb, $table_name, $column_name, $create_ddl ) {
		foreach ( $wpdb->get_col( "DESC $table_name", 0 ) as $column ) {
			if ( $column === $column_name ) {
				return true;
			}
		}

		// Didn't find it, so try to create it.
		$wpdb->query( $create_ddl );

		// We cannot directly tell that whether this succeeded!
		foreach ( $wpdb->get_col( "DESC $table_name", 0 ) as $column ) {
			if ( $column === $column_name ) {
				return true;
			}
		}

		return false;
	}

	public static function maybe_convert_table_to_utf8mb4( &$wpdb, $table ) {
		$results = $wpdb->get_results( "SHOW FULL COLUMNS FROM `$table`" );
		if ( ! $results ) {
			return false;
		}

		foreach ( $results as $column ) {
			if ( $column->Collation ) {
				list( $charset ) = explode( '_', $column->Collation );
				$charset         = strtolower( $charset );
				if ( 'utf8' !== $charset && 'utf8mb4' !== $charset ) {
					// Don't upgrade tables that have non-utf8 columns.
					return false;
				}
			}
		}

		$table_details = $wpdb->get_row( "SHOW TABLE STATUS LIKE '$table'" );
		if ( ! $table_details ) {
			return false;
		}

		list( $table_charset ) = explode( '_', $table_details->Collation );
		$table_charset         = strtolower( $table_charset );
		if ( 'utf8mb4' === $table_charset ) {
			return true;
		}

		return $wpdb->query( "ALTER TABLE $table CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci" );
	}

	public static function add_index( $wpdb, $table, $index ) {
		return $wpdb->query( "ALTER TABLE `$table` ADD INDEX ( `$index` )" );
	}

	public static function describe_table( $wpdb, $table ) {
		return $wpdb->get_results( "DESCRIBE {$table};" );
	}

	public static function list_table_indexes( $wpdb, $table ) {
		return $wpdb->get_results( "SHOW INDEX FROM {$table};" );
	}

	public static function execute_delta_statement( $wpdb, $query ) {
		return $wpdb->query( $query );
	}

	public static function change_column_statement( $table, $column, $definition ) {
		return "ALTER TABLE {$table} CHANGE COLUMN `{$column}` " . $definition;
	}

	public static function change_default_statement( $table, $column, $default_value ) {
		return "ALTER TABLE {$table} ALTER COLUMN `{$column}` SET DEFAULT '{$default_value}'";
	}

	public static function add_column_statement( $table, $fielddef ) {
		return "ALTER TABLE {$table} ADD COLUMN $fielddef";
	}

	public static function add_index_statement( $table, $index ) {
		return "ALTER TABLE {$table} ADD $index";
	}
}
