<?php
/**
 * SQL for user queries.
 *
 * @package WordPress
 */

class WP_User_Query_Gateway {
	public const FOUND_ROWS_SQL = 'SELECT FOUND_ROWS()';

	public static function build_request( $fields, $from, $where, $orderby, $limit ) {
		// Keep the existing query whitespace for filters and cache keys.
		return "SELECT {$fields}
				 {$from}
				 {$where}
				 {$orderby}
				 {$limit}";
	}

	public static function fetch_rows( $wpdb, $request ) {
		return $wpdb->get_results( $request );
	}

	public static function fetch_column( $wpdb, $request ) {
		return $wpdb->get_col( $request );
	}

	public static function fetch_found_count( $wpdb, $request ) {
		return (int) $wpdb->get_var( $request );
	}

	public static function build_search_where( $wpdb, $search, $columns, $wild ) {
		$searches      = array();
		$leading_wild  = ( 'leading' === $wild || 'both' === $wild ) ? '%' : '';
		$trailing_wild = ( 'trailing' === $wild || 'both' === $wild ) ? '%' : '';
		$like          = $leading_wild . $wpdb->esc_like( $search ) . $trailing_wild;

		foreach ( $columns as $column ) {
			if ( 'ID' === $column ) {
				$searches[] = $wpdb->prepare( "$column = %s", $search );
			} else {
				$searches[] = $wpdb->prepare( "$column LIKE %s", $like );
			}
		}

		return ' AND (' . implode( ' OR ', $searches ) . ')';
	}

	public static function build_orderby( $wpdb, $orderby, $meta_query, &$query_from, &$query_vars, callable $get_query_var ) {
		$meta_query_clauses = $meta_query->get_clauses();

		$_orderby = '';
		if ( in_array( $orderby, array( 'login', 'nicename', 'email', 'url', 'registered' ), true ) ) {
			$_orderby = 'user_' . $orderby;
		} elseif ( in_array( $orderby, array( 'user_login', 'user_nicename', 'user_email', 'user_url', 'user_registered' ), true ) ) {
			$_orderby = $orderby;
		} elseif ( 'name' === $orderby || 'display_name' === $orderby ) {
			$_orderby = 'display_name';
		} elseif ( 'post_count' === $orderby ) {
			// @todo Avoid the JOIN.
			$where             = \get_posts_by_author_sql( 'post' );
			$query_from .= " LEFT OUTER JOIN (
				SELECT post_author, COUNT(*) as post_count
				FROM $wpdb->posts
				$where
				GROUP BY post_author
			) p ON ({$wpdb->users}.ID = p.post_author)";
			$_orderby          = 'post_count';
		} elseif ( 'ID' === $orderby || 'id' === $orderby ) {
			$_orderby = 'ID';
		} elseif ( 'meta_value' === $orderby || $get_query_var( 'meta_key' ) === $orderby ) {
			$_orderby = "$wpdb->usermeta.meta_value";
		} elseif ( 'meta_value_num' === $orderby ) {
			$_orderby = "$wpdb->usermeta.meta_value+0";
		} elseif ( 'include' === $orderby && ! empty( $query_vars['include'] ) ) {
			$include     = WP_Functions_Functions::wp_parse_id_list( $query_vars['include'] );
			$include_sql = implode( ',', $include );
			$_orderby    = "FIELD( $wpdb->users.ID, $include_sql )";
		} elseif ( 'nicename__in' === $orderby ) {
			$sanitized_nicename__in = array_map( 'esc_sql', $query_vars['nicename__in'] );
			$nicename__in           = implode( "','", $sanitized_nicename__in );
			$_orderby               = "FIELD( user_nicename, '$nicename__in' )";
		} elseif ( 'login__in' === $orderby ) {
			$sanitized_login__in = array_map( 'esc_sql', $query_vars['login__in'] );
			$login__in           = implode( "','", $sanitized_login__in );
			$_orderby            = "FIELD( user_login, '$login__in' )";
		} elseif ( isset( $meta_query_clauses[ $orderby ] ) ) {
			$meta_clause = $meta_query_clauses[ $orderby ];
			$_orderby    = sprintf( 'CAST(%s.meta_value AS %s)', \esc_sql( $meta_clause['alias'] ), \esc_sql( $meta_clause['cast'] ) );
		}

		return $_orderby;
	}

	public static function build_published_posts_where( $wpdb, $blog_id, $post_types ) {
		foreach ( $post_types as &$post_type ) {
			$post_type = $wpdb->prepare( '%s', $post_type );
		}

		$posts_table        = $wpdb->get_blog_prefix( $blog_id ) . 'posts';
		return " AND $wpdb->users.ID IN ( SELECT DISTINCT $posts_table.post_author FROM $posts_table WHERE $posts_table.post_status = 'publish' AND $posts_table.post_type IN ( " . implode( ', ', $post_types ) . ' ) )';
	}

	public static function build_nicename_where( $wpdb, $value ) {
		return $wpdb->prepare( ' AND user_nicename = %s', $value );
	}

	public static function build_login_where( $wpdb, $value ) {
		return $wpdb->prepare( ' AND user_login = %s', $value );
	}

	public static function build_name_list_where( $column, $values, $exclude ) {
		$column   = 'user_nicename' === $column ? 'user_nicename' : 'user_login';
		$operator = $exclude ? 'NOT IN' : 'IN';
		$values   = implode( "','", array_map( 'esc_sql', $values ) );

		return " AND $column $operator ( '$values' )";
	}

	public static function build_limit( $wpdb, $offset, $number ) {
		return $wpdb->prepare( 'LIMIT %d, %d', $offset, $number );
	}

	public static function build_id_list_where( $wpdb, $ids, $exclude ) {
		$operator = $exclude ? 'NOT IN' : 'IN';
		$ids      = implode( ',', array_map( 'intval', $ids ) );

		return " AND $wpdb->users.ID $operator ($ids)";
	}

	public static function find_legacy_search_ids( $wpdb, $from, $where, $orderby, $limit ) {
		return $wpdb->get_col( "SELECT DISTINCT($wpdb->users.ID)" . $from . $where . $orderby . $limit );
	}

	public static function count_legacy_search_ids( $wpdb, $from, $where ) {
		return $wpdb->get_var( "SELECT COUNT(DISTINCT($wpdb->users.ID))" . $from . $where );
	}

	public static function build_legacy_search_clauses( $wpdb, $first_user, $users_per_page, $search_term, $role, $is_multisite ) {
		$limit = $wpdb->prepare(" LIMIT %d, %d", $first_user, $users_per_page);
		$orderby = ' ORDER BY user_login';

		$search_sql = '';
		if ( $search_term ) {
			$searches = array();
			$search_sql = 'AND (';
			foreach ( array('user_login', 'user_nicename', 'user_email', 'user_url', 'display_name') as $col )
				$searches[] = $wpdb->prepare( $col . ' LIKE %s', '%' . WP_Deprecated_Functions::like_escape($search_term) . '%' );
			$search_sql .= implode(' OR ', $searches);
			$search_sql .= ')';
		}

		$from = " FROM $wpdb->users";
		$where = " WHERE 1=1 $search_sql";

		if ( $role ) {
			$from .= " INNER JOIN $wpdb->usermeta ON $wpdb->users.ID = $wpdb->usermeta.user_id";
			$where .= $wpdb->prepare(" AND $wpdb->usermeta.meta_key = '{$wpdb->prefix}capabilities' AND $wpdb->usermeta.meta_value LIKE %s", '%' . $role . '%');
		} elseif ( $is_multisite ) {
			$level_key = $wpdb->prefix . 'capabilities'; // WPMU site admins don't have user_levels.
			$from .= ", $wpdb->usermeta";
			$where .= " AND $wpdb->users.ID = $wpdb->usermeta.user_id AND meta_key = '{$level_key}'";
		}

		return array( $limit, $orderby, $from, $where );
	}
}
