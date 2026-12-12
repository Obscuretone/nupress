<?php
/**
 * Implements functions declared in install-helper.php.
 *
 * @package WordPress
 */

class WP_Admin_Page_Install_Helper_Functions {
	/** @see maybe_drop_column() */
	public static function maybe_drop_column( &$wpdb, $table_name, $column_name, $drop_ddl ) {
		return WP_Install_Schema_Transaction::maybe_drop_column( $wpdb, $table_name, $column_name, $drop_ddl );
	}

	/** @see check_column() */
	public static function check_column( &$wpdb, $table_name, $col_name, $col_type, $is_null = null, $key = null, $default_value = null, $extra = null ) {
		return WP_Install_Schema_Transaction::check_column( $wpdb, $table_name, $col_name, $col_type, $is_null, $key, $default_value, $extra );
	}

	/** @see maybe_create_table() */
	public static function maybe_create_table( &$wpdb, $table_name, $create_ddl ) {
		return WP_Install_Schema_Transaction::maybe_create_table( $wpdb, $table_name, $create_ddl );
	}

	/** @see maybe_add_column() */
	public static function maybe_add_column( &$wpdb, $table_name, $column_name, $create_ddl ) {
		return WP_Install_Schema_Transaction::maybe_add_column( $wpdb, $table_name, $column_name, $create_ddl );
	}
}
