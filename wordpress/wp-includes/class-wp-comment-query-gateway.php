<?php
/**
 * SQL for comment queries.
 *
 * @package WordPress
 */

class WP_Comment_Query_Gateway {
	public const FOUND_ROWS_SQL = 'SELECT FOUND_ROWS()';

	public static function fetch(
		&$wpdb,
		&$query_vars,
		&$sql_clauses,
		&$meta_query_clauses,
		&$filtered_where_clause,
		&$request,
		callable $get_query_parameters,
		callable $get_search_sql,
		callable $parse_orderby,
		callable $parse_order,
		callable $date_query_sql,
		callable $filter_clauses
	) {
		// Assemble clauses related to 'comment_approved'.
		$approved_clauses = array();

		// 'status' accepts an array or a comma-separated string.
		$status_clauses = array();
		$statuses       = WP_Functions_Functions::wp_parse_list( $query_vars['status'] );

		// Empty 'status' should be interpreted as 'all'.
		if ( empty( $statuses ) ) {
			$statuses = array( 'all' );
		}

		// 'any' overrides other statuses.
		if ( ! in_array( 'any', $statuses, true ) ) {
			foreach ( $statuses as $status ) {
				switch ( $status ) {
					case 'hold':
						$status_clauses[] = "comment_approved = '0'";
						break;

					case 'approve':
						$status_clauses[] = "comment_approved = '1'";
						break;

					case 'all':
					case '':
						$status_clauses[] = "( comment_approved = '0' OR comment_approved = '1' )";
						break;

					default:
						$status_clauses[] = $wpdb->prepare( 'comment_approved = %s', $status );
						break;
				}
			}

			$approved_clauses[] = '( ' . implode( ' OR ', $status_clauses ) . ' )';
		}

		// User IDs or emails whose unapproved comments are included, regardless of $status.
		if ( ! empty( $query_vars['include_unapproved'] ) ) {
			$include_unapproved = WP_Functions_Functions::wp_parse_list( $query_vars['include_unapproved'] );

			foreach ( $include_unapproved as $unapproved_identifier ) {
				// Numeric values are assumed to be user IDs.
				if ( is_numeric( $unapproved_identifier ) ) {
					$approved_clauses[] = $wpdb->prepare( "( user_id = %d AND comment_approved = '0' )", $unapproved_identifier );
				} else {
					// Otherwise we match against email addresses.
					$query_parameters = $get_query_parameters();
				if ( ! empty( $query_parameters['unapproved'] ) && ! empty( $query_parameters['moderation-hash'] ) ) {
						// Only include requested comment.
						$approved_clauses[] = $wpdb->prepare( "( comment_author_email = %s AND comment_approved = '0' AND {$wpdb->comments}.comment_ID = %d )", $unapproved_identifier, (int) $query_parameters['unapproved'] );
					} else {
						// Include all of the author's unapproved comments.
						$approved_clauses[] = $wpdb->prepare( "( comment_author_email = %s AND comment_approved = '0' )", $unapproved_identifier );
					}
				}
			}
		}

		// Collapse comment_approved clauses into a single OR-separated clause.
		if ( ! empty( $approved_clauses ) ) {
			if ( 1 === count( $approved_clauses ) ) {
				$sql_clauses['where']['approved'] = $approved_clauses[0];
			} else {
				$sql_clauses['where']['approved'] = '( ' . implode( ' OR ', $approved_clauses ) . ' )';
			}
		}

		$order = ( 'ASC' === strtoupper( $query_vars['order'] ) ) ? 'ASC' : 'DESC';

		// Disable ORDER BY with 'none', an empty array, or boolean false.
		if ( in_array( $query_vars['orderby'], array( 'none', array(), false ), true ) ) {
			$orderby = '';
		} elseif ( ! empty( $query_vars['orderby'] ) ) {
			$ordersby = is_array( $query_vars['orderby'] ) ?
				$query_vars['orderby'] :
				preg_split( '/[,\s]/', $query_vars['orderby'] );

			$orderby_array            = array();
			$found_orderby_comment_id = false;
			foreach ( $ordersby as $_key => $_value ) {
				if ( ! $_value ) {
					continue;
				}

				if ( is_int( $_key ) ) {
					$_orderby = $_value;
					$_order   = $order;
				} else {
					$_orderby = $_key;
					$_order   = $_value;
				}

				if ( ! $found_orderby_comment_id && in_array( $_orderby, array( 'comment_ID', 'comment__in' ), true ) ) {
					$found_orderby_comment_id = true;
				}

				$parsed = $parse_orderby( $_orderby );

				if ( ! $parsed ) {
					continue;
				}

				if ( 'comment__in' === $_orderby ) {
					$orderby_array[] = $parsed;
					continue;
				}

				$orderby_array[] = $parsed . ' ' . $parse_order( $_order );
			}

			// If no valid clauses were found, order by comment_date_gmt.
			if ( empty( $orderby_array ) ) {
				$orderby_array[] = "$wpdb->comments.comment_date_gmt $order";
			}

			// To ensure determinate sorting, always include a comment_ID clause.
			if ( ! $found_orderby_comment_id ) {
				$comment_id_order = '';

				// Inherit order from comment_date or comment_date_gmt, if available.
				foreach ( $orderby_array as $orderby_clause ) {
					if ( preg_match( '/comment_date(?:_gmt)*\ (ASC|DESC)/', $orderby_clause, $match ) ) {
						$comment_id_order = $match[1];
						break;
					}
				}

				// If no date-related order is available, use the date from the first available clause.
				if ( ! $comment_id_order ) {
					foreach ( $orderby_array as $orderby_clause ) {
						if ( str_contains( 'ASC', $orderby_clause ) ) {
							$comment_id_order = 'ASC';
						} else {
							$comment_id_order = 'DESC';
						}

						break;
					}
				}

				// The logic above ensures $comment_id_order is set to 'ASC' or defaults to 'DESC'.
				$orderby_array[] = "$wpdb->comments.comment_ID $comment_id_order";
			}

			$orderby = implode( ', ', $orderby_array );
		} else {
			$orderby = "$wpdb->comments.comment_date_gmt $order";
		}

		$number = WP_Load_Functions::absint( $query_vars['number'] );
		$offset = WP_Load_Functions::absint( $query_vars['offset'] );
		$paged  = WP_Load_Functions::absint( $query_vars['paged'] );
		$limits = '';

		if ( ! empty( $number ) ) {
			if ( $offset ) {
				$limits = 'LIMIT ' . $offset . ',' . $number;
			} else {
				$limits = 'LIMIT ' . ( $number * ( $paged - 1 ) ) . ',' . $number;
			}
		}

		if ( $query_vars['count'] ) {
			$fields = 'COUNT(*)';
		} else {
			$fields = "$wpdb->comments.comment_ID";
		}

		$post_id = WP_Load_Functions::absint( $query_vars['post_id'] );
		if ( ! empty( $post_id ) ) {
			$sql_clauses['where']['post_id'] = $wpdb->prepare( 'comment_post_ID = %d', $post_id );
		}

		// Parse comment IDs for an IN clause.
		if ( ! empty( $query_vars['comment__in'] ) ) {
			$sql_clauses['where']['comment__in'] = "$wpdb->comments.comment_ID IN ( " . implode( ',', WP_Functions_Functions::wp_parse_id_list( $query_vars['comment__in'] ) ) . ' )';
		}

		// Parse comment IDs for a NOT IN clause.
		if ( ! empty( $query_vars['comment__not_in'] ) ) {
			$sql_clauses['where']['comment__not_in'] = "$wpdb->comments.comment_ID NOT IN ( " . implode( ',', WP_Functions_Functions::wp_parse_id_list( $query_vars['comment__not_in'] ) ) . ' )';
		}

		// Parse comment parent IDs for an IN clause.
		if ( ! empty( $query_vars['parent__in'] ) ) {
			$sql_clauses['where']['parent__in'] = 'comment_parent IN ( ' . implode( ',', WP_Functions_Functions::wp_parse_id_list( $query_vars['parent__in'] ) ) . ' )';
		}

		// Parse comment parent IDs for a NOT IN clause.
		if ( ! empty( $query_vars['parent__not_in'] ) ) {
			$sql_clauses['where']['parent__not_in'] = 'comment_parent NOT IN ( ' . implode( ',', WP_Functions_Functions::wp_parse_id_list( $query_vars['parent__not_in'] ) ) . ' )';
		}

		// Parse comment post IDs for an IN clause.
		if ( ! empty( $query_vars['post__in'] ) ) {
			$sql_clauses['where']['post__in'] = 'comment_post_ID IN ( ' . implode( ',', WP_Functions_Functions::wp_parse_id_list( $query_vars['post__in'] ) ) . ' )';
		}

		// Parse comment post IDs for a NOT IN clause.
		if ( ! empty( $query_vars['post__not_in'] ) ) {
			$sql_clauses['where']['post__not_in'] = 'comment_post_ID NOT IN ( ' . implode( ',', WP_Functions_Functions::wp_parse_id_list( $query_vars['post__not_in'] ) ) . ' )';
		}

		if ( '' !== $query_vars['author_email'] ) {
			$sql_clauses['where']['author_email'] = $wpdb->prepare( 'comment_author_email = %s', $query_vars['author_email'] );
		}

		if ( '' !== $query_vars['author_url'] ) {
			$sql_clauses['where']['author_url'] = $wpdb->prepare( 'comment_author_url = %s', $query_vars['author_url'] );
		}

		if ( '' !== $query_vars['karma'] ) {
			$sql_clauses['where']['karma'] = $wpdb->prepare( 'comment_karma = %d', $query_vars['karma'] );
		}

		// Filtering by comment_type: 'type', 'type__in', 'type__not_in'.
		$raw_types = array(
			'IN'     => array_merge( (array) $query_vars['type'], (array) $query_vars['type__in'] ),
			'NOT IN' => (array) $query_vars['type__not_in'],
		);

		// Exclude the 'note' and 'reaction' comment types, unless 'all' types or that type explicitly are requested.
		if ( ! in_array( 'all', $raw_types['IN'], true ) ) {
			foreach ( array( 'note', 'reaction' ) as $excluded_type ) {
				if (
					! in_array( $excluded_type, $raw_types['IN'], true ) &&
					! in_array( $excluded_type, $raw_types['NOT IN'], true )
				) {
					$raw_types['NOT IN'][] = $excluded_type;
				}
			}
		}

		$comment_types = array();
		foreach ( $raw_types as $operator => $_raw_types ) {
			$_raw_types = array_unique( $_raw_types );

			foreach ( $_raw_types as $type ) {
				switch ( $type ) {
					// An empty translates to 'all', for backward compatibility.
					case '':
					case 'all':
						break;

					case 'comment':
					case 'comments':
						$comment_types[ $operator ][] = "''";
						$comment_types[ $operator ][] = "'comment'";
						break;

					case 'pings':
						$comment_types[ $operator ][] = "'pingback'";
						$comment_types[ $operator ][] = "'trackback'";
						break;

					default:
						$comment_types[ $operator ][] = $wpdb->prepare( '%s', $type );
						break;
				}
			}

			if ( ! empty( $comment_types[ $operator ] ) ) {
				$types_sql = implode( ', ', $comment_types[ $operator ] );
				$sql_clauses['where'][ 'comment_type__' . strtolower( str_replace( ' ', '_', $operator ) ) ] = "comment_type $operator ($types_sql)";
			}
		}

		$parent = $query_vars['parent'];
		if ( $query_vars['hierarchical'] && ! $parent ) {
			$parent = 0;
		}

		if ( '' !== $parent ) {
			$sql_clauses['where']['parent'] = $wpdb->prepare( 'comment_parent = %d', $parent );
		}

		if ( is_array( $query_vars['user_id'] ) ) {
			$sql_clauses['where']['user_id'] = 'user_id IN (' . implode( ',', array_map( 'absint', $query_vars['user_id'] ) ) . ')';
		} elseif ( '' !== $query_vars['user_id'] ) {
			$sql_clauses['where']['user_id'] = $wpdb->prepare( 'user_id = %d', $query_vars['user_id'] );
		}

		// Falsey search strings are ignored.
		if ( isset( $query_vars['search'] ) && strlen( $query_vars['search'] ) ) {
			$search_sql = $get_search_sql(
				$query_vars['search'],
				array( 'comment_author', 'comment_author_email', 'comment_author_url', 'comment_author_IP', 'comment_content' )
			);

			// Strip leading 'AND'.
			$sql_clauses['where']['search'] = preg_replace( '/^\s*AND\s*/', '', $search_sql );
		}

		// If any post-related query vars are passed, join the posts table.
		$join_posts_table = false;
		$plucked          = WP_Functions_Functions::wp_array_slice_assoc( $query_vars, array( 'post_author', 'post_name', 'post_parent' ) );
		$post_fields      = array_filter( $plucked );

		if ( ! empty( $post_fields ) ) {
			$join_posts_table = true;
			foreach ( $post_fields as $field_name => $field_value ) {
				// $field_value may be an array.
				$esses = array_fill( 0, count( (array) $field_value ), '%s' );

				// phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
				$sql_clauses['where'][ $field_name ] = $wpdb->prepare( " {$wpdb->posts}.{$field_name} IN (" . implode( ',', $esses ) . ')', $field_value );
			}
		}

		// 'post_status' and 'post_type' are handled separately, due to the specialized behavior of 'any'.
		foreach ( array( 'post_status', 'post_type' ) as $field_name ) {
			$q_values = array();
			if ( ! empty( $query_vars[ $field_name ] ) ) {
				$q_values = $query_vars[ $field_name ];
				if ( ! is_array( $q_values ) ) {
					$q_values = explode( ',', $q_values );
				}

				// 'any' will cause the query var to be ignored.
				if ( in_array( 'any', $q_values, true ) || empty( $q_values ) ) {
					continue;
				}

				$join_posts_table = true;

				$esses = array_fill( 0, count( $q_values ), '%s' );

				// phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
				$sql_clauses['where'][ $field_name ] = $wpdb->prepare( " {$wpdb->posts}.{$field_name} IN (" . implode( ',', $esses ) . ')', $q_values );
			}
		}

		// Comment author IDs for an IN clause.
		if ( ! empty( $query_vars['author__in'] ) ) {
			$sql_clauses['where']['author__in'] = 'user_id IN ( ' . implode( ',', WP_Functions_Functions::wp_parse_id_list( $query_vars['author__in'] ) ) . ' )';
		}

		// Comment author IDs for a NOT IN clause.
		if ( ! empty( $query_vars['author__not_in'] ) ) {
			$sql_clauses['where']['author__not_in'] = 'user_id NOT IN ( ' . implode( ',', WP_Functions_Functions::wp_parse_id_list( $query_vars['author__not_in'] ) ) . ' )';
		}

		// Post author IDs for an IN clause.
		if ( ! empty( $query_vars['post_author__in'] ) ) {
			$join_posts_table                              = true;
			$sql_clauses['where']['post_author__in'] = 'post_author IN ( ' . implode( ',', WP_Functions_Functions::wp_parse_id_list( $query_vars['post_author__in'] ) ) . ' )';
		}

		// Post author IDs for a NOT IN clause.
		if ( ! empty( $query_vars['post_author__not_in'] ) ) {
			$join_posts_table                                  = true;
			$sql_clauses['where']['post_author__not_in'] = 'post_author NOT IN ( ' . implode( ',', WP_Functions_Functions::wp_parse_id_list( $query_vars['post_author__not_in'] ) ) . ' )';
		}

		$join    = '';
		$groupby = '';

		if ( $join_posts_table ) {
			$join .= "JOIN $wpdb->posts ON $wpdb->posts.ID = $wpdb->comments.comment_post_ID";
		}

		if ( ! empty( $meta_query_clauses ) ) {
			$join .= $meta_query_clauses['join'];

			// Strip leading 'AND'.
			$sql_clauses['where']['meta_query'] = preg_replace( '/^\s*AND\s*/', '', $meta_query_clauses['where'] );

			if ( ! $query_vars['count'] ) {
				$groupby = "{$wpdb->comments}.comment_ID";
			}
		}

		if ( ! empty( $query_vars['date_query'] ) && is_array( $query_vars['date_query'] ) ) {
			// Strip leading 'AND'.
			$sql_clauses['where']['date_query'] = preg_replace( '/^\s*AND\s*/', '', $date_query_sql() );
		}

		$where = implode( ' AND ', $sql_clauses['where'] );

		$clauses = $filter_clauses( compact( 'fields', 'join', 'where', 'orderby', 'limits', 'groupby' ) );

		$fields  = $clauses['fields'] ?? '';
		$join    = $clauses['join'] ?? '';
		$where   = $clauses['where'] ?? '';
		$orderby = $clauses['orderby'] ?? '';
		$limits  = $clauses['limits'] ?? '';
		$groupby = $clauses['groupby'] ?? '';

		$filtered_where_clause = $where;

		if ( $where ) {
			$where = 'WHERE ' . $where;
		}

		if ( $groupby ) {
			$groupby = 'GROUP BY ' . $groupby;
		}

		if ( $orderby ) {
			$orderby = "ORDER BY $orderby";
		}

		$found_rows = '';
		if ( ! $query_vars['no_found_rows'] ) {
			$found_rows = 'SQL_CALC_FOUND_ROWS';
		}

		$sql_clauses['select']  = "SELECT $found_rows $fields";
		$sql_clauses['from']    = "FROM $wpdb->comments $join";
		$sql_clauses['groupby'] = $groupby;
		$sql_clauses['orderby'] = $orderby;
		$sql_clauses['limits']  = $limits;

		// Beginning of the string is on a new line to prevent leading whitespace. See https://core.trac.wordpress.org/ticket/56841.
		$request =
			"{$sql_clauses['select']}
			 {$sql_clauses['from']}
			 {$where}
			 {$sql_clauses['groupby']}
			 {$sql_clauses['orderby']}
			 {$sql_clauses['limits']}";

		if ( $query_vars['count'] ) {
			return (int) $wpdb->get_var( $request );
		} else {
			$comment_ids = $wpdb->get_col( $request );
			return array_map( 'intval', $comment_ids );
		}
	}

	public static function get_found_count( $wpdb, $query ) {
		return (int) $wpdb->get_var( $query );
	}

	public static function build_search_clause( $wpdb, $search, $columns ) {
		$like = '%' . $wpdb->esc_like( $search ) . '%';

		$searches = array();
		foreach ( $columns as $column ) {
			$searches[] = $wpdb->prepare( "$column LIKE %s", $like );
		}

		return ' AND (' . implode( ' OR ', $searches ) . ')';
	}

	public static function parse_orderby( $wpdb, $orderby, $query_vars, $meta_query ) {
		$allowed_keys = array(
			'comment_agent',
			'comment_approved',
			'comment_author',
			'comment_author_email',
			'comment_author_IP',
			'comment_author_url',
			'comment_content',
			'comment_date',
			'comment_date_gmt',
			'comment_ID',
			'comment_karma',
			'comment_parent',
			'comment_post_ID',
			'comment_type',
			'user_id',
		);

		if ( ! empty( $query_vars['meta_key'] ) ) {
			$allowed_keys[] = $query_vars['meta_key'];
			$allowed_keys[] = 'meta_value';
			$allowed_keys[] = 'meta_value_num';
		}

		$meta_query_clauses = $meta_query->get_clauses();
		if ( $meta_query_clauses ) {
			$allowed_keys = array_merge( $allowed_keys, array_keys( $meta_query_clauses ) );
		}

		$parsed = false;
		if ( $query_vars['meta_key'] === $orderby || 'meta_value' === $orderby ) {
			$parsed = "$wpdb->commentmeta.meta_value";
		} elseif ( 'meta_value_num' === $orderby ) {
			$parsed = "$wpdb->commentmeta.meta_value+0";
		} elseif ( 'comment__in' === $orderby ) {
			$comment__in = implode( ',', array_map( 'absint', $query_vars['comment__in'] ) );
			$parsed      = "FIELD( {$wpdb->comments}.comment_ID, $comment__in )";
		} elseif ( in_array( $orderby, $allowed_keys, true ) ) {

			if ( isset( $meta_query_clauses[ $orderby ] ) ) {
				$meta_clause = $meta_query_clauses[ $orderby ];
				$parsed      = sprintf( 'CAST(%s.meta_value AS %s)', \esc_sql( $meta_clause['alias'] ), \esc_sql( $meta_clause['cast'] ) );
			} else {
				$parsed = "$wpdb->comments.$orderby";
			}
		}

		return $parsed;
	}

	public static function build_feed_request( $wpdb, $join, $where, $groupby, $orderby, $limits, $distinct = null ) {
		$select = null === $distinct ? 'SELECT' : "SELECT $distinct";
		return "$select {$wpdb->comments}.comment_ID FROM {$wpdb->comments} $join $where $groupby $orderby $limits";
	}

	public static function fetch_feed_ids( $wpdb, $request ) {
		return $wpdb->get_col( $request );
	}

	public static function build_feed_limit( $wpdb, $limit ) {
		return $wpdb->prepare( 'LIMIT %d', array( $limit ) );
	}

	public static function build_post_feed_where( $wpdb, $post_id ) {
		return $wpdb->prepare( "WHERE comment_post_ID = '%d' AND comment_approved = '1' AND {$wpdb->comments}.comment_type NOT IN ( 'note', 'reaction' )", $post_id ); // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.QuotedSimplePlaceholder -- Quoted to keep the SQL unchanged for filters.
	}

	public static function build_archive_feed_where( $wpdb, $where ) {
		return "WHERE comment_approved = '1' AND {$wpdb->comments}.comment_type NOT IN ( 'note', 'reaction' ) $where";
	}

	public static function build_site_feed_where( $wpdb ) {
		return "WHERE ( post_status = 'publish' OR ( post_status = 'inherit' AND post_type = 'attachment' ) ) AND comment_approved = '1' AND {$wpdb->comments}.comment_type NOT IN ( 'note', 'reaction' )";
	}

	public static function build_feed_join( $wpdb, $post_join = null ) {
		$join = "JOIN {$wpdb->posts} ON ( {$wpdb->comments}.comment_post_ID = {$wpdb->posts}.ID )";

		return null === $post_join ? $join : "$join $post_join ";
	}
}
