<?php
/**
 * Database access for comments.
 *
 * @package WordPress
 */

class WP_Comment_Gateway {
	/**
	 * Checks whether a comment on a post already uses the supplied author URL.
	 *
	 * @param wpdb   $wpdb        WordPress database abstraction object.
	 * @param int    $post_id     Post ID.
	 * @param string $author_url  Comment author URL.
	 * @return bool Whether a matching comment exists.
	 */
	public static function has_comment_from_url( $wpdb, $post_id, $author_url ) {
		return (bool) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM $wpdb->comments WHERE comment_post_ID = %d AND comment_author_url = %s",
				$post_id,
				$author_url
			)
		);
	}

	public static function find_child_ids( $wpdb, $comment_id ) {
		return $wpdb->get_col( $wpdb->prepare( "SELECT comment_ID FROM $wpdb->comments WHERE comment_parent = %d", $comment_id ) );
	}

	public static function reparent_children( $wpdb, $comment_id, $parent_id ) {
		return $wpdb->update( $wpdb->comments, array( 'comment_parent' => $parent_id ), array( 'comment_parent' => $comment_id ) );
	}

	public static function find_meta_ids( $wpdb, $comment_id ) {
		return $wpdb->get_col( $wpdb->prepare( "SELECT meta_id FROM $wpdb->commentmeta WHERE comment_id = %d", $comment_id ) );
	}

	public static function delete( $wpdb, $comment_id ) {
		return $wpdb->delete( $wpdb->comments, array( 'comment_ID' => $comment_id ) );
	}

	public static function insert( $wpdb, $fields ) {
		return $wpdb->insert( $wpdb->comments, $fields );
	}

	public static function update( $wpdb, $comment_id, $fields ) {
		return $wpdb->update( $wpdb->comments, $fields, array( 'comment_ID' => $comment_id ) );
	}

	public static function find_by_ids( $wpdb, $comment_ids ) {
		return $wpdb->get_results( sprintf( "SELECT $wpdb->comments.* FROM $wpdb->comments WHERE comment_ID IN (%s)", implode( ',', array_map( 'intval', $comment_ids ) ) ) );
	}

	public static function count_approved_for_post( $wpdb, $post_id ) {
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $wpdb->comments WHERE comment_post_ID = %d AND comment_approved = '1' AND comment_type NOT IN ( 'note', 'reaction' )", $post_id ) );
	}

	public static function find_user_approval( $wpdb, $user_id ) {
		return $wpdb->get_var(
			$wpdb->prepare(
				"SELECT comment_approved
			FROM $wpdb->comments
			WHERE user_id = %d
			AND comment_approved = '1'
			LIMIT 1",
				$user_id
			)
		);
	}

	public static function find_author_approval( $wpdb, $author, $email ) {
		return $wpdb->get_var(
			$wpdb->prepare(
				"SELECT comment_approved
			FROM $wpdb->comments
			WHERE comment_author = %s
			AND comment_author_email = %s
			AND comment_approved = '1'
			LIMIT 1",
				$author,
				$email
			)
		);
	}

	public static function get_latest_approved_gmt_date( $wpdb ) {
		return $wpdb->get_var( "SELECT comment_date_gmt FROM $wpdb->comments WHERE comment_approved = '1' AND comment_type NOT IN ( 'note', 'reaction' ) ORDER BY comment_date_gmt DESC LIMIT 1" );
	}

	public static function get_latest_approved_blog_date( $wpdb ) {
		return $wpdb->get_var( "SELECT comment_date FROM $wpdb->comments WHERE comment_approved = '1' AND comment_type NOT IN ( 'note', 'reaction' ) ORDER BY comment_date_gmt DESC LIMIT 1" );
	}

	public static function get_latest_approved_server_date( $wpdb, $add_seconds_server ) {
		return $wpdb->get_var( $wpdb->prepare( "SELECT DATE_ADD(comment_date_gmt, INTERVAL %s SECOND) FROM $wpdb->comments WHERE comment_approved = '1' AND comment_type NOT IN ( 'note', 'reaction' ) ORDER BY comment_date_gmt DESC LIMIT 1", $add_seconds_server ) );
	}

	public static function find_duplicate_id( $wpdb, $post_id, $parent_id, $author, $email, $content ) {
		$dupe = $wpdb->prepare(
			"SELECT comment_ID FROM $wpdb->comments WHERE comment_post_ID = %d AND comment_parent = %s AND comment_approved != 'trash' AND ( comment_author = %s ",
			$post_id,
			$parent_id,
			$author
		);
		if ( null !== $email ) {
			$dupe .= $wpdb->prepare(
				'AND comment_author_email = %s ',
				$email
			);
		}
		$dupe .= $wpdb->prepare(
			') AND comment_content = %s LIMIT 1',
			$content
		);

		return $wpdb->get_var( $dupe );
	}

	public static function find_recent_comment_date( $wpdb, $hour_ago, $user, $email, $logged_in ) {
		$check_column = $logged_in ? '`user_id`' : '`comment_author_IP`';

		$sql = $wpdb->prepare(
			"SELECT `comment_date_gmt` FROM `$wpdb->comments` WHERE `comment_date_gmt` >= %s AND ( $check_column = %s OR `comment_author_email` = %s ) ORDER BY `comment_date_gmt` DESC LIMIT 1",
			$hour_ago,
			$user,
			$email
		);

		return $wpdb->get_var( $sql );
	}

	public static function find_untyped_id( $wpdb ) {
		return $wpdb->get_var(
			"SELECT comment_ID FROM $wpdb->comments
		WHERE comment_type = ''
		LIMIT 1"
		);
	}

	public static function find_untyped_ids( $wpdb, $limit ) {
		return $wpdb->get_col(
			$wpdb->prepare(
				"SELECT comment_ID
			FROM {$wpdb->comments}
			WHERE comment_type = ''
			ORDER BY comment_ID DESC
			LIMIT %d",
				$limit
			)
		);
	}

	public static function update_untyped_comments( $wpdb, $comment_ids ) {
		$comment_id_list = implode( ',', array_map( 'intval', $comment_ids ) );

		return $wpdb->query(
			"UPDATE {$wpdb->comments}
		SET comment_type = 'comment'
		WHERE comment_type = ''
		AND comment_ID IN ({$comment_id_list})" // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);
	}

	public static function find_by_id( $wpdb, $comment_id ) {
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $wpdb->comments WHERE comment_ID = %d LIMIT 1", $comment_id ) );
	}

	public static function find_post_comment_ids( $wpdb, $post_id ) {
		return $wpdb->get_col( $wpdb->prepare( "SELECT comment_ID FROM $wpdb->comments WHERE comment_post_ID = %d ORDER BY comment_ID DESC", $post_id ) );
	}

	public static function find_post_comment_statuses( $wpdb, $post_id ) {
		return $wpdb->get_results( $wpdb->prepare( "SELECT comment_ID, comment_approved FROM $wpdb->comments WHERE comment_post_ID = %d", $post_id ) );
	}

	public static function set_post_comment_status( $wpdb, $post_id, $status ) {
		return $wpdb->update( $wpdb->comments, array( 'comment_approved' => $status ), array( 'comment_post_ID' => $post_id ) );
	}

	public static function set_comment_statuses( $wpdb, $comment_ids, $status ) {
		$comments_in = implode( ', ', array_map( 'intval', $comment_ids ) );

		return $wpdb->query( $wpdb->prepare( "UPDATE $wpdb->comments SET comment_approved = %s WHERE comment_ID IN ($comments_in)", $status ) );
	}

	public static function find_ids_by_status_before( $wpdb, $comment_status, $delete_time ) {
		return $wpdb->get_col(
			$wpdb->prepare(
				"SELECT comment_ID FROM $wpdb->comments
				WHERE comment_approved = %s AND %s > comment_date_gmt",
				$comment_status,
				$delete_time
			)
		);
	}

	public static function find_post_id_by_author_and_date( $wpdb, $author, $date, $timezone ) {
		$date_field = 'comment_date';
		if ( 'gmt' === $timezone ) {
			$date_field = 'comment_date_gmt';
		}

		return $wpdb->get_var(
			$wpdb->prepare(
				"SELECT comment_post_ID FROM $wpdb->comments
			WHERE comment_author = %s AND $date_field = %s",
				$author,
				$date
			)
		);
	}

	public static function count_pending_by_post_ids( $wpdb, $post_id_array ) {
		$post_id_array = array_map( 'intval', $post_id_array );
		$post_id_in    = "'" . implode( "', '", $post_id_array ) . "'";

		return $wpdb->get_results( "SELECT comment_post_ID, COUNT(comment_ID) as num_comments FROM $wpdb->comments WHERE comment_post_ID IN ( $post_id_in ) AND comment_approved = '0' AND comment_type NOT IN ( 'note', 'reaction' ) GROUP BY comment_post_ID", ARRAY_A );
	}

	public static function find_pingback_comment_fields( $wpdb, $post_id ) {
		return $wpdb->get_results( $wpdb->prepare( "SELECT comment_author_url, comment_content, comment_author_IP, comment_type FROM $wpdb->comments WHERE comment_post_ID = %d", $post_id ) );
	}

	public static function find_imported_comment_rows( $wpdb, $offset, $limit ) {
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT comment_ID, comment_agent FROM $wpdb->comments LIMIT %d,%d",
				$offset,
				$limit
			)
		);
	}
}
