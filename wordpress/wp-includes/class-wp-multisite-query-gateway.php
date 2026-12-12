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

	public static function build_site_predicates( &$wpdb, &$query_vars, &$where ) {
		// Parse site IDs for an IN clause.
		$site_id = WP_Load_Functions::absint( $query_vars['ID'] );
		if ( ! empty( $site_id ) ) {
			$where['ID'] = $wpdb->prepare( "{$wpdb->blogs}.blog_id = %d", $site_id );
		}

		// Parse site IDs for an IN clause.
		if ( ! empty( $query_vars['site__in'] ) ) {
			$where['site__in'] = "{$wpdb->blogs}.blog_id IN ( " . implode( ',', WP_Functions_Functions::wp_parse_id_list( $query_vars['site__in'] ) ) . ' )';
		}

		// Parse site IDs for a NOT IN clause.
		if ( ! empty( $query_vars['site__not_in'] ) ) {
			$where['site__not_in'] = "{$wpdb->blogs}.blog_id NOT IN ( " . implode( ',', WP_Functions_Functions::wp_parse_id_list( $query_vars['site__not_in'] ) ) . ' )';
		}

		$network_id = WP_Load_Functions::absint( $query_vars['network_id'] );

		if ( ! empty( $network_id ) ) {
			$where['network_id'] = $wpdb->prepare( 'site_id = %d', $network_id );
		}

		// Parse site network IDs for an IN clause.
		if ( ! empty( $query_vars['network__in'] ) ) {
			$where['network__in'] = 'site_id IN ( ' . implode( ',', WP_Functions_Functions::wp_parse_id_list( $query_vars['network__in'] ) ) . ' )';
		}

		// Parse site network IDs for a NOT IN clause.
		if ( ! empty( $query_vars['network__not_in'] ) ) {
			$where['network__not_in'] = 'site_id NOT IN ( ' . implode( ',', WP_Functions_Functions::wp_parse_id_list( $query_vars['network__not_in'] ) ) . ' )';
		}

		if ( ! empty( $query_vars['domain'] ) ) {
			$where['domain'] = $wpdb->prepare( 'domain = %s', $query_vars['domain'] );
		}

		// Parse site domain for an IN clause.
		if ( is_array( $query_vars['domain__in'] ) ) {
			$where['domain__in'] = "domain IN ( '" . implode( "', '", $wpdb->_escape( $query_vars['domain__in'] ) ) . "' )";
		}

		// Parse site domain for a NOT IN clause.
		if ( is_array( $query_vars['domain__not_in'] ) ) {
			$where['domain__not_in'] = "domain NOT IN ( '" . implode( "', '", $wpdb->_escape( $query_vars['domain__not_in'] ) ) . "' )";
		}

		if ( ! empty( $query_vars['path'] ) ) {
			$where['path'] = $wpdb->prepare( 'path = %s', $query_vars['path'] );
		}

		// Parse site path for an IN clause.
		if ( is_array( $query_vars['path__in'] ) ) {
			$where['path__in'] = "path IN ( '" . implode( "', '", $wpdb->_escape( $query_vars['path__in'] ) ) . "' )";
		}

		// Parse site path for a NOT IN clause.
		if ( is_array( $query_vars['path__not_in'] ) ) {
			$where['path__not_in'] = "path NOT IN ( '" . implode( "', '", $wpdb->_escape( $query_vars['path__not_in'] ) ) . "' )";
		}

		if ( is_numeric( $query_vars['archived'] ) ) {
			$archived                               = WP_Load_Functions::absint( $query_vars['archived'] );
			$where['archived'] = $wpdb->prepare( 'archived = %s ', WP_Load_Functions::absint( $archived ) );
		}

		if ( is_numeric( $query_vars['mature'] ) ) {
			$mature                               = WP_Load_Functions::absint( $query_vars['mature'] );
			$where['mature'] = $wpdb->prepare( 'mature = %d ', $mature );
		}

		if ( is_numeric( $query_vars['spam'] ) ) {
			$spam                               = WP_Load_Functions::absint( $query_vars['spam'] );
			$where['spam'] = $wpdb->prepare( 'spam = %d ', $spam );
		}

		if ( is_numeric( $query_vars['deleted'] ) ) {
			$deleted                               = WP_Load_Functions::absint( $query_vars['deleted'] );
			$where['deleted'] = $wpdb->prepare( 'deleted = %d ', $deleted );
		}

		if ( is_numeric( $query_vars['public'] ) ) {
			$public                               = WP_Load_Functions::absint( $query_vars['public'] );
			$where['public'] = $wpdb->prepare( 'public = %d ', $public );
		}

		if ( is_numeric( $query_vars['lang_id'] ) ) {
			$lang_id                               = WP_Load_Functions::absint( $query_vars['lang_id'] );
			$where['lang_id'] = $wpdb->prepare( 'lang_id = %d ', $lang_id );
		}

		// Parse site language IDs for an IN clause.
		if ( ! empty( $query_vars['lang__in'] ) ) {
			$where['lang__in'] = 'lang_id IN ( ' . implode( ',', WP_Functions_Functions::wp_parse_id_list( $query_vars['lang__in'] ) ) . ' )';
		}

		// Parse site language IDs for a NOT IN clause.
		if ( ! empty( $query_vars['lang__not_in'] ) ) {
			$where['lang__not_in'] = 'lang_id NOT IN ( ' . implode( ',', WP_Functions_Functions::wp_parse_id_list( $query_vars['lang__not_in'] ) ) . ' )';
		}
	}

	public static function build_network_predicates( &$wpdb, &$query_vars, &$where ) {
		// Parse network IDs for an IN clause.
		if ( ! empty( $query_vars['network__in'] ) ) {
			$where['network__in'] = "$wpdb->site.id IN ( " . implode( ',', WP_Functions_Functions::wp_parse_id_list( $query_vars['network__in'] ) ) . ' )';
		}

		// Parse network IDs for a NOT IN clause.
		if ( ! empty( $query_vars['network__not_in'] ) ) {
			$where['network__not_in'] = "$wpdb->site.id NOT IN ( " . implode( ',', WP_Functions_Functions::wp_parse_id_list( $query_vars['network__not_in'] ) ) . ' )';
		}

		if ( ! empty( $query_vars['domain'] ) ) {
			$where['domain'] = $wpdb->prepare( "$wpdb->site.domain = %s", $query_vars['domain'] );
		}

		// Parse network domain for an IN clause.
		if ( is_array( $query_vars['domain__in'] ) ) {
			$where['domain__in'] = "$wpdb->site.domain IN ( '" . implode( "', '", $wpdb->_escape( $query_vars['domain__in'] ) ) . "' )";
		}

		// Parse network domain for a NOT IN clause.
		if ( is_array( $query_vars['domain__not_in'] ) ) {
			$where['domain__not_in'] = "$wpdb->site.domain NOT IN ( '" . implode( "', '", $wpdb->_escape( $query_vars['domain__not_in'] ) ) . "' )";
		}

		if ( ! empty( $query_vars['path'] ) ) {
			$where['path'] = $wpdb->prepare( "$wpdb->site.path = %s", $query_vars['path'] );
		}

		// Parse network path for an IN clause.
		if ( is_array( $query_vars['path__in'] ) ) {
			$where['path__in'] = "$wpdb->site.path IN ( '" . implode( "', '", $wpdb->_escape( $query_vars['path__in'] ) ) . "' )";
		}

		// Parse network path for a NOT IN clause.
		if ( is_array( $query_vars['path__not_in'] ) ) {
			$where['path__not_in'] = "$wpdb->site.path NOT IN ( '" . implode( "', '", $wpdb->_escape( $query_vars['path__not_in'] ) ) . "' )";
		}
	}
}
