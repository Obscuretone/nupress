<?php
/**
 * Database access for user records and role data.
 *
 * @package WordPress
 */

class WP_User_Gateway {
	public static function update( $wpdb, $user_id, $data ) {
		return $wpdb->update( $wpdb->users, $data, array( 'ID' => $user_id ) );
	}

	public static function insert( $wpdb, $data ) {
		return $wpdb->insert( $wpdb->users, $data );
	}

	public static function find_nicename_conflict( $wpdb, $user_nicename, $user_login ) {
		return $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM $wpdb->users WHERE user_nicename = %s AND user_login != %s LIMIT 1", $user_nicename, $user_login ) );
	}

	public static function count_by_role( $wpdb, $blog_prefix, $roles ) {
		// Build a CPU-intensive query that will return concise information.
		$select_count = array();
		foreach ( $roles as $this_role ) {
			$select_count[] = $wpdb->prepare( 'COUNT(NULLIF(`meta_value` LIKE %s, false))', '%' . $wpdb->esc_like( '"' . $this_role . '"' ) . '%' );
		}
		$select_count[] = "COUNT(NULLIF(`meta_value` = 'a:0:{}', false))";
		$select_count   = implode( ', ', $select_count );

		// Add the meta_value index to the selection list, then run the query.
		return $wpdb->get_row(
			"
		SELECT {$select_count}, COUNT(*)
		FROM {$wpdb->usermeta}
		INNER JOIN {$wpdb->users} ON user_id = ID
		WHERE meta_key = '{$blog_prefix}capabilities'
	",
			ARRAY_N
		);
	}

	public static function find_role_metadata( $wpdb, $blog_prefix ) {
		return $wpdb->get_col(
			"
		SELECT meta_value
		FROM {$wpdb->usermeta}
		INNER JOIN {$wpdb->users} ON user_id = ID
		WHERE meta_key = '{$blog_prefix}capabilities'
	"
		);
	}

	public static function find_users_without_roles( $wpdb, $prefix, $regex ) {
		return $wpdb->get_col(
			$wpdb->prepare(
				"SELECT user_id
			FROM $wpdb->usermeta
			WHERE meta_key = '{$prefix}capabilities'
			AND meta_value NOT REGEXP %s",
				$regex
			)
		);
	}

	public static function count_users( $wpdb, $exclude_inactive ) {
		$query = "SELECT COUNT(ID) as c FROM $wpdb->users";
		if ( $exclude_inactive ) {
			$query .= " WHERE spam = '0' AND deleted = '0'";
		}

		return $wpdb->get_var( $query );
	}

	public static function find_by_field( $wpdb, $db_field, $value ) {
		if ( ! in_array( $db_field, array( 'ID', 'user_nicename', 'user_email', 'user_login' ), true ) ) {
			return null;
		}

		return $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM $wpdb->users WHERE $db_field = %s LIMIT 1",
				$value
			)
		);
	}

	public static function find_metadata_ids( $wpdb, $user_id ) {
		return $wpdb->get_col( $wpdb->prepare( "SELECT umeta_id FROM $wpdb->usermeta WHERE user_id = %d", $user_id ) );
	}

	public static function delete( $wpdb, $user_id ) {
		return $wpdb->delete( $wpdb->users, array( 'ID' => $user_id ) );
	}

	public static function find_legacy_network_admins( $wpdb, $network_id ) {
		return $wpdb->get_results( $wpdb->prepare( "SELECT u.ID, u.user_login, u.user_pass FROM $wpdb->users AS u, $wpdb->sitemeta AS sm WHERE sm.meta_key = 'admin_user_id' AND u.ID = sm.meta_value AND sm.site_id = %d", $network_id ), ARRAY_A );
	}

	public static function find_legacy_editable_user_ids( $wpdb, $level_key, $exclude_zeros ) {
		$query = $wpdb->prepare( "SELECT user_id FROM $wpdb->usermeta WHERE meta_key = %s", $level_key );
		if ( $exclude_zeros ) {
			$query .= " AND meta_value != '0'";
		}

		return $wpdb->get_col( $query );
	}

	public static function find_legacy_nonauthor_ids( $wpdb, $level_key ) {
		return $wpdb->get_col( $wpdb->prepare( "SELECT user_id FROM $wpdb->usermeta WHERE meta_key = %s AND meta_value = '0'", $level_key ) );
	}

	public static function find_legacy_editable_authors( $wpdb, $user_ids ) {
		$ids = implode( ',', array_map( 'intval', $user_ids ) );

		return $wpdb->get_results( "SELECT * FROM $wpdb->users WHERE ID IN ($ids) ORDER BY display_name" );
	}

	public static function find_legacy_user_level_rows( $wpdb, $blog_prefix ) {
		return $wpdb->get_results( "SELECT user_id, user_id AS ID, user_login, display_name, user_email, meta_value FROM $wpdb->users, $wpdb->usermeta WHERE {$wpdb->users}.ID = {$wpdb->usermeta}.user_id AND meta_key = '{$blog_prefix}capabilities' ORDER BY {$wpdb->usermeta}.user_id" );
	}

	public static function find_cache_rows( $wpdb, $user_ids ) {
		$list = implode( ',', array_map( 'intval', $user_ids ) );

		return $wpdb->get_results( "SELECT * FROM $wpdb->users WHERE ID IN ($list)" );
	}
}
