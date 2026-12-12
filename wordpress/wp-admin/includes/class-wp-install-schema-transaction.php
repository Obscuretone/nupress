<?php
/**
 * Coordinates installation schema checks and changes.
 *
 * @package WordPress
 */

class WP_Install_Schema_Transaction {
	/** @see maybe_drop_column() */
	public static function maybe_drop_column( &$wpdb, $table_name, $column_name, $drop_ddl ) {
		foreach ( WP_Schema_Gateway::list_column_names( $wpdb, $table_name ) as $column ) {
			if ( $column === $column_name ) {

				// Found it, so try to drop it.

				WP_Schema_Gateway::execute_delta_statement( $wpdb, $drop_ddl );

				// We cannot directly tell whether this succeeded!

				foreach ( WP_Schema_Gateway::list_column_names( $wpdb, $table_name ) as $column ) {
					if ( $column === $column_name ) {
						return false;
					}
				}
			}
		}

		// Else didn't find it.
		return true;
	}

	/** @see check_column() */
	public static function check_column( &$wpdb, $table_name, $col_name, $col_type, $is_null = null, $key = null, $default_value = null, $extra = null ) {
		$diffs = 0;

		$results = WP_Schema_Gateway::describe_table( $wpdb, $table_name );

		foreach ( $results as $row ) {

			if ( $row->Field === $col_name ) {

				// Got our column, check the params.
				if ( ( null !== $col_type ) && ( $row->Type !== $col_type ) ) {
					++$diffs;
				}
				if ( ( null !== $is_null ) && ( $row->Null !== $is_null ) ) {
					++$diffs;
				}
				if ( ( null !== $key ) && ( $row->Key !== $key ) ) {
					++$diffs;
				}
				if ( ( null !== $default_value ) && ( $row->Default !== $default_value ) ) {
					++$diffs;
				}
				if ( ( null !== $extra ) && ( $row->Extra !== $extra ) ) {
					++$diffs;
				}

				if ( $diffs > 0 ) {
					return false;
				}

				return true;
			} // End if found our column.
		}

		return false;
	}

	/** @see maybe_create_table() */
	public static function maybe_create_table( &$wpdb, $table_name, $create_ddl ) {
		foreach ( WP_Schema_Gateway::list_table_names( $wpdb ) as $table ) {
			if ( $table === $table_name ) {
				return true;
			}
		}

		// Didn't find it, so try to create it.

		WP_Schema_Gateway::execute_delta_statement( $wpdb, $create_ddl );

		// We cannot directly tell whether this succeeded!
		foreach ( WP_Schema_Gateway::list_table_names( $wpdb ) as $table ) {
			if ( $table === $table_name ) {
				return true;
			}
		}

		return false;
	}

	/** @see maybe_add_column() */
	public static function maybe_add_column( &$wpdb, $table_name, $column_name, $create_ddl ) {
		foreach ( WP_Schema_Gateway::list_column_names( $wpdb, $table_name ) as $column ) {
			if ( $column === $column_name ) {
				return true;
			}
		}

		// Didn't find it, so try to create it.

		WP_Schema_Gateway::execute_delta_statement( $wpdb, $create_ddl );

		// We cannot directly tell whether this succeeded!

		foreach ( WP_Schema_Gateway::list_column_names( $wpdb, $table_name ) as $column ) {
			if ( $column === $column_name ) {
				return true;
			}
		}

		return false;
	}

	public static function has_user_table( $wpdb ) {
		return null !== WP_Schema_Gateway::find_matching_table( $wpdb, $wpdb->users );
	}

	public static function is_valid_table_prefix( $wpdb, $prefix ) {
		return ! WP_Schema_Gateway::prefix_parses_as_value( $wpdb, $prefix );
	}
}
