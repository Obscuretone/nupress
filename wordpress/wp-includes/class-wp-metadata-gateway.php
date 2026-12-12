<?php
/**
 * Database access for object metadata.
 *
 * @package WordPress
 */

class WP_Metadata_Gateway {
	public static function count_matching_keys( $wpdb, $table, $column, $meta_key, $object_id ) {
		return $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(*) FROM $table WHERE meta_key = %s AND $column = %d",
					$meta_key,
					$object_id
				)
			);
	}

	public static function insert( $wpdb, $table, $column, $object_id, $meta_key, $meta_value ) {
		return $wpdb->insert(
			$table,
			array(
				$column      => $object_id,
				'meta_key'   => $meta_key,
				'meta_value' => $meta_value,
			)
		);
	}

	public static function find_ids_for_key( $wpdb, $table, $id_column, $column, $meta_key, $object_id ) {
		return $wpdb->get_col( $wpdb->prepare( "SELECT $id_column FROM $table WHERE meta_key = %s AND $column = %d", $meta_key, $object_id ) );
	}

	public static function update( $wpdb, $table, $data, $where, ...$formats ) {
		return $wpdb->update( $table, $data, $where, ...$formats );
	}

	public static function find_by_id( $wpdb, $table, $id_column, $meta_id ) {
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE $id_column = %d", $meta_id ) );
	}

	public static function delete_by_id( $wpdb, $table, $id_column, $meta_id ) {
		return $wpdb->delete( $table, array( $id_column => $meta_id ) );
	}

	public static function find_ids_to_delete( $wpdb, $table, $id_column, $type_column, $meta_key, $object_id, $meta_value ) {
		$query = $wpdb->prepare( "SELECT $id_column FROM $table WHERE meta_key = %s", $meta_key );

		if ( null !== $object_id ) {
			$query .= $wpdb->prepare( " AND $type_column = %d", $object_id );
		}

		if ( '' !== $meta_value && null !== $meta_value && false !== $meta_value ) {
			$query .= $wpdb->prepare( ' AND meta_value = %s', $meta_value );
		}

		return $wpdb->get_col( $query );
	}

	public static function find_objects_with_metadata( $wpdb, $table, $type_column, $meta_key, $meta_value ) {
		if ( '' !== $meta_value && null !== $meta_value && false !== $meta_value ) {
			return $wpdb->get_col( $wpdb->prepare( "SELECT $type_column FROM $table WHERE meta_key = %s AND meta_value = %s", $meta_key, $meta_value ) );
		} else {
			return $wpdb->get_col( $wpdb->prepare( "SELECT $type_column FROM $table WHERE meta_key = %s", $meta_key ) );
		}
	}

	public static function delete_by_ids( $wpdb, $table, $id_column, $meta_ids ) {
		$query = "DELETE FROM $table WHERE $id_column IN( " . implode( ',', $meta_ids ) . ' )';

		return $wpdb->query( $query );
	}

	public static function find_rows_for_objects( $wpdb, $table, $column, $id_column, $object_ids ) {
		$id_list = implode( ',', $object_ids );

		return $wpdb->get_results( "SELECT $column, meta_key, meta_value FROM $table WHERE $column IN ($id_list) ORDER BY $id_column ASC", ARRAY_A );
	}

	public static function get_table( $wpdb, $type ) {
		$table_name = $type . 'meta';

		if ( empty( $wpdb->$table_name ) ) {
			return false;
		}

		return $wpdb->$table_name;
	}

	public static function insert_install_metadata( $wpdb, $table, $column, $object_id, $metadata ) {
		$values = array();
		foreach ( $metadata as $key => $value ) {
			if ( is_array( $value ) ) {
				$value = serialize( $value );
			}
			$values[] = $wpdb->prepare( '( %d, %s, %s)', $object_id, $key, $value );
		}

		return $wpdb->query( "INSERT INTO $table ( $column, meta_key, meta_value ) VALUES " . implode( ', ', $values ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	public static function find_post_meta_keys( $wpdb ) {
		return $wpdb->get_col(
			"SELECT meta_key
		FROM $wpdb->postmeta
		GROUP BY meta_key
		ORDER BY meta_key"
		);
	}

	public static function find_post_meta_rows( $wpdb, $post_id ) {
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT meta_key, meta_value, meta_id, post_id
			FROM $wpdb->postmeta WHERE post_id = %d
			ORDER BY meta_key,meta_id",
				$post_id
			),
			ARRAY_A
		);
	}

	public static function find_public_post_meta_keys( $wpdb, $limit ) {
		return $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT meta_key
			FROM $wpdb->postmeta
			WHERE meta_key NOT BETWEEN '_' AND '_z'
			HAVING meta_key NOT LIKE %s
			ORDER BY meta_key
			LIMIT %d",
				$wpdb->esc_like( '_' ) . '%',
				$limit
			)
		);
	}

	public static function find_legacy_user_meta_row( $wpdb, $user_id, $meta_key ) {
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $wpdb->usermeta WHERE user_id = %d AND meta_key = %s", $user_id, $meta_key ) );
	}

	public static function find_legacy_user_meta_values( $wpdb, $user_id, $meta_key = null ) {
		if ( null === $meta_key ) {
			return $wpdb->get_col( $wpdb->prepare( "SELECT meta_value FROM $wpdb->usermeta WHERE user_id = %d", $user_id ) );
		}

		return $wpdb->get_col( $wpdb->prepare( "SELECT meta_value FROM $wpdb->usermeta WHERE user_id = %d AND meta_key = %s", $user_id, $meta_key ) );
	}

	public static function delete_legacy_user_meta( $wpdb, $user_id, $meta_key, $meta_value ) {
		if ( ! empty( $meta_value ) ) {
			return $wpdb->query( $wpdb->prepare( "DELETE FROM $wpdb->usermeta WHERE user_id = %d AND meta_key = %s AND meta_value = %s", $user_id, $meta_key, $meta_value ) );
		}

		return $wpdb->query( $wpdb->prepare( "DELETE FROM $wpdb->usermeta WHERE user_id = %d AND meta_key = %s", $user_id, $meta_key ) );
	}

	public static function find_expired_trash_rows( $wpdb, $table, $object_id_column, $cutoff ) {
		return $wpdb->get_results(
			$wpdb->prepare( "SELECT %i FROM %i WHERE meta_key = '_wp_trash_meta_time' AND meta_value < %d", $object_id_column, $table, $cutoff ),
			ARRAY_A
		);
	}

	public static function find_enclosure_ids( $wpdb, $post_id, $url ) {
		return $wpdb->get_col( $wpdb->prepare( "SELECT meta_id FROM $wpdb->postmeta WHERE post_id = %d AND meta_key = 'enclosure' AND meta_value LIKE %s", $post_id, $wpdb->esc_like( $url ) . '%' ) );
	}

	public static function has_enclosure( $wpdb, $post_id, $url ) {
		return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM $wpdb->postmeta WHERE post_id = %d AND meta_key = 'enclosure' AND meta_value LIKE %s", $post_id, $wpdb->esc_like( $url ) . '%' ) );
	}

	public static function find_attachments_by_file( $wpdb, $path ) {
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT post_id, meta_value FROM $wpdb->postmeta WHERE meta_key = '_wp_attached_file' AND meta_value = %s",
				$path
			)
		);
	}

	public static function find_imported_post_rows( $wpdb, $meta_key, $offset, $limit ) {
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT post_id, meta_value FROM $wpdb->postmeta WHERE meta_key = %s LIMIT %d,%d",
				$meta_key,
				$offset,
				$limit
			)
		);
	}

	public static function count_imported_post_rows( $wpdb, $meta_key ) {
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT COUNT( post_id ) AS cnt FROM $wpdb->postmeta WHERE meta_key = %s",
				$meta_key
			)
		);
	}
}
