<?php
/**
 * SQL for term queries.
 *
 * @package WordPress
 */

class WP_Term_Query_Gateway {
	public static function build_taxonomy_where( $taxonomies ) {
		return "tt.taxonomy IN ('" . implode( "', '", array_map( 'esc_sql', $taxonomies ) ) . "')";
	}

	public static function build_name_where( $names ) {
		return "t.name IN ('" . implode( "', '", array_map( 'esc_sql', $names ) ) . "')";
	}

	public static function build_inclusions_where( $include ) {
		return 't.term_id IN ( ' . implode( ',', WP_Functions_Functions::wp_parse_id_list( $include ) ) . ' )';
	}

	public static function build_exclusions_where( $exclusions ) {
		return 't.term_id NOT IN (' . implode( ',', array_map( 'intval', $exclusions ) ) . ')';
	}

	public static function build_slug_where( $slugs ) {
		return "t.slug IN ('" . implode( "', '", $slugs ) . "')";
	}

	public static function build_taxonomy_id_where( $ids ) {
		return "tt.term_taxonomy_id IN (" . implode( ',', array_map( 'intval', $ids ) ) . ")";
	}

	public static function build_object_id_where( $ids ) {
		return "tr.object_id IN (" . implode( ', ', array_map( 'intval', $ids ) ) . ")";
	}

	public static function build_parent_where( $parent ) {
		return "tt.parent = '" . (int) $parent . "'";
	}

	public static function build_taxonomy_join( $wpdb ) {
		return " INNER JOIN $wpdb->term_taxonomy AS tt ON t.term_id = tt.term_id";
	}

	public static function build_relationship_join( $wpdb ) {
		return " INNER JOIN {$wpdb->term_relationships} AS tr ON tr.term_taxonomy_id = tt.term_taxonomy_id";
	}

	public static function build_name_like( $wpdb, $value ) {
		return $wpdb->prepare( 't.name LIKE %s', '%' . $wpdb->esc_like( $value ) . '%' );
	}

	public static function build_description_like( $wpdb, $value ) {
		return $wpdb->prepare( 'tt.description LIKE %s', '%' . $wpdb->esc_like( $value ) . '%' );
	}

	public static function fetch_count( $wpdb, $request ) {
		return $wpdb->get_var( $request );
	}

	public static function fetch_rows( $wpdb, $request ) {
		return $wpdb->get_results( $request );
	}

	public static function build_request( $wpdb, $clauses, &$sql_clauses ) {
		$fields   = $clauses['fields'] ?? '';
		$join     = $clauses['join'] ?? '';
		$where    = $clauses['where'] ?? '';
		$distinct = $clauses['distinct'] ?? '';
		$orderby  = $clauses['orderby'] ?? '';
		$order    = $clauses['order'] ?? '';
		$limits   = $clauses['limits'] ?? '';

		if ( $where ) {
			$where = "WHERE $where";
		}

		$sql_clauses['select']  = "SELECT $distinct $fields";
		$sql_clauses['from']    = "FROM $wpdb->terms AS t $join";
		$sql_clauses['orderby'] = $orderby ? "$orderby $order" : '';
		$sql_clauses['limits']  = $limits;

		// Beginning of the string is on a new line to prevent leading whitespace. See https://core.trac.wordpress.org/ticket/56841.
		return "{$sql_clauses['select']}
			 {$sql_clauses['from']}
			 {$where}
			 {$sql_clauses['orderby']}
			 {$sql_clauses['limits']}";
	}

	public static function build_search_where( $wpdb, $search ) {
		$like = '%' . $wpdb->esc_like( $search ) . '%';

		return $wpdb->prepare( '((t.name LIKE %s) OR (t.slug LIKE %s))', $like, $like );
	}

	public static function build_orderby( $_orderby, $query_vars ) {
		$maybe_orderby_meta = false;

		if ( in_array( $_orderby, array( 'term_id', 'name', 'slug', 'term_group' ), true ) ) {
			$orderby = "t.$_orderby";
		} elseif ( in_array( $_orderby, array( 'count', 'parent', 'taxonomy', 'term_taxonomy_id', 'description' ), true ) ) {
			$orderby = "tt.$_orderby";
		} elseif ( 'term_order' === $_orderby ) {
			$orderby = 'tr.term_order';
		} elseif ( 'include' === $_orderby && ! empty( $query_vars['include'] ) ) {
			$include = implode( ',', WP_Functions_Functions::wp_parse_id_list( $query_vars['include'] ) );
			$orderby = "FIELD( t.term_id, $include )";
		} elseif ( 'slug__in' === $_orderby && ! empty( $query_vars['slug'] ) && is_array( $query_vars['slug'] ) ) {
			$slugs   = implode( "', '", array_map( 'sanitize_title_for_query', $query_vars['slug'] ) );
			$orderby = "FIELD( t.slug, '" . $slugs . "')";
		} elseif ( 'none' === $_orderby ) {
			$orderby = '';
		} elseif ( empty( $_orderby ) || 'id' === $_orderby || 'term_id' === $_orderby ) {
			$orderby = 't.term_id';
		} else {
			$orderby = 't.name';

			// This may be a value of orderby related to meta.
			$maybe_orderby_meta = true;
		}

		return array( $orderby, $maybe_orderby_meta );
	}

	public static function build_meta_orderby( $orderby_raw, $meta_clauses ) {
		$orderby = '';

		$allowed_keys       = array();
		$primary_meta_key   = null;
		$primary_meta_query = reset( $meta_clauses );
		if ( ! empty( $primary_meta_query['key'] ) ) {
			$primary_meta_key = $primary_meta_query['key'];
			$allowed_keys[]   = $primary_meta_key;
		}
		$allowed_keys[] = 'meta_value';
		$allowed_keys[] = 'meta_value_num';
		$allowed_keys   = array_merge( $allowed_keys, array_keys( $meta_clauses ) );

		if ( ! in_array( $orderby_raw, $allowed_keys, true ) ) {
			return $orderby;
		}

		switch ( $orderby_raw ) {
			case $primary_meta_key:
			case 'meta_value':
				if ( ! empty( $primary_meta_query['type'] ) ) {
					$orderby = "CAST({$primary_meta_query['alias']}.meta_value AS {$primary_meta_query['cast']})";
				} else {
					$orderby = "{$primary_meta_query['alias']}.meta_value";
				}
				break;

			case 'meta_value_num':
				$orderby = "{$primary_meta_query['alias']}.meta_value+0";
				break;

			default:
				if ( array_key_exists( $orderby_raw, $meta_clauses ) ) {
					// $orderby corresponds to a meta_query clause.
					$meta_clause = $meta_clauses[ $orderby_raw ];
					$orderby     = "CAST({$meta_clause['alias']}.meta_value AS {$meta_clause['cast']})";
				}
				break;
		}

		return $orderby;
	}
}
