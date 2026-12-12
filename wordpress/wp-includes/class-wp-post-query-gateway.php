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

	public static function build_search_where( $wpdb, &$query_vars, $search_columns, $exclusion_prefix, $wildcard, &$allow_attachment_filenames, callable $is_user_logged_in ) {
		$search    = '';
		$searchand = '';

		foreach ( $query_vars['search_terms'] as $term ) {
			// If there is an $exclusion_prefix, terms prefixed with it should be excluded.
			$exclude = $exclusion_prefix && str_starts_with( $term, $exclusion_prefix );
			if ( $exclude ) {
				$like_op  = 'NOT LIKE';
				$andor_op = 'AND';
				$term     = substr( $term, 1 );
			} else {
				$like_op  = 'LIKE';
				$andor_op = 'OR';
			}

			if ( $wildcard && ! $exclude ) {
				$like                                 = '%' . $wpdb->esc_like( $term ) . '%';
				$query_vars['search_orderby_title'][] = $wpdb->prepare( "{$wpdb->posts}.post_title LIKE %s", $like );
			}

			$like = $wildcard . $wpdb->esc_like( $term ) . $wildcard;

			$search_columns_parts = array();
			foreach ( $search_columns as $search_column ) {
				$search_columns_parts[ $search_column ] = $wpdb->prepare( "({$wpdb->posts}.$search_column $like_op %s)", $like );
			}

			if ( ! empty( $allow_attachment_filenames ) ) {
				$search_columns_parts['attachment'] = $wpdb->prepare( "(sq1.meta_value $like_op %s)", $like );
			}

			$search .= "$searchand(" . implode( " $andor_op ", $search_columns_parts ) . ')';

			$searchand = ' AND ';
		}

		if ( ! empty( $search ) ) {
			$search = " AND ({$search}) ";
			if ( ! $is_user_logged_in() ) {
				$search .= " AND ({$wpdb->posts}.post_password = '') ";
			}
		}

		return $search;
	}

	public static function build_search_order( $wpdb, &$query_vars ) {
		if ( $query_vars['search_terms_count'] > 1 ) {
			$num_terms = count( $query_vars['search_orderby_title'] );

			// If the search terms contain negative queries, don't bother ordering by sentence matches.
			$like = '';
			if ( ! preg_match( '/(?:\s|^)\-/', $query_vars['s'] ) ) {
				$like = '%' . $wpdb->esc_like( $query_vars['s'] ) . '%';
			}

			$search_orderby = '';

			// Sentence match in 'post_title'.
			if ( $like ) {
				$search_orderby .= $wpdb->prepare( "WHEN {$wpdb->posts}.post_title LIKE %s THEN 1 ", $like );
			}

			/*
			 * Sanity limit, sort as sentence when more than 6 terms
			 * (few searches are longer than 6 terms and most titles are not).
			 */
			if ( $num_terms < 7 ) {
				// All words in title.
				$search_orderby .= 'WHEN ' . implode( ' AND ', $query_vars['search_orderby_title'] ) . ' THEN 2 ';
				// Any word in title, not needed when $num_terms == 1.
				if ( $num_terms > 1 ) {
					$search_orderby .= 'WHEN ' . implode( ' OR ', $query_vars['search_orderby_title'] ) . ' THEN 3 ';
				}
			}

			// Sentence match in 'post_content' and 'post_excerpt'.
			if ( $like ) {
				$search_orderby .= $wpdb->prepare( "WHEN {$wpdb->posts}.post_excerpt LIKE %s THEN 4 ", $like );
				$search_orderby .= $wpdb->prepare( "WHEN {$wpdb->posts}.post_content LIKE %s THEN 5 ", $like );
			}

			if ( $search_orderby ) {
				$search_orderby = '(CASE ' . $search_orderby . 'ELSE 6 END)';
			}
		} else {
			// Single word or sentence search.
			$search_orderby = reset( $query_vars['search_orderby_title'] ) . ' DESC';
		}

		return $search_orderby;
	}

	public static function build_orderby( $wpdb, $orderby, &$query_vars, $meta_query ) {
		// Used to filter values.
		$allowed_keys = array(
			'post_name',
			'post_author',
			'post_date',
			'post_title',
			'post_modified',
			'post_parent',
			'post_type',
			'name',
			'author',
			'date',
			'title',
			'modified',
			'parent',
			'type',
			'ID',
			'menu_order',
			'comment_count',
			'rand',
			'post__in',
			'post_parent__in',
			'post_name__in',
		);

		$primary_meta_key   = '';
		$primary_meta_query = false;
		$meta_clauses       = $meta_query->get_clauses();
		if ( ! empty( $meta_clauses ) ) {
			$primary_meta_query = reset( $meta_clauses );

			if ( ! empty( $primary_meta_query['key'] ) ) {
				$primary_meta_key = $primary_meta_query['key'];
				$allowed_keys[]   = $primary_meta_key;
			}

			$allowed_keys[] = 'meta_value';
			$allowed_keys[] = 'meta_value_num';
			$allowed_keys   = array_merge( $allowed_keys, array_keys( $meta_clauses ) );
		}

		// If RAND() contains a seed value, sanitize and add to allowed keys.
		$rand_with_seed = false;
		if ( preg_match( '/RAND\(([0-9]+)\)/i', $orderby, $matches ) ) {
			$orderby        = sprintf( 'RAND(%s)', (int) $matches[1] );
			$allowed_keys[] = $orderby;
			$rand_with_seed = true;
		}

		if ( ! in_array( $orderby, $allowed_keys, true ) ) {
			return false;
		}

		$orderby_clause = '';

		switch ( $orderby ) {
			case 'post_name':
			case 'post_author':
			case 'post_date':
			case 'post_title':
			case 'post_modified':
			case 'post_parent':
			case 'post_type':
			case 'ID':
			case 'menu_order':
			case 'comment_count':
				$orderby_clause = "{$wpdb->posts}.{$orderby}";
				break;
			case 'rand':
				$orderby_clause = 'RAND()';
				break;
			case $primary_meta_key:
			case 'meta_value':
				if ( ! empty( $primary_meta_query['type'] ) ) {
					$orderby_clause = "CAST({$primary_meta_query['alias']}.meta_value AS {$primary_meta_query['cast']})";
				} else {
					$orderby_clause = "{$primary_meta_query['alias']}.meta_value";
				}
				break;
			case 'meta_value_num':
				$orderby_clause = "{$primary_meta_query['alias']}.meta_value+0";
				break;
			case 'post__in':
				if ( ! empty( $query_vars['post__in'] ) ) {
					$orderby_clause = "FIELD({$wpdb->posts}.ID," . implode( ',', array_map( 'absint', $query_vars['post__in'] ) ) . ')';
				}
				break;
			case 'post_parent__in':
				if ( ! empty( $query_vars['post_parent__in'] ) ) {
					$orderby_clause = "FIELD( {$wpdb->posts}.post_parent," . implode( ', ', array_map( 'absint', $query_vars['post_parent__in'] ) ) . ' )';
				}
				break;
			case 'post_name__in':
				if ( ! empty( $query_vars['post_name__in'] ) ) {
					$post_name__in        = array_map( 'sanitize_title_for_query', $query_vars['post_name__in'] );
					$post_name__in_string = "'" . implode( "','", $post_name__in ) . "'";
					$orderby_clause       = "FIELD( {$wpdb->posts}.post_name," . $post_name__in_string . ' )';
				}
				break;
			default:
				if ( array_key_exists( $orderby, $meta_clauses ) ) {
					// $orderby corresponds to a meta_query clause.
					$meta_clause    = $meta_clauses[ $orderby ];
					$orderby_clause = "CAST({$meta_clause['alias']}.meta_value AS {$meta_clause['cast']})";
				} elseif ( $rand_with_seed ) {
					$orderby_clause = $orderby;
				} else {
					// Default: order by post field.
					$orderby_clause = "{$wpdb->posts}.post_" . WP_Formatting_Functions::sanitize_key( $orderby );
				}

				break;
		}

		return $orderby_clause;
	}

	public static function build_compact_date_where( $wpdb, $compact_date ) {
		$where = $wpdb->prepare( " AND YEAR({$wpdb->posts}.post_date)=%d", substr( $compact_date, 0, 4 ) );
		if ( strlen( $compact_date ) > 5 ) {
			$where .= $wpdb->prepare( " AND MONTH({$wpdb->posts}.post_date)=%02d", substr( $compact_date, 4, 2 ) );
		}
		if ( strlen( $compact_date ) > 7 ) {
			$where .= $wpdb->prepare( " AND DAYOFMONTH({$wpdb->posts}.post_date)=%02d", substr( $compact_date, 6, 2 ) );
		}
		if ( strlen( $compact_date ) > 9 ) {
			$where .= $wpdb->prepare( " AND HOUR({$wpdb->posts}.post_date)=%02d", substr( $compact_date, 8, 2 ) );
		}
		if ( strlen( $compact_date ) > 11 ) {
			$where .= $wpdb->prepare( " AND MINUTE({$wpdb->posts}.post_date)=%02d", substr( $compact_date, 10, 2 ) );
		}
		if ( strlen( $compact_date ) > 13 ) {
			$where .= $wpdb->prepare( " AND SECOND({$wpdb->posts}.post_date)=%02d", substr( $compact_date, 12, 2 ) );
		}

		return $where;
	}

	public static function build_post_identity_where( $wpdb, &$query_vars ) {
		$where = '';

		// If a post number is specified, load that post.
		if ( $query_vars['p'] ) {
			// The value is wrapped in an array so that an array value is queried as 0 instead of dropping the condition.
			$where .= self::build_post_id_where( $wpdb, $query_vars['p'] );
		} elseif ( $query_vars['post__in'] ) {
			// Duplicate array before sorting to allow for the orderby clause.
			$post__in_for_where = $query_vars['post__in'];
			$post__in_for_where = array_unique( array_map( 'absint', $post__in_for_where ) );
			sort( $post__in_for_where );
			$post__in = implode( ',', array_map( 'absint', $post__in_for_where ) );
			$where   .= " AND {$wpdb->posts}.ID IN ($post__in)";
		} elseif ( $query_vars['post__not_in'] ) {
			sort( $query_vars['post__not_in'] );
			$post__not_in = implode( ',', array_map( 'absint', $query_vars['post__not_in'] ) );
			$where       .= " AND {$wpdb->posts}.ID NOT IN ($post__not_in)";
		}

		if ( is_numeric( $query_vars['post_parent'] ) ) {
			$where .= $wpdb->prepare( " AND {$wpdb->posts}.post_parent = %d ", $query_vars['post_parent'] );
		} elseif ( $query_vars['post_parent__in'] ) {
			// Duplicate array before sorting to allow for the orderby clause.
			$post_parent__in_for_where = $query_vars['post_parent__in'];
			$post_parent__in_for_where = array_unique( array_map( 'absint', $post_parent__in_for_where ) );
			sort( $post_parent__in_for_where );
			$post_parent__in = implode( ',', array_map( 'absint', $post_parent__in_for_where ) );
			$where          .= " AND {$wpdb->posts}.post_parent IN ($post_parent__in)";
		} elseif ( $query_vars['post_parent__not_in'] ) {
			sort( $query_vars['post_parent__not_in'] );
			$post_parent__not_in = implode( ',', array_map( 'absint', $query_vars['post_parent__not_in'] ) );
			$where              .= " AND {$wpdb->posts}.post_parent NOT IN ($post_parent__not_in)";
		}

		return $where;
	}

	public static function build_menu_order_where( $wpdb, $menu_order ) {
		return $wpdb->prepare( " AND {$wpdb->posts}.menu_order = %d", array( $menu_order ) );
	}

	public static function build_title_where( $wpdb, $title ) {
		return $wpdb->prepare( " AND {$wpdb->posts}.post_title = %s", $title );
	}

	public static function build_page_path_id_where( $wpdb, $page_id ) {
		return $wpdb->prepare( " AND ({$wpdb->posts}.ID = '%d')", array( $page_id ) ); // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.QuotedSimplePlaceholder -- Quoted to keep the SQL unchanged for filters.
	}

	public static function build_post_id_where( $wpdb, $post_id ) {
		return $wpdb->prepare( " AND {$wpdb->posts}.ID = %d", array( $post_id ) );
	}

	public static function build_password_where( $wpdb, $password ) {
		return $wpdb->prepare( " AND {$wpdb->posts}.post_password = %s", $password );
	}

	public static function build_has_password_where( $wpdb, $has_password ) {
		return sprintf( " AND {$wpdb->posts}.post_password %s ''", $has_password ? '!=' : '=' );
	}

	public static function build_comment_status_where( $wpdb, $status ) {
		return $wpdb->prepare( " AND {$wpdb->posts}.comment_status = %s ", $status );
	}

	public static function build_ping_status_where( $wpdb, $status ) {
		return $wpdb->prepare( " AND {$wpdb->posts}.ping_status = %s ", $status );
	}

	public static function build_post_type_where( $wpdb, $type ) {
		return $wpdb->prepare( " AND {$wpdb->posts}.post_type = %s", $type );
	}

	public static function build_attachment_filename_join( $wpdb ) {
		return " LEFT JOIN {$wpdb->postmeta} AS sq1 ON ( {$wpdb->posts}.ID = sq1.post_id AND sq1.meta_key = '_wp_attached_file' )";
	}

	public static function build_parent_status_join( $wpdb ) {
		return " LEFT JOIN {$wpdb->posts} AS p2 ON ({$wpdb->posts}.post_parent = p2.ID) ";
	}

	public static function begin_type_status_clause( $wpdb, $type ) {
		return '(' . $wpdb->prepare( "{$wpdb->posts}.post_type = %s AND (", $type );
	}

	public static function append_admin_status( $wpdb, $status ) {
		return $wpdb->prepare( " OR {$wpdb->posts}.post_status = %s", $status );
	}

	public static function build_comment_count_where( $wpdb, $comparison, $count ) {
		if ( ! in_array( $comparison, array( '=', '!=', '>', '>=', '<', '<=' ), true ) ) {
			$comparison = '=';
		}

		return $wpdb->prepare( " AND {$wpdb->posts}.comment_count {$comparison} %d", $count );
	}

	public static function build_post_types_where( $wpdb, $types, $escape_individually = false ) {
		$types = $escape_individually ? array_map( 'esc_sql', $types ) : \esc_sql( $types );

		return " AND {$wpdb->posts}.post_type IN ('" . implode( "', '", $types ) . "')";
	}

	public static function build_status_predicate( $wpdb, $status, $exclude = false ) {
		$operator = $exclude ? '<>' : '=';

		return $wpdb->prepare( "{$wpdb->posts}.post_status $operator %s", $status );
	}

	public static function build_author_status_clause( $wpdb, $user_id, $predicates ) {
		return $wpdb->prepare( "({$wpdb->posts}.post_author = %d ", $user_id ) . 'AND (' . implode( ' OR ', $predicates ) . '))';
	}

	public static function append_private_status( $wpdb, $status, $author ) {
		if ( null === $author ) {
			return $wpdb->prepare( " \nOR {$wpdb->posts}.post_status = %s", $status );
		}

		return $wpdb->prepare( " \nOR ({$wpdb->posts}.post_author = %d AND {$wpdb->posts}.post_status = %s)", $author, $status );
	}

	public static function include_inherited_statuses( $wpdb, $statuswheres ) {
		foreach ( $statuswheres as $index => $statuswhere ) {
			$statuswheres[ $index ] = "($statuswhere OR ({$wpdb->posts}.post_status = 'inherit' AND " . str_replace( $wpdb->posts, 'p2', $statuswhere ) . '))';
		}

		return $statuswheres;
	}

	public static function build_post_name_where( $wpdb, $name ) {
		return $wpdb->prepare( " AND {$wpdb->posts}.post_name = %s", $name );
	}

	public static function build_post_names_where( $wpdb, $names ) {
		$names = "'" . implode( "','", \esc_sql( $names ) ) . "'";

		return " AND {$wpdb->posts}.post_name IN ($names)";
	}

	public static function build_author_list_where( $wpdb, $author_ids, $exclude = false ) {
		$operator = $exclude ? 'NOT IN' : 'IN';
		$ids      = implode( ',', array_map( 'intval', $author_ids ) );

		return " AND {$wpdb->posts}.post_author $operator ($ids) ";
	}

	public static function build_author_where( $wpdb, $author_id ) {
		return " AND ({$wpdb->posts}.post_author = " . (int) $author_id . ')';
	}

	public static function build_feed_post_ids_where( $wpdb, $post_ids ) {
		$ids = implode( ',', array_map( 'intval', $post_ids ) );

		return $ids ? "AND {$wpdb->posts}.ID IN ($ids) " : 'AND 0';
	}

	public static function build_default_orderby( $wpdb, $order ) {
		return "{$wpdb->posts}.post_date " . $order;
	}
}
