<?php
/**
 * Database access for posts.
 *
 * @package WordPress
 */

class WP_Post_Gateway {
	public static function get_author_id( $wpdb, $post_id ) {
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT post_author FROM $wpdb->posts WHERE ID = %d LIMIT 1",
				$post_id
			)
		);
	}

	public static function clear_pending_pings( $wpdb, $post_id ) {
		return $wpdb->update( $wpdb->posts, array( 'to_ping' => '' ), array( 'ID' => $post_id ) );
	}

	public static function remove_pending_ping( $wpdb, $post_id, $url ) {
		return $wpdb->query( $wpdb->prepare( "UPDATE $wpdb->posts SET to_ping = TRIM(REPLACE(to_ping, %s, '')) WHERE ID = %d", $url, $post_id ) );
	}

	public static function append_sent_ping( $wpdb, $post_id, $url ) {
		return $wpdb->query( $wpdb->prepare( "UPDATE $wpdb->posts SET pinged = CONCAT(pinged, '\n', %s) WHERE ID = %d", $url, $post_id ) );
	}

	public static function update_comment_count( $wpdb, $post_id, $count ) {
		return $wpdb->update( $wpdb->posts, array( 'comment_count' => $count ), array( 'ID' => $post_id ) );
	}

	public static function update( $wpdb, $post_id, $fields ) {
		return $wpdb->update( $wpdb->posts, $fields, array( 'ID' => $post_id ) );
	}

	public static function insert( $wpdb, $fields ) {
		return $wpdb->insert( $wpdb->posts, $fields );
	}

	public static function delete( $wpdb, $post_id ) {
		return $wpdb->delete( $wpdb->posts, array( 'ID' => $post_id ) );
	}

	public static function find_by_id( $wpdb, $post_id ) {
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $wpdb->posts WHERE ID = %d", $post_id ) );
	}

	public static function find_instance_row( $wpdb, $post_id ) {
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $wpdb->posts WHERE ID = %d LIMIT 1", $post_id ) );
	}

	public static function find_existing_id( $wpdb, $post_id ) {
		return $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM $wpdb->posts WHERE ID = %d", $post_id ) );
	}

	public static function find_children_by_type( $wpdb, $post_id, $post_type ) {
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $wpdb->posts WHERE post_parent = %d AND post_type = %s", $post_id, $post_type ) );
	}

	public static function reparent_children_by_type( $wpdb, $post_id, $parent_id, $post_type ) {
		return $wpdb->update(
			$wpdb->posts,
			array( 'post_parent' => $parent_id ),
			array( 'post_parent' => $post_id, 'post_type' => $post_type )
		);
	}

	public static function find_revision_ids( $wpdb, $post_id ) {
		return $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM $wpdb->posts WHERE post_parent = %d AND post_type = 'revision'", $post_id ) );
	}

	public static function find_meta_ids( $wpdb, $post_id ) {
		return $wpdb->get_col( $wpdb->prepare( "SELECT meta_id FROM $wpdb->postmeta WHERE post_id = %d ", $post_id ) );
	}

	public static function find_other_attachment_thumbnail( $wpdb, $post_id, $thumbnail ) {
		return $wpdb->get_row( $wpdb->prepare( "SELECT meta_id FROM $wpdb->postmeta WHERE meta_key = '_wp_attachment_metadata' AND meta_value LIKE %s AND post_id <> %d", '%' . $wpdb->esc_like( $thumbnail ) . '%', $post_id ) );
	}

	public static function find_attachment_slug( $wpdb, $slug, $post_id ) {
		return $wpdb->get_var( $wpdb->prepare( "SELECT post_name FROM $wpdb->posts WHERE post_name = %s AND ID != %d LIMIT 1", $slug, $post_id ) );
	}

	public static function find_hierarchical_slug( $wpdb, $slug, $post_type, $post_id, $post_parent ) {
		return $wpdb->get_var( $wpdb->prepare( "SELECT post_name FROM $wpdb->posts WHERE post_name = %s AND post_type IN ( %s, 'attachment' ) AND ID != %d AND post_parent = %d LIMIT 1", $slug, $post_type, $post_id, $post_parent ) );
	}

	public static function find_post_type_slug( $wpdb, $slug, $post_type, $post_id ) {
		return $wpdb->get_var( $wpdb->prepare( "SELECT post_name FROM $wpdb->posts WHERE post_name = %s AND post_type = %s AND ID != %d LIMIT 1", $slug, $post_type, $post_id ) );
	}

	public static function find_page_ids( $wpdb ) {
		return $wpdb->get_col( "SELECT ID FROM $wpdb->posts WHERE post_type = 'page'" );
	}

	public static function find_expired_auto_draft_ids( $wpdb ) {
		return $wpdb->get_col( "SELECT ID FROM $wpdb->posts WHERE post_status = 'auto-draft' AND DATE_SUB( NOW(), INTERVAL 7 DAY ) > post_date" );
	}

	public static function find_by_ids( $wpdb, $ids ) {
		return $wpdb->get_results( sprintf( "SELECT $wpdb->posts.* FROM $wpdb->posts WHERE ID IN (%s)", implode( ',', $ids ) ) );
	}

	public static function find_parent_rows( $wpdb, $ids ) {
		return $wpdb->get_results( sprintf( "SELECT $wpdb->posts.ID, $wpdb->posts.post_parent FROM $wpdb->posts WHERE ID IN (%s)", implode( ',', $ids ) ) );
	}

	public static function find_mime_types( $wpdb, $type ) {
		return $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT post_mime_type FROM $wpdb->posts WHERE post_type = %s AND post_mime_type != ''", $type ) );
	}

	public static function find_by_path_parts( $wpdb, $parts, $post_types ) {
		$escaped_parts = \esc_sql( $parts );

		$in_string = "'" . implode( "','", $escaped_parts ) . "'";

		$post_types          = \esc_sql( $post_types );
		$post_type_in_string = "'" . implode( "','", $post_types ) . "'";
		$sql                 = "
		SELECT ID, post_name, post_parent, post_type
		FROM $wpdb->posts
		WHERE post_name IN ($in_string)
		AND post_type IN ($post_type_in_string)
		ORDER BY
			post_status = 'publish' DESC,
			post_status IN ('draft', 'pending', 'auto-draft') ASC, ID ASC
	";

		return $wpdb->get_results( $sql, OBJECT_K ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- The escaping has been applied above via esc_sql().
	}

	public static function count_by_status( $wpdb, $type, $private_author ) {
		if ( null !== $private_author ) {
			// Optimized query uses subqueries which can leverage DB indexes for better performance. See #61097.
			$query = "
			SELECT post_status, COUNT(*) AS num_posts
			FROM (
				SELECT post_status
				FROM {$wpdb->posts}
				WHERE post_type = %s AND post_status != 'private'
				UNION ALL
				SELECT post_status
				FROM {$wpdb->posts}
				WHERE post_type = %s AND post_status = 'private' AND post_author = %d
			) AS filtered_posts
		";
			$args  = array( $type, $type, $private_author );
		} else {
			$query = "
			SELECT post_status, COUNT(*) AS num_posts
			FROM {$wpdb->posts}
			WHERE post_type = %s
		";
			$args  = array( $type );
		}

		$query .= ' GROUP BY post_status';

		return (array) $wpdb->get_results(
			$wpdb->prepare( $query, ...$args ), // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Placeholders are used in the string contained in the variable.
			ARRAY_A
		);
	}

	public static function count_attachments_by_mime( $wpdb, $mime_type ) {
		$mime_where = self::build_mime_type_where( $mime_type, '' );
		$rows       = $wpdb->get_results( "SELECT post_mime_type, COUNT( * ) AS num_posts FROM $wpdb->posts WHERE post_type = 'attachment' AND post_status != 'trash' $mime_where GROUP BY post_mime_type", ARRAY_A );

		$counts = array();
		foreach ( (array) $rows as $row ) {
			$counts[ $row['post_mime_type'] ] = $row['num_posts'];
		}
		$counts['trash'] = $wpdb->get_var( "SELECT COUNT( * ) FROM $wpdb->posts WHERE post_type = 'attachment' AND post_status = 'trash' $mime_where" );

		return $counts;
	}

	public static function build_mime_type_where( $post_mime_types, $table_alias ) {
		$where     = '';
		$wildcards = array( '', '%', '%/%' );
		if ( is_string( $post_mime_types ) ) {
			$post_mime_types = array_map( 'trim', explode( ',', $post_mime_types ) );
			// Skip empty items left by extra commas, so they do not match the '' wildcard.
			$post_mime_types = array_diff( $post_mime_types, array( '' ) );
		}

		$where_clauses = array();

		foreach ( (array) $post_mime_types as $mime_type ) {
			$mime_type = preg_replace( '/\s/', '', $mime_type );
			$slashpos  = strpos( $mime_type, '/' );
			if ( false !== $slashpos ) {
				$mime_group    = preg_replace( '/[^-*.a-zA-Z0-9]/', '', substr( $mime_type, 0, $slashpos ) );
				$mime_subgroup = preg_replace( '/[^-*.+a-zA-Z0-9]/', '', substr( $mime_type, $slashpos + 1 ) );
				if ( empty( $mime_subgroup ) ) {
					$mime_subgroup = '*';
				} else {
					$mime_subgroup = str_replace( '/', '', $mime_subgroup );
				}
				$mime_pattern = "$mime_group/$mime_subgroup";
			} else {
				$mime_pattern = preg_replace( '/[^-*.a-zA-Z0-9]/', '', $mime_type );
				if ( ! str_contains( $mime_pattern, '*' ) ) {
					$mime_pattern .= '/*';
				}
			}

			$mime_pattern = preg_replace( '/\*+/', '%', $mime_pattern );

			if ( in_array( $mime_type, $wildcards, true ) ) {
				return '';
			}

			if ( str_contains( $mime_pattern, '%' ) ) {
				$where_clauses[] = empty( $table_alias ) ? "post_mime_type LIKE '$mime_pattern'" : "$table_alias.post_mime_type LIKE '$mime_pattern'";
			} else {
				$where_clauses[] = empty( $table_alias ) ? "post_mime_type = '$mime_pattern'" : "$table_alias.post_mime_type = '$mime_pattern'";
			}
		}

		if ( ! empty( $where_clauses ) ) {
			$where = ' AND (' . implode( ' OR ', $where_clauses ) . ') ';
		}

		return $where;
	}

	public static function find_last_post_time( $wpdb, $timezone, $field, $post_types, $offset ) {
		if ( ! in_array( $field, array( 'date', 'modified' ), true ) ) {
			return false;
		}

		array_walk( $post_types, array( $wpdb, 'escape_by_ref' ) );
		$post_types = "'" . implode( "', '", $post_types ) . "'";

		switch ( $timezone ) {
			case 'gmt':
				return $wpdb->get_var( "SELECT post_{$field}_gmt FROM $wpdb->posts WHERE post_status = 'publish' AND post_type IN ({$post_types}) ORDER BY post_{$field}_gmt DESC LIMIT 1" );
			case 'blog':
				return $wpdb->get_var( "SELECT post_{$field} FROM $wpdb->posts WHERE post_status = 'publish' AND post_type IN ({$post_types}) ORDER BY post_{$field}_gmt DESC LIMIT 1" );
			case 'server':
				$offset = (int) $offset;
				return $wpdb->get_var( "SELECT DATE_ADD(post_{$field}_gmt, INTERVAL '$offset' SECOND) FROM $wpdb->posts WHERE post_status = 'publish' AND post_type IN ({$post_types}) ORDER BY post_{$field}_gmt DESC LIMIT 1" );
		}

		return false;
	}

	public static function build_author_where( $wpdb, $post_type_scopes, $post_author, $full ) {
		$post_type_clauses = array();
		foreach ( $post_type_scopes as list( $post_type, $private_scope ) ) {
			$post_status_sql = "post_status = 'publish'";
			if ( true === $private_scope ) {
				$post_status_sql .= " OR post_status = 'private'";
			} elseif ( false !== $private_scope ) {
				$post_status_sql .= " OR post_status = 'private' AND post_author = " . (int) $private_scope;
			}

			$post_type_clauses[] = $wpdb->prepare( "( post_type = %s AND ( $post_status_sql ) )", $post_type );
		}

		if ( empty( $post_type_clauses ) ) {
			return $full ? 'WHERE 1 = 0' : '1 = 0';
		}

		$sql = '( ' . implode( ' OR ', $post_type_clauses ) . ' )';

		if ( null !== $post_author ) {
			$sql .= $wpdb->prepare( ' AND post_author = %d', $post_author );
		}

		if ( $full ) {
			$sql = 'WHERE ' . $sql;
		}

		return $sql;
	}

	public static function build_author_count_request( $wpdb, $where ) {
		return "SELECT COUNT(*) FROM $wpdb->posts $where";
	}

	public static function fetch_author_count( $wpdb, $request ) {
		return $wpdb->get_var( $request );
	}

	public static function build_authors_count_request( $wpdb, $where, $user_ids ) {
		return "SELECT post_author, COUNT(*) FROM $wpdb->posts $where AND post_author IN (" . implode( ',', array_map( 'intval', $user_ids ) ) . ") GROUP BY post_author";
	}

	public static function fetch_authors_counts( $wpdb, $request ) {
		return $wpdb->get_results( $request, ARRAY_N );
	}

	public static function build_user_drafts_request( $wpdb, $user_id ) {
		return $wpdb->prepare( "SELECT ID, post_title FROM $wpdb->posts WHERE post_type = 'post' AND post_status = 'draft' AND post_author = %d ORDER BY post_modified DESC", $user_id );
	}

	public static function fetch_user_drafts( $wpdb, $request ) {
		return $wpdb->get_results( $request );
	}

	public static function find_author_posts_by_types( $wpdb, $user_id, $post_types ) {
		$types = implode( "', '", \esc_sql( $post_types ) );

		return $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM $wpdb->posts WHERE post_author = %d AND post_type IN ('$types')", $user_id ) );
	}

	public static function find_author_post_ids( $wpdb, $user_id ) {
		return $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM $wpdb->posts WHERE post_author = %d", $user_id ) );
	}

	public static function reassign_author_posts( $wpdb, $user_id, $new_author_id ) {
		return $wpdb->update( $wpdb->posts, array( 'post_author' => $new_author_id ), array( 'post_author' => $user_id ) );
	}

	public static function find_ids_by_type_and_status( $wpdb, $post_type, $post_status ) {
		return $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM $wpdb->posts WHERE post_type=%s AND post_status = %s", $post_type, $post_status ) );
	}

	public static function find_author_ids_by_type( $wpdb, $post_type ) {
		return $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT post_author FROM {$wpdb->posts} WHERE post_type = %s", $post_type ) );
	}

	public static function find_export_months( $wpdb, $post_type ) {
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT DISTINCT YEAR( post_date ) AS year, MONTH( post_date ) AS month
				FROM $wpdb->posts
				WHERE post_type = %s AND post_status != 'auto-draft'
				ORDER BY post_date DESC",
				$post_type
			)
		);
	}

	public static function has_author_posts( $wpdb, $user_id ) {
		return (bool) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts}
				WHERE post_author = %d
				LIMIT 1",
				$user_id
			)
		);
	}

	public static function find_old_published_post( $wpdb ) {
		return $wpdb->get_row( "SELECT ID FROM $wpdb->posts WHERE post_date < DATE_SUB(NOW(), INTERVAL 1 MONTH) AND post_status = 'publish'" );
	}

	public static function count_nontrashed_attachments( $wpdb, $post_id ) {
		return $wpdb->get_var( $wpdb->prepare( "SELECT count(*) FROM $wpdb->posts WHERE post_type = 'attachment' AND post_status != 'trash' AND post_parent = %d", $post_id ) );
	}

	public static function set_attachment_parents( $wpdb, $ids, $parent_id ) {
		$ids_string = implode( ',', array_map( 'intval', $ids ) );

		return $wpdb->query( $wpdb->prepare( "UPDATE $wpdb->posts SET post_parent = %d WHERE post_type = 'attachment' AND ID IN ( $ids_string )", $parent_id ) );
	}

	public static function find_attachment_months( $wpdb ) {
		return $wpdb->get_results(
			"SELECT DISTINCT YEAR( post_date ) AS year, MONTH( post_date ) AS month
		FROM $wpdb->posts
		WHERE post_type = 'attachment'
		ORDER BY post_date DESC"
		);
	}

	public static function find_page_parents( $wpdb ) {
		return $wpdb->get_results( "SELECT ID, post_parent FROM $wpdb->posts WHERE post_type = 'page'" );
	}

	public static function find_id_matching_fields( $wpdb, $fields ) {
		if ( empty( $fields ) ) {
			return 0;
		}

		$query = "SELECT ID FROM $wpdb->posts WHERE 1=1";
		$args  = array();
		foreach ( $fields as $field => $value ) {
			$query .= ' AND %i = %s';
			$args[] = $field;
			$args[] = $value;
		}

		return (int) $wpdb->get_var( $wpdb->prepare( $query, $args ) );
	}

	public static function find_orphaned_menu_item_ids( $wpdb, $delete_timestamp ) {
		return $wpdb->get_col(
			$wpdb->prepare(
				"SELECT ID FROM $wpdb->posts AS p
			LEFT JOIN $wpdb->postmeta AS m ON p.ID = m.post_id
			WHERE post_type = 'nav_menu_item' AND post_status = 'draft'
			AND meta_key = '_menu_item_orphaned' AND meta_value < %d",
				$delete_timestamp
			)
		);
	}

	public static function find_child_pages_by_menu_order( $wpdb, $parent_page ) {
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT ID, post_parent, post_title
			FROM $wpdb->posts
			WHERE post_parent = %d AND post_type = 'page'
			ORDER BY menu_order",
				$parent_page
			)
		);
	}

	public static function find_list_table_months( $wpdb, $post_type, $trash ) {
		$status_clause = $trash ? "AND post_status = 'trash'" : "AND post_status NOT IN ('auto-draft', 'trash')";

		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT DISTINCT YEAR( post_date ) AS year, MONTH( post_date ) AS month
				FROM $wpdb->posts
				WHERE post_type = %s
				$status_clause
				ORDER BY post_date DESC",
				$post_type
			)
		);
	}

	public static function count_visible_author_posts( $wpdb, $post_type, $user_id, $exclude_states ) {
		$exclude_states = $exclude_states ? array_values( $exclude_states ) : array( '' );
		$placeholders   = implode( ',', array_fill( 0, count( $exclude_states ), '%s' ) );
		$args           = array_merge( array( $post_type ), $exclude_states, array( $user_id ) );

		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT( 1 )
				FROM $wpdb->posts
				WHERE post_type = %s
				AND post_status NOT IN ($placeholders)
				AND post_author = %d",
				$args
			)
		);
	}

	public static function count_visible_sticky_posts( $wpdb, $post_type, $sticky_posts ) {
		$ids = implode( ', ', array_map( 'absint', $sticky_posts ) );

		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT( 1 )
				FROM $wpdb->posts
				WHERE post_type = %s
				AND post_status NOT IN ('trash', 'auto-draft')
				AND ID IN ($ids)",
				$post_type
			)
		);
	}

	public static function count_privacy_requests_by_status( $wpdb, $post_type, $request_type ) {
		return (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT post_status, COUNT( * ) AS num_posts
				FROM {$wpdb->posts}
				WHERE post_type = %s
				AND post_name = %s
				GROUP BY post_status",
				$post_type,
				$request_type
			),
			ARRAY_A
		);
	}

	public static function find_site_page_slug( $wpdb, $site_id, $slug ) {
		return $wpdb->get_var( $wpdb->prepare( 'SELECT post_name FROM ' . $wpdb->get_blog_prefix( $site_id ) . "posts WHERE post_type = 'page' AND post_name = %s", $slug ) );
	}

	public static function find_latest_site_post_by_author( $wpdb, $site_id, $user_id ) {
		$prefix = $wpdb->get_blog_prefix( $site_id );

		return $wpdb->get_row( $wpdb->prepare( "SELECT ID, post_date_gmt FROM {$prefix}posts WHERE post_author = %d AND post_type = 'post' AND post_status = 'publish' ORDER BY post_date_gmt DESC LIMIT 1", $user_id ), ARRAY_A );
	}

	public static function count_published_posts( $wpdb ) {
		return (int) $wpdb->get_var( "SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_status = 'publish' and post_type = 'post'" );
	}

	public static function count_site_published_posts( $wpdb, $site_id ) {
		return $wpdb->get_var( "SELECT COUNT(ID) FROM " . $wpdb->get_blog_prefix( $site_id ). "posts WHERE post_status='publish' AND post_type='post'" );
	}

	public static function find_other_unpublished_posts( $wpdb, $user_ids, $user_id, $type ) {
		$ids = implode( ',', array_map( 'intval', $user_ids ) );
		$type_sql = in_array( $type, array( 'draft', 'pending' ), true )
			? $wpdb->prepare( 'post_status = %s', $type )
			: "( post_status = 'draft' OR post_status = 'pending' )";
		$direction = 'pending' === $type ? 'ASC' : 'DESC';

		return $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_title, post_author FROM $wpdb->posts WHERE post_type = 'post' AND $type_sql AND post_author IN ($ids) AND post_author != %d ORDER BY post_modified $direction", $user_id ) );
	}

	public static function build_archive_where( $wpdb, $post_type ) {
		return $wpdb->prepare( "WHERE post_type = %s AND post_status = 'publish'", $post_type );
	}

	public static function build_monthly_archive_request( $wpdb, $join, $where, $limit, $order ) {
		return "SELECT YEAR(post_date) AS `year`, MONTH(post_date) AS `month`, count(ID) as posts FROM $wpdb->posts $join $where GROUP BY YEAR(post_date), MONTH(post_date) ORDER BY post_date $order $limit";
	}

	public static function build_yearly_archive_request( $wpdb, $join, $where, $limit, $order ) {
		return "SELECT YEAR(post_date) AS `year`, count(ID) as posts FROM $wpdb->posts $join $where GROUP BY YEAR(post_date) ORDER BY post_date $order $limit";
	}

	public static function build_daily_archive_request( $wpdb, $join, $where, $limit, $order ) {
		return "SELECT YEAR(post_date) AS `year`, MONTH(post_date) AS `month`, DAYOFMONTH(post_date) AS `dayofmonth`, count(ID) as posts FROM $wpdb->posts $join $where GROUP BY YEAR(post_date), MONTH(post_date), DAYOFMONTH(post_date) ORDER BY post_date $order $limit";
	}

	public static function build_weekly_archive_request( $wpdb, $join, $where, $limit, $order, $week ) {
		return "SELECT DISTINCT $week AS `week`, YEAR( `post_date` ) AS `yr`, DATE_FORMAT( `post_date`, '%Y-%m-%d' ) AS `yyyymmdd`, count( `ID` ) AS `posts` FROM `$wpdb->posts` $join $where GROUP BY $week, YEAR( `post_date` ) ORDER BY `post_date` $order $limit";
	}

	public static function build_post_archive_request( $wpdb, $join, $where, $limit, $orderby ) {
		return "SELECT * FROM $wpdb->posts $join $where ORDER BY $orderby $limit";
	}

	public static function fetch_archive_rows( $wpdb, $request ) {
		return $wpdb->get_results( $request );
	}

	public static function find_published_post_marker( $wpdb, $post_type ) {
		return $wpdb->get_var(
			$wpdb->prepare(
				"SELECT 1 as test
			FROM $wpdb->posts
			WHERE post_type = %s
			AND post_status = 'publish'
			LIMIT 1",
				$post_type
			)
		);
	}

	public static function find_calendar_week_month( $wpdb, $year, $day_offset ) {
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT DATE_FORMAT((DATE_ADD('%d0101', INTERVAL %d DAY) ), '%%m')",
				$year,
				$day_offset
			)
		);
	}

	public static function find_previous_calendar_month( $wpdb, $year, $month, $post_type ) {
		return $wpdb->get_row(
			$wpdb->prepare(
				"SELECT MONTH(post_date) AS month, YEAR(post_date) AS year
			FROM $wpdb->posts
			WHERE post_date < '%d-%d-01'
			AND post_type = %s AND post_status = 'publish'
			ORDER BY post_date DESC
			LIMIT 1",
				$year,
				$month,
				$post_type
			)
		);
	}

	public static function find_next_calendar_month( $wpdb, $year, $month, $last_day, $post_type ) {
		return $wpdb->get_row(
			$wpdb->prepare(
				"SELECT MONTH(post_date) AS month, YEAR(post_date) AS year
			FROM $wpdb->posts
			WHERE post_date > '%d-%d-%d 23:59:59'
			AND post_type = %s AND post_status = 'publish'
			ORDER BY post_date ASC
			LIMIT 1",
				$year,
				$month,
				$last_day,
				$post_type
			)
		);
	}

	public static function find_calendar_post_days( $wpdb, $year, $month, $last_day, $post_type ) {
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT DISTINCT DAYOFMONTH(post_date)
			FROM $wpdb->posts WHERE post_date >= '%d-%d-01 00:00:00'
			AND post_type = %s AND post_status = 'publish'
			AND post_date <= '%d-%d-%d 23:59:59'",
				$year,
				$month,
				$post_type,
				$year,
				$month,
				$last_day
			),
			ARRAY_N
		);
	}

	public static function find_id_by_title_and_types( $wpdb, $page_title, $post_type ) {
		if ( is_array( $post_type ) ) {
			$post_type           = \esc_sql( $post_type );
			$post_type_in_string = "'" . implode( "','", $post_type ) . "'";
			$sql                 = $wpdb->prepare(
				"SELECT ID
			FROM $wpdb->posts
			WHERE post_title = %s
			AND post_type IN ($post_type_in_string)",
				$page_title
			);
		} else {
			$sql = $wpdb->prepare(
				"SELECT ID
			FROM $wpdb->posts
			WHERE post_title = %s
			AND post_type = %s",
				$page_title,
				$post_type
			);
		}

		return $wpdb->get_var( $sql );
	}

	public static function build_old_slug_request( $wpdb, $post_type, $slug, $year, $month, $day ) {
		$query = $wpdb->prepare( "SELECT post_id FROM $wpdb->postmeta, $wpdb->posts WHERE ID = post_id AND post_type = %s AND meta_key = '_wp_old_slug' AND meta_value = %s", $post_type, $slug );

		/*
		 * If year, monthnum, or day have been specified, make our query more precise
		 * just in case there are multiple identical _wp_old_slug values.
		 */
		if ( $year ) {
			$query .= $wpdb->prepare( ' AND YEAR(post_date) = %d', $year );
		}
		if ( $month ) {
			$query .= $wpdb->prepare( ' AND MONTH(post_date) = %d', $month );
		}
		if ( $day ) {
			$query .= $wpdb->prepare( ' AND DAYOFMONTH(post_date) = %d', $day );
		}

		return $query;
	}

	public static function build_old_date_clause( $wpdb, $year, $month, $day ) {
		$date_query = '';
		if ( $year ) {
			$date_query .= $wpdb->prepare( ' AND YEAR(pm_date.meta_value) = %d', $year );
		}
		if ( $month ) {
			$date_query .= $wpdb->prepare( ' AND MONTH(pm_date.meta_value) = %d', $month );
		}
		if ( $day ) {
			$date_query .= $wpdb->prepare( ' AND DAYOFMONTH(pm_date.meta_value) = %d', $day );
		}

		return $date_query;
	}

	public static function build_old_date_request( $wpdb, $post_type, $slug, $date_query ) {
		return $wpdb->prepare( "SELECT post_id FROM $wpdb->postmeta AS pm_date, $wpdb->posts WHERE ID = post_id AND post_type = %s AND meta_key = '_wp_old_date' AND post_name = %s" . $date_query, $post_type, $slug );
	}

	public static function find_id_by_old_slug_and_date( $wpdb, $post_type, $slug, $date_query ) {
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM $wpdb->posts, $wpdb->postmeta AS pm_slug, $wpdb->postmeta AS pm_date WHERE ID = pm_slug.post_id AND ID = pm_date.post_id AND post_type = %s AND pm_slug.meta_key = '_wp_old_slug' AND pm_slug.meta_value = %s AND pm_date.meta_key = '_wp_old_date'" . $date_query, $post_type, $slug ) );
	}

	public static function fetch_redirect_id( $wpdb, $request ) {
		return (int) $wpdb->get_var( $request );
	}

	public static function find_max_id( $wpdb ) {
		return (int) $wpdb->get_var( "SELECT MAX(ID) FROM {$wpdb->posts}" );
	}

	public static function fetch_sampled_post_ids( $wpdb, $request ) {
		return $wpdb->get_col( $request );
	}

	public static function fetch_random_post_pool( $wpdb, $request ) {
		return array_map( 'intval', $wpdb->get_col( $request . ' ORDER BY RAND() LIMIT 1000' ) );
	}

	public static function find_xmlrpc_pages( $wpdb ) {
		return $wpdb->get_results(
			"
			SELECT ID page_id,
				post_title page_title,
				post_parent page_parent_id,
				post_date_gmt,
				post_date,
				post_status
			FROM {$wpdb->posts}
			WHERE post_type = 'page'
			ORDER BY ID
		"
		);
	}

	public static function find_unattached_media_guids( $wpdb ) {
		return $wpdb->get_results( "SELECT ID, guid FROM {$wpdb->posts} WHERE post_parent = '0' AND post_type = 'attachment'" );
	}

	public static function find_pingback_title_id( $wpdb, $title ) {
		return $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM $wpdb->posts WHERE post_title RLIKE %s", $title ) );
	}

	public static function find_attachment_id_by_mime_prefix( $wpdb, $prefix ) {
		return $wpdb->get_var(
			$wpdb->prepare(
				"SELECT ID
				FROM $wpdb->posts
				WHERE post_type = 'attachment'
				AND post_mime_type LIKE %s
				LIMIT 1",
				$wpdb->esc_like( $prefix ) . '%'
			)
		);
	}

	public static function find_canonical_post_parent( $wpdb, $post_id ) {
		return $wpdb->get_results( $wpdb->prepare( "SELECT post_type, post_parent FROM $wpdb->posts WHERE ID = %d", $post_id ) );
	}

	public static function find_published_author_post_id( $wpdb, $author_id ) {
		return $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM $wpdb->posts WHERE $wpdb->posts.post_author = %d AND $wpdb->posts.post_status = 'publish' LIMIT 1", $author_id ) );
	}

	public static function build_canonical_guess_request( $wpdb, $slug, $strict_guess, $post_types, $publicly_viewable_statuses, $year, $month, $day ) {
		if ( $strict_guess ) {
			$where = $wpdb->prepare( 'post_name = %s', $slug );
		} else {
			$where = $wpdb->prepare( 'post_name LIKE %s', $wpdb->esc_like( $slug ) . '%' );
		}
		if ( is_array( $post_types ) ) {
			$where .= " AND post_type IN ('" . implode( "', '", \esc_sql( $post_types ) ) . "')";
		} else {
			$where .= $wpdb->prepare( ' AND post_type = %s', $post_types );
		}

		if ( $year ) {
			$where .= $wpdb->prepare( ' AND YEAR(post_date) = %d', $year );
		}
		if ( $month ) {
			$where .= $wpdb->prepare( ' AND MONTH(post_date) = %d', $month );
		}
		if ( $day ) {
			$where .= $wpdb->prepare( ' AND DAYOFMONTH(post_date) = %d', $day );
		}

		return "SELECT ID FROM $wpdb->posts WHERE $where AND post_status IN ('" . implode( "', '", \esc_sql( $publicly_viewable_statuses ) ) . "')";
	}

	public static function build_adjacent_post_request( $wpdb, $join, $where, $sort ) {
		return "SELECT p.ID FROM $wpdb->posts AS p $join $where $sort";
	}

	public static function fetch_adjacent_post_id( $wpdb, $request ) {
		return $wpdb->get_var( $request );
	}

	public static function find_rewrite_pages( $wpdb ) {
		return $wpdb->get_results( "SELECT ID, post_name, post_parent FROM $wpdb->posts WHERE post_type = 'page' AND post_status != 'auto-draft'" );
	}

	public static function find_rewrite_attachments( $wpdb, $id ) {
		return $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_name, post_parent FROM $wpdb->posts WHERE post_type = 'attachment' AND post_parent = %d", $id ) );
	}

	public static function count_author_posts_for_visibility( $wpdb, $where ) {
		return $wpdb->get_results(
			"SELECT DISTINCT post_author, COUNT(ID) AS count
		FROM $wpdb->posts
		WHERE " . $where . '
		GROUP BY post_author'
		);
	}

	public static function find_two_published_post_authors( $wpdb ) {
		return (array) $wpdb->get_col( "SELECT DISTINCT post_author FROM $wpdb->posts WHERE post_type = 'post' AND post_status = 'publish' LIMIT 2" );
	}

	public static function build_adjacent_term_clauses( $wpdb, $taxonomy, $term_ids ) {
		$join  = " INNER JOIN $wpdb->term_relationships AS tr ON p.ID = tr.object_id INNER JOIN $wpdb->term_taxonomy AS tt ON tr.term_taxonomy_id = tt.term_taxonomy_id";
		$where = $wpdb->prepare( 'AND tt.taxonomy = %s', $taxonomy );
		$where .= ' AND tt.term_id IN (' . implode( ',', array_map( 'intval', $term_ids ) ) . ')';

		return array( $join, $where );
	}

	public static function build_adjacent_excluded_terms( $wpdb, $excluded_terms ) {
		return " AND p.ID NOT IN ( SELECT tr.object_id FROM $wpdb->term_relationships tr LEFT JOIN $wpdb->term_taxonomy tt ON (tr.term_taxonomy_id = tt.term_taxonomy_id) WHERE tt.term_id IN (" . implode( ',', array_map( 'intval', $excluded_terms ) ) . ') )';
	}

	public static function build_adjacent_private_state( $wpdb, $state, $user_id = null ) {
		if ( null === $user_id ) {
			return $wpdb->prepare( ' OR p.post_status = %s', $state );
		}

		return $wpdb->prepare( ' OR (p.post_author = %d AND p.post_status = %s)', $user_id, $state );
	}

	public static function build_adjacent_post_where( $wpdb, $previous, $date, $post_id, $post_type, $where ) {
		$comparison_operator = $previous ? '<' : '>';

		return $wpdb->prepare( "WHERE (p.post_date $comparison_operator %s OR (p.post_date = %s AND p.ID $comparison_operator %d)) AND p.post_type = %s $where", $date, $date, $post_id, $post_type );
	}

	public static function build_adjacent_post_order( $order ) {
		return "ORDER BY p.post_date $order, p.ID $order LIMIT 1";
	}

	public static function build_random_sample_clause( $wpdb, $post_ids ) {
		return "{$wpdb->posts}.ID IN (" . implode( ',', array_map( 'intval', $post_ids ) ) . ')';
	}

	public static function build_random_pool_request( $wpdb, $request, $sample_clause ) {
		$request = str_replace( $sample_clause, '1=1', $wpdb->remove_placeholder_escape( $request ) );

		/*
		 * The post password is not indexed, so excluding password protected posts in SQL
		 * requires the database to read the full row of every eligible post. They are
		 * excluded when the post is selected from the pool instead, which allows the pool
		 * to be selected from an index.
		 */
		$password_clause = " AND {$wpdb->posts}.post_password = ''";

		if ( 1 === substr_count( $request, $password_clause ) ) {
			$request = str_replace( $password_clause, '', $request );
		}


		return $request;
	}
}
