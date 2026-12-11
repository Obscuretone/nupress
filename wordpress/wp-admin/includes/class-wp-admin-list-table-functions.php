<?php
/**
 * Implements functions declared in list-table.php.
 *
 * @package WordPress
 */

class WP_Admin_List_Table_Functions {
	/** @see register_column_headers() */
	public static function register_column_headers( $screen, $columns ) {
		new _WP_List_Table_Compat( $screen, $columns );
	}

	/** @see print_column_headers() */
	public static function print_column_headers( $screen, $with_id = true ) {
		$wp_list_table = new _WP_List_Table_Compat( $screen );

		$wp_list_table->print_column_headers( $with_id );
	}
}
