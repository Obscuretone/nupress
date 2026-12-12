<?php
/**
 * SQL requests for post queries.
 *
 * @package WordPress
 */

class WP_Post_Query_Gateway {
	public const FOUND_ROWS_SQL = 'SELECT FOUND_ROWS()';

	public static function build_request( $wpdb, $found_rows, $distinct, $fields, $join, $where, $groupby, $orderby, $limits ) {
		/*
		 * Beginning of the string is on a new line to prevent leading whitespace.
		 *
		 * The additional indentation of subsequent lines is to ensure the SQL
		 * queries are identical to those generated when splitting queries. This
		 * improves caching of the query by ensuring the same cache key is
		 * generated for the same database queries functionally.
		 *
		 * See https://core.trac.wordpress.org/ticket/56841.
		 * See https://github.com/WordPress/wordpress-develop/pull/6393#issuecomment-2088217429
		 */
		return "SELECT $found_rows $distinct $fields
					 FROM {$wpdb->posts} $join
					 WHERE 1=1 $where
					 $groupby
					 $orderby
					 $limits";
	}

	public static function fetch_ids( $wpdb, $request ) {
		return $wpdb->get_col( $request );
	}

	public static function fetch_rows( $wpdb, $request ) {
		return $wpdb->get_results( $request );
	}

	public static function fetch_found_count( $wpdb, $request ) {
		return max( 0, (int) $wpdb->get_var( $request ) );
	}
}
