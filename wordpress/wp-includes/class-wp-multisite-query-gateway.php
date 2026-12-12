<?php
/**
 * SQL requests for site and network queries.
 *
 * @package WordPress
 */

class WP_Multisite_Query_Gateway {
	public static function build_request( $table, &$sql_clauses, $found_rows, $fields, $join, $where, $groupby, $orderby, $limits ) {
		$sql_clauses['select']  = "SELECT $found_rows $fields";
		$sql_clauses['from']    = "FROM $table $join";
		$sql_clauses['groupby'] = $groupby;
		$sql_clauses['orderby'] = $orderby;
		$sql_clauses['limits']  = $limits;

		// Beginning of the string is on a new line to prevent leading whitespace. See https://core.trac.wordpress.org/ticket/56841.
		return "{$sql_clauses['select']}
			 {$sql_clauses['from']}
			 {$where}
			 {$sql_clauses['groupby']}
			 {$sql_clauses['orderby']}
			 {$sql_clauses['limits']}";
	}

	public static function build_network_search( $wpdb, $search, $columns ) {
		$like = '%' . $wpdb->esc_like( $search ) . '%';

		$searches = array();
		foreach ( $columns as $column ) {
			$searches[] = $wpdb->prepare( "$column LIKE %s", $like );
		}

		return '(' . implode( ' OR ', $searches ) . ')';
	}

	public static function build_site_search( $wpdb, $search, $columns ) {
		if ( str_contains( $search, '*' ) ) {
			$like = '%' . implode( '%', array_map( array( $wpdb, 'esc_like' ), explode( '*', $search ) ) ) . '%';
		} else {
			$like = '%' . $wpdb->esc_like( $search ) . '%';
		}

		$searches = array();
		foreach ( $columns as $column ) {
			$searches[] = $wpdb->prepare( "$column LIKE %s", $like );
		}

		return '(' . implode( ' OR ', $searches ) . ')';
	}

	public static function fetch_count( $wpdb, $request ) {
		return (int) $wpdb->get_var( $request );
	}

	public static function fetch_ids( $wpdb, $request ) {
		return $wpdb->get_col( $request );
	}
}
