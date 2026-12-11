<?php
/**
 * Implements functions declared in meta.php.
 *
 * @package WordPress
 */

class WP_Meta_Functions {
	/** @see add_metadata() */
	public static function add_metadata( $meta_type, $object_id, $meta_key, $meta_value, $unique = false ) {
		global $wpdb;

		if ( ! $meta_type || ! $meta_key || ! is_numeric( $object_id ) ) {
			return false;
		}

		$object_id = WP_Load_Functions::absint( $object_id );
		if ( ! $object_id ) {
			return false;
		}

		$table = WP_Meta_Functions::_get_meta_table( $meta_type );
		if ( ! $table ) {
			return false;
		}

		$meta_subtype = WP_Meta_Functions::get_object_subtype( $meta_type, $object_id );

		$column = WP_Formatting_Functions::sanitize_key( $meta_type . '_id' );

		// expected_slashed ($meta_key)
		$meta_key   = WP_Formatting_Functions::wp_unslash( $meta_key );
		$meta_value = WP_Formatting_Functions::wp_unslash( $meta_value );
		$meta_value = WP_Meta_Functions::sanitize_meta( $meta_key, $meta_value, $meta_type, $meta_subtype );

		/**
		 * Short-circuits adding metadata of a specific type.
		 *
		 * The dynamic portion of the hook name, `$meta_type`, refers to the meta object type
		 * (blog, post, comment, term, user, or any other type with an associated meta table).
		 * Returning a non-null value will effectively short-circuit the function.
		 *
		 * Possible hook names include:
		 *
		 *  - `add_blog_metadata`
		 *  - `add_post_metadata`
		 *  - `add_comment_metadata`
		 *  - `add_term_metadata`
		 *  - `add_user_metadata`
		 *
		 * @since 3.1.0
		 *
		 * @param null|int|false $check      Whether to allow adding metadata for the given type. Return false or a meta ID
		 *                                   to short-circuit the function. Return null to continue with the default behavior.
		 * @param int            $object_id  ID of the object metadata is for.
		 * @param string         $meta_key   Metadata key.
		 * @param mixed          $meta_value Metadata value. Must be serializable if non-scalar.
		 * @param bool           $unique     Whether the specified meta key should be unique for the object.
		 */
		$check = apply_filters( "add_{$meta_type}_metadata", null, $object_id, $meta_key, $meta_value, $unique );
		if ( null !== $check ) {
			return $check;
		}

		if ( $unique && $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM $table WHERE meta_key = %s AND $column = %d",
				$meta_key,
				$object_id
			)
		) ) {
			return false;
		}

		$_meta_value = $meta_value;
		$meta_value  = WP_Functions_Functions::maybe_serialize( $meta_value );

		/**
		 * Fires immediately before meta of a specific type is added.
		 *
		 * The dynamic portion of the hook name, `$meta_type`, refers to the meta object type
		 * (blog, post, comment, term, user, or any other type with an associated meta table).
		 *
		 * Possible hook names include:
		 *
		 *  - `add_blog_meta`
		 *  - `add_post_meta`
		 *  - `add_comment_meta`
		 *  - `add_term_meta`
		 *  - `add_user_meta`
		 *
		 * @since 3.1.0
		 *
		 * @param int    $object_id   ID of the object metadata is for.
		 * @param string $meta_key    Metadata key.
		 * @param mixed  $_meta_value Metadata value.
		 */
		do_action( "add_{$meta_type}_meta", $object_id, $meta_key, $_meta_value );

		$result = $wpdb->insert(
			$table,
			array(
				$column      => $object_id,
				'meta_key'   => $meta_key,
				'meta_value' => $meta_value,
			)
		);

		if ( ! $result ) {
			return false;
		}

		$mid = (int) $wpdb->insert_id;

		wp_cache_delete( $object_id, $meta_type . '_meta' );

		/**
		 * Fires immediately after meta of a specific type is added.
		 *
		 * The dynamic portion of the hook name, `$meta_type`, refers to the meta object type
		 * (blog, post, comment, term, user, or any other type with an associated meta table).
		 *
		 * Possible hook names include:
		 *
		 *  - `added_blog_meta`
		 *  - `added_post_meta`
		 *  - `added_comment_meta`
		 *  - `added_term_meta`
		 *  - `added_user_meta`
		 *
		 * @since 2.9.0
		 *
		 * @param int    $mid         The meta ID after successful update.
		 * @param int    $object_id   ID of the object metadata is for.
		 * @param string $meta_key    Metadata key.
		 * @param mixed  $_meta_value Metadata value.
		 */
		do_action( "added_{$meta_type}_meta", $mid, $object_id, $meta_key, $_meta_value );

		return $mid;
	}

	/** @see update_metadata() */
	public static function update_metadata( $meta_type, $object_id, $meta_key, $meta_value, $prev_value = '' ) {
		global $wpdb;

		if ( ! $meta_type || ! $meta_key || ! is_numeric( $object_id ) ) {
			return false;
		}

		$object_id = WP_Load_Functions::absint( $object_id );
		if ( ! $object_id ) {
			return false;
		}

		$table = WP_Meta_Functions::_get_meta_table( $meta_type );
		if ( ! $table ) {
			return false;
		}

		$meta_subtype = WP_Meta_Functions::get_object_subtype( $meta_type, $object_id );

		$column    = WP_Formatting_Functions::sanitize_key( $meta_type . '_id' );
		$id_column = ( 'user' === $meta_type ) ? 'umeta_id' : 'meta_id';

		// expected_slashed ($meta_key)
		$raw_meta_key = $meta_key;
		$meta_key     = WP_Formatting_Functions::wp_unslash( $meta_key );
		$passed_value = $meta_value;
		$meta_value   = WP_Formatting_Functions::wp_unslash( $meta_value );
		$meta_value   = WP_Meta_Functions::sanitize_meta( $meta_key, $meta_value, $meta_type, $meta_subtype );

		/**
		 * Short-circuits updating metadata of a specific type.
		 *
		 * The dynamic portion of the hook name, `$meta_type`, refers to the meta object type
		 * (blog, post, comment, term, user, or any other type with an associated meta table).
		 * Returning a non-null value will effectively short-circuit the function.
		 *
		 * Possible hook names include:
		 *
		 *  - `update_blog_metadata`
		 *  - `update_post_metadata`
		 *  - `update_comment_metadata`
		 *  - `update_term_metadata`
		 *  - `update_user_metadata`
		 *
		 * @since 3.1.0
		 *
		 * @param null|bool $check      Whether to allow updating metadata for the given type.
		 * @param int       $object_id  ID of the object metadata is for.
		 * @param string    $meta_key   Metadata key.
		 * @param mixed     $meta_value Metadata value. Must be serializable if non-scalar.
		 * @param mixed     $prev_value Optional. Previous value to check before updating.
		 *                              If specified, only update existing metadata entries with
		 *                              this value. Otherwise, update all entries.
		 */
		$check = apply_filters( "update_{$meta_type}_metadata", null, $object_id, $meta_key, $meta_value, $prev_value );
		if ( null !== $check ) {
			return (bool) $check;
		}

		// Compare existing value to new value if no prev value given and the key exists only once.
		if ( empty( $prev_value ) ) {
			$old_value = WP_Meta_Functions::get_metadata_raw( $meta_type, $object_id, $meta_key );
			if ( is_countable( $old_value ) && count( $old_value ) === 1 ) {
				if ( $old_value[0] === $meta_value ) {
					return false;
				}
			}
		}

		$meta_ids = $wpdb->get_col( $wpdb->prepare( "SELECT $id_column FROM $table WHERE meta_key = %s AND $column = %d", $meta_key, $object_id ) );
		if ( empty( $meta_ids ) ) {
			return WP_Meta_Functions::add_metadata( $meta_type, $object_id, $raw_meta_key, $passed_value );
		}

		$_meta_value = $meta_value;
		$meta_value  = WP_Functions_Functions::maybe_serialize( $meta_value );

		$data  = compact( 'meta_value' );
		$where = array(
			$column    => $object_id,
			'meta_key' => $meta_key,
		);

		if ( ! empty( $prev_value ) ) {
			$prev_value          = WP_Functions_Functions::maybe_serialize( $prev_value );
			$where['meta_value'] = $prev_value;
		}

		foreach ( $meta_ids as $meta_id ) {
			/**
			 * Fires immediately before updating metadata of a specific type.
			 *
			 * The dynamic portion of the hook name, `$meta_type`, refers to the meta object type
			 * (blog, post, comment, term, user, or any other type with an associated meta table).
			 *
			 * Possible hook names include:
			 *
			 *  - `update_blog_meta`
			 *  - `update_post_meta`
			 *  - `update_comment_meta`
			 *  - `update_term_meta`
			 *  - `update_user_meta`
			 *
			 * @since 2.9.0
			 *
			 * @param int    $meta_id     ID of the metadata entry to update.
			 * @param int    $object_id   ID of the object metadata is for.
			 * @param string $meta_key    Metadata key.
			 * @param mixed  $_meta_value Metadata value.
			 */
			do_action( "update_{$meta_type}_meta", $meta_id, $object_id, $meta_key, $_meta_value );

			if ( 'post' === $meta_type ) {
				/**
				 * Fires immediately before updating a post's metadata.
				 *
				 * @since 2.9.0
				 *
				 * @param int    $meta_id    ID of metadata entry to update.
				 * @param int    $object_id  Post ID.
				 * @param string $meta_key   Metadata key.
				 * @param mixed  $meta_value Metadata value. This will be a PHP-serialized string representation of the value
				 *                           if the value is an array, an object, or itself a PHP-serialized string.
				 */
				do_action( 'update_postmeta', $meta_id, $object_id, $meta_key, $meta_value );
			}
		}

		$result = $wpdb->update( $table, $data, $where );
		if ( ! $result ) {
			return false;
		}

		wp_cache_delete( $object_id, $meta_type . '_meta' );

		foreach ( $meta_ids as $meta_id ) {
			/**
			 * Fires immediately after updating metadata of a specific type.
			 *
			 * The dynamic portion of the hook name, `$meta_type`, refers to the meta object type
			 * (blog, post, comment, term, user, or any other type with an associated meta table).
			 *
			 * Possible hook names include:
			 *
			 *  - `updated_blog_meta`
			 *  - `updated_post_meta`
			 *  - `updated_comment_meta`
			 *  - `updated_term_meta`
			 *  - `updated_user_meta`
			 *
			 * @since 2.9.0
			 *
			 * @param int    $meta_id     ID of updated metadata entry.
			 * @param int    $object_id   ID of the object metadata is for.
			 * @param string $meta_key    Metadata key.
			 * @param mixed  $_meta_value Metadata value.
			 */
			do_action( "updated_{$meta_type}_meta", $meta_id, $object_id, $meta_key, $_meta_value );

			if ( 'post' === $meta_type ) {
				/**
				 * Fires immediately after updating a post's metadata.
				 *
				 * @since 2.9.0
				 *
				 * @param int    $meta_id    ID of updated metadata entry.
				 * @param int    $object_id  Post ID.
				 * @param string $meta_key   Metadata key.
				 * @param mixed  $meta_value Metadata value. This will be a PHP-serialized string representation of the value
				 *                           if the value is an array, an object, or itself a PHP-serialized string.
				 */
				do_action( 'updated_postmeta', $meta_id, $object_id, $meta_key, $meta_value );
			}
		}

		return true;
	}

	/** @see delete_metadata() */
	public static function delete_metadata( $meta_type, $object_id, $meta_key, $meta_value = '', $delete_all = false ) {
		global $wpdb;

		if ( ! $meta_type || ! $meta_key || ! is_numeric( $object_id ) && ! $delete_all ) {
			return false;
		}

		$object_id = WP_Load_Functions::absint( $object_id );
		if ( ! $object_id && ! $delete_all ) {
			return false;
		}

		$table = WP_Meta_Functions::_get_meta_table( $meta_type );
		if ( ! $table ) {
			return false;
		}

		$type_column = WP_Formatting_Functions::sanitize_key( $meta_type . '_id' );
		$id_column   = ( 'user' === $meta_type ) ? 'umeta_id' : 'meta_id';

		// expected_slashed ($meta_key)
		$meta_key   = WP_Formatting_Functions::wp_unslash( $meta_key );
		$meta_value = WP_Formatting_Functions::wp_unslash( $meta_value );

		/**
		 * Short-circuits deleting metadata of a specific type.
		 *
		 * The dynamic portion of the hook name, `$meta_type`, refers to the meta object type
		 * (blog, post, comment, term, user, or any other type with an associated meta table).
		 * Returning a non-null value will effectively short-circuit the function.
		 *
		 * Possible hook names include:
		 *
		 *  - `delete_blog_metadata`
		 *  - `delete_post_metadata`
		 *  - `delete_comment_metadata`
		 *  - `delete_term_metadata`
		 *  - `delete_user_metadata`
		 *
		 * @since 3.1.0
		 *
		 * @param null|bool $delete     Whether to allow metadata deletion of the given type.
		 * @param int       $object_id  ID of the object metadata is for.
		 * @param string    $meta_key   Metadata key.
		 * @param mixed     $meta_value Metadata value. Must be serializable if non-scalar.
		 * @param bool      $delete_all Whether to delete the matching metadata entries
		 *                              for all objects, ignoring the specified $object_id.
		 *                              Default false.
		 */
		$check = apply_filters( "delete_{$meta_type}_metadata", null, $object_id, $meta_key, $meta_value, $delete_all );
		if ( null !== $check ) {
			return (bool) $check;
		}

		$_meta_value = $meta_value;
		$meta_value  = WP_Functions_Functions::maybe_serialize( $meta_value );

		$query = $wpdb->prepare( "SELECT $id_column FROM $table WHERE meta_key = %s", $meta_key );

		if ( ! $delete_all ) {
			$query .= $wpdb->prepare( " AND $type_column = %d", $object_id );
		}

		if ( '' !== $meta_value && null !== $meta_value && false !== $meta_value ) {
			$query .= $wpdb->prepare( ' AND meta_value = %s', $meta_value );
		}

		$meta_ids = $wpdb->get_col( $query );
		if ( ! count( $meta_ids ) ) {
			return false;
		}

		if ( $delete_all ) {
			if ( '' !== $meta_value && null !== $meta_value && false !== $meta_value ) {
				$object_ids = $wpdb->get_col( $wpdb->prepare( "SELECT $type_column FROM $table WHERE meta_key = %s AND meta_value = %s", $meta_key, $meta_value ) );
			} else {
				$object_ids = $wpdb->get_col( $wpdb->prepare( "SELECT $type_column FROM $table WHERE meta_key = %s", $meta_key ) );
			}
		}

		/**
		 * Fires immediately before deleting metadata of a specific type.
		 *
		 * The dynamic portion of the hook name, `$meta_type`, refers to the meta object type
		 * (blog, post, comment, term, user, or any other type with an associated meta table).
		 *
		 * Possible hook names include:
		 *
		 *  - `delete_blog_meta`
		 *  - `delete_post_meta`
		 *  - `delete_comment_meta`
		 *  - `delete_term_meta`
		 *  - `delete_user_meta`
		 *
		 * @since 3.1.0
		 *
		 * @param string[] $meta_ids    An array of metadata entry IDs to delete.
		 * @param int      $object_id   ID of the object metadata is for.
		 * @param string   $meta_key    Metadata key.
		 * @param mixed    $_meta_value Metadata value.
		 */
		do_action( "delete_{$meta_type}_meta", $meta_ids, $object_id, $meta_key, $_meta_value );

		// Old-style action.
		if ( 'post' === $meta_type ) {
			/**
			 * Fires immediately before deleting metadata for a post.
			 *
			 * @since 2.9.0
			 *
			 * @param string[] $meta_ids An array of metadata entry IDs to delete.
			 */
			do_action( 'delete_postmeta', $meta_ids );
		}

		$query = "DELETE FROM $table WHERE $id_column IN( " . implode( ',', $meta_ids ) . ' )';

		$count = $wpdb->query( $query );

		if ( ! $count ) {
			return false;
		}

		if ( $delete_all ) {
			$data = (array) $object_ids;
		} else {
			$data = array( $object_id );
		}
		wp_cache_delete_multiple( $data, $meta_type . '_meta' );

		/**
		 * Fires immediately after deleting metadata of a specific type.
		 *
		 * The dynamic portion of the hook name, `$meta_type`, refers to the meta object type
		 * (blog, post, comment, term, user, or any other type with an associated meta table).
		 *
		 * Possible hook names include:
		 *
		 *  - `deleted_blog_meta`
		 *  - `deleted_post_meta`
		 *  - `deleted_comment_meta`
		 *  - `deleted_term_meta`
		 *  - `deleted_user_meta`
		 *
		 * @since 2.9.0
		 *
		 * @param string[] $meta_ids    An array of metadata entry IDs to delete.
		 * @param int      $object_id   ID of the object metadata is for.
		 * @param string   $meta_key    Metadata key.
		 * @param mixed    $_meta_value Metadata value.
		 */
		do_action( "deleted_{$meta_type}_meta", $meta_ids, $object_id, $meta_key, $_meta_value );

		// Old-style action.
		if ( 'post' === $meta_type ) {
			/**
			 * Fires immediately after deleting metadata for a post.
			 *
			 * @since 2.9.0
			 *
			 * @param string[] $meta_ids An array of metadata entry IDs to delete.
			 */
			do_action( 'deleted_postmeta', $meta_ids );
		}

		return true;
	}

	/** @see get_metadata() */
	public static function get_metadata( $meta_type, $object_id, $meta_key = '', $single = false ) {
		$value = WP_Meta_Functions::get_metadata_raw( $meta_type, $object_id, $meta_key, $single );
		if ( ! is_null( $value ) ) {
			return $value;
		}

		return WP_Meta_Functions::get_metadata_default( $meta_type, $object_id, $meta_key, $single );
	}

	/** @see get_metadata_raw() */
	public static function get_metadata_raw( $meta_type, $object_id, $meta_key = '', $single = false ) {
		if ( ! $meta_type || ! is_numeric( $object_id ) ) {
			return false;
		}

		$object_id = WP_Load_Functions::absint( $object_id );
		if ( ! $object_id ) {
			return false;
		}

		/**
		 * Short-circuits the return value of a meta field.
		 *
		 * The dynamic portion of the hook name, `$meta_type`, refers to the meta object type
		 * (blog, post, comment, term, user, or any other type with an associated meta table).
		 * Returning a non-null value will effectively short-circuit the function.
		 *
		 * Possible filter names include:
		 *
		 *  - `get_blog_metadata`
		 *  - `get_post_metadata`
		 *  - `get_comment_metadata`
		 *  - `get_term_metadata`
		 *  - `get_user_metadata`
		 *
		 * @since 3.1.0
		 * @since 5.5.0 Added the `$meta_type` parameter.
		 *
		 * @param mixed  $value     The value to return, either a single metadata value or an array
		 *                          of values depending on the value of `$single`. Default null.
		 * @param int    $object_id ID of the object metadata is for.
		 * @param string $meta_key  Metadata key.
		 * @param bool   $single    Whether to return only the first value of the specified `$meta_key`.
		 * @param string $meta_type Type of object metadata is for. Accepts 'blog', 'post', 'comment', 'term',
		 *                          'user', or any other object type with an associated meta table.
		 */
		$check = apply_filters( "get_{$meta_type}_metadata", null, $object_id, $meta_key, $single, $meta_type );
		if ( null !== $check ) {
			if ( $single && is_array( $check ) ) {
				return $check[0];
			} else {
				return $check;
			}
		}

		$meta_cache = wp_cache_get( $object_id, $meta_type . '_meta' );

		// A cached value that is not an array is unusable, treat it as a cache miss.
		if ( ! $meta_cache || ! is_array( $meta_cache ) ) {
			$meta_cache = WP_Meta_Functions::update_meta_cache( $meta_type, array( $object_id ) );
			$meta_cache = $meta_cache[ $object_id ] ?? null;
		}

		if ( ! $meta_key ) {
			return $meta_cache;
		}

		if ( isset( $meta_cache[ $meta_key ] ) ) {
			if ( $single ) {
				return WP_Functions_Functions::maybe_unserialize( $meta_cache[ $meta_key ][0] );
			} else {
				return array_map( 'maybe_unserialize', $meta_cache[ $meta_key ] );
			}
		}

		return null;
	}

	/** @see get_metadata_default() */
	public static function get_metadata_default( $meta_type, $object_id, $meta_key, $single = false ) {
		if ( $single ) {
			$value = '';
		} else {
			$value = array();
		}

		/**
		 * Filters the default metadata value for a specified meta key and object.
		 *
		 * The dynamic portion of the hook name, `$meta_type`, refers to the meta object type
		 * (blog, post, comment, term, user, or any other type with an associated meta table).
		 *
		 * Possible filter names include:
		 *
		 *  - `default_blog_metadata`
		 *  - `default_post_metadata`
		 *  - `default_comment_metadata`
		 *  - `default_term_metadata`
		 *  - `default_user_metadata`
		 *
		 * @since 5.5.0
		 *
		 * @param mixed  $value     The value to return, either a single metadata value or an array
		 *                          of values depending on the value of `$single`.
		 * @param int    $object_id ID of the object metadata is for.
		 * @param string $meta_key  Metadata key.
		 * @param bool   $single    Whether to return only the first value of the specified `$meta_key`.
		 * @param string $meta_type Type of object metadata is for. Accepts 'blog', 'post', 'comment', 'term',
		 *                          'user', or any other object type with an associated meta table.
		 */
		$value = apply_filters( "default_{$meta_type}_metadata", $value, $object_id, $meta_key, $single, $meta_type );

		if ( ! $single && ! WP_Functions_Functions::wp_is_numeric_array( $value ) ) {
			$value = array( $value );
		}

		return $value;
	}

	/** @see metadata_exists() */
	public static function metadata_exists( $meta_type, $object_id, $meta_key ) {
		if ( ! $meta_type || ! is_numeric( $object_id ) ) {
			return false;
		}

		$object_id = WP_Load_Functions::absint( $object_id );
		if ( ! $object_id ) {
			return false;
		}

		/** This filter is documented in wp-includes/meta.php */
		$check = apply_filters( "get_{$meta_type}_metadata", null, $object_id, $meta_key, true, $meta_type );
		if ( null !== $check ) {
			return (bool) $check;
		}

		$meta_cache = wp_cache_get( $object_id, $meta_type . '_meta' );

		// A cached value that is not an array is unusable, treat it as a cache miss.
		if ( ! $meta_cache || ! is_array( $meta_cache ) ) {
			$meta_cache = WP_Meta_Functions::update_meta_cache( $meta_type, array( $object_id ) );
			$meta_cache = $meta_cache[ $object_id ] ?? null;
		}

		if ( isset( $meta_cache[ $meta_key ] ) ) {
			return true;
		}

		return false;
	}

	/** @see get_metadata_by_mid() */
	public static function get_metadata_by_mid( $meta_type, $meta_id ) {
		global $wpdb;

		if ( ! $meta_type || ! is_numeric( $meta_id ) || floor( $meta_id ) != $meta_id ) {
			return false;
		}

		$meta_id = (int) $meta_id;
		if ( $meta_id <= 0 ) {
			return false;
		}

		$table = WP_Meta_Functions::_get_meta_table( $meta_type );
		if ( ! $table ) {
			return false;
		}

		/**
		 * Short-circuits the return value when fetching a meta field by meta ID.
		 *
		 * The dynamic portion of the hook name, `$meta_type`, refers to the meta object type
		 * (blog, post, comment, term, user, or any other type with an associated meta table).
		 * Returning a non-null value will effectively short-circuit the function.
		 *
		 * Possible hook names include:
		 *
		 *  - `get_blog_metadata_by_mid`
		 *  - `get_post_metadata_by_mid`
		 *  - `get_comment_metadata_by_mid`
		 *  - `get_term_metadata_by_mid`
		 *  - `get_user_metadata_by_mid`
		 *
		 * @since 5.0.0
		 *
		 * @param stdClass|null $value   The value to return.
		 * @param int           $meta_id Meta ID.
		 */
		$check = apply_filters( "get_{$meta_type}_metadata_by_mid", null, $meta_id );
		if ( null !== $check ) {
			return $check;
		}

		$id_column = ( 'user' === $meta_type ) ? 'umeta_id' : 'meta_id';

		$meta = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE $id_column = %d", $meta_id ) );

		if ( empty( $meta ) ) {
			return false;
		}

		if ( isset( $meta->meta_value ) ) {
			$meta->meta_value = WP_Functions_Functions::maybe_unserialize( $meta->meta_value );
		}

		return $meta;
	}

	/** @see update_metadata_by_mid() */
	public static function update_metadata_by_mid( $meta_type, $meta_id, $meta_value, $meta_key = false ) {
		global $wpdb;

		// Make sure everything is valid.
		if ( ! $meta_type || ! is_numeric( $meta_id ) || floor( $meta_id ) != $meta_id ) {
			return false;
		}

		$meta_id = (int) $meta_id;
		if ( $meta_id <= 0 ) {
			return false;
		}

		$table = WP_Meta_Functions::_get_meta_table( $meta_type );
		if ( ! $table ) {
			return false;
		}

		$column    = WP_Formatting_Functions::sanitize_key( $meta_type . '_id' );
		$id_column = ( 'user' === $meta_type ) ? 'umeta_id' : 'meta_id';

		/**
		 * Short-circuits updating metadata of a specific type by meta ID.
		 *
		 * The dynamic portion of the hook name, `$meta_type`, refers to the meta object type
		 * (blog, post, comment, term, user, or any other type with an associated meta table).
		 * Returning a non-null value will effectively short-circuit the function.
		 *
		 * Possible hook names include:
		 *
		 *  - `update_blog_metadata_by_mid`
		 *  - `update_post_metadata_by_mid`
		 *  - `update_comment_metadata_by_mid`
		 *  - `update_term_metadata_by_mid`
		 *  - `update_user_metadata_by_mid`
		 *
		 * @since 5.0.0
		 *
		 * @param null|bool    $check      Whether to allow updating metadata for the given type.
		 * @param int          $meta_id    Meta ID.
		 * @param mixed        $meta_value Meta value. Must be serializable if non-scalar.
		 * @param string|false $meta_key   Meta key, if provided.
		 */
		$check = apply_filters( "update_{$meta_type}_metadata_by_mid", null, $meta_id, $meta_value, $meta_key );
		if ( null !== $check ) {
			return (bool) $check;
		}

		// Fetch the meta and go on if it's found.
		$meta = WP_Meta_Functions::get_metadata_by_mid( $meta_type, $meta_id );
		if ( $meta ) {
			$original_key = $meta->meta_key;
			$object_id    = $meta->{$column};

			/*
			 * If a new meta_key (last parameter) was specified, change the meta key,
			 * otherwise use the original key in the update statement.
			 */
			if ( false === $meta_key ) {
				$meta_key = $original_key;
			} elseif ( ! is_string( $meta_key ) ) {
				return false;
			}

			$meta_subtype = WP_Meta_Functions::get_object_subtype( $meta_type, $object_id );

			// Sanitize the meta.
			$_meta_value = $meta_value;
			$meta_value  = WP_Meta_Functions::sanitize_meta( $meta_key, $meta_value, $meta_type, $meta_subtype );
			$meta_value  = WP_Functions_Functions::maybe_serialize( $meta_value );

			// Format the data query arguments.
			$data = array(
				'meta_key'   => $meta_key,
				'meta_value' => $meta_value,
			);

			// Format the where query arguments.
			$where               = array();
			$where[ $id_column ] = $meta_id;

			/** This action is documented in wp-includes/meta.php */
			do_action( "update_{$meta_type}_meta", $meta_id, $object_id, $meta_key, $_meta_value );

			if ( 'post' === $meta_type ) {
				/** This action is documented in wp-includes/meta.php */
				do_action( 'update_postmeta', $meta_id, $object_id, $meta_key, $meta_value );
			}

			// Run the update query, all fields in $data are %s, $where is a %d.
			$result = $wpdb->update( $table, $data, $where, '%s', '%d' );
			if ( ! $result ) {
				return false;
			}

			// Clear the caches.
			wp_cache_delete( $object_id, $meta_type . '_meta' );

			/** This action is documented in wp-includes/meta.php */
			do_action( "updated_{$meta_type}_meta", $meta_id, $object_id, $meta_key, $_meta_value );

			if ( 'post' === $meta_type ) {
				/** This action is documented in wp-includes/meta.php */
				do_action( 'updated_postmeta', $meta_id, $object_id, $meta_key, $meta_value );
			}

			return true;
		}

		// And if the meta was not found.
		return false;
	}

	/** @see delete_metadata_by_mid() */
	public static function delete_metadata_by_mid( $meta_type, $meta_id ) {
		global $wpdb;

		// Make sure everything is valid.
		if ( ! $meta_type || ! is_numeric( $meta_id ) || floor( $meta_id ) != $meta_id ) {
			return false;
		}

		$meta_id = (int) $meta_id;
		if ( $meta_id <= 0 ) {
			return false;
		}

		$table = WP_Meta_Functions::_get_meta_table( $meta_type );
		if ( ! $table ) {
			return false;
		}

		// Object and ID columns.
		$column    = WP_Formatting_Functions::sanitize_key( $meta_type . '_id' );
		$id_column = ( 'user' === $meta_type ) ? 'umeta_id' : 'meta_id';

		/**
		 * Short-circuits deleting metadata of a specific type by meta ID.
		 *
		 * The dynamic portion of the hook name, `$meta_type`, refers to the meta object type
		 * (blog, post, comment, term, user, or any other type with an associated meta table).
		 * Returning a non-null value will effectively short-circuit the function.
		 *
		 * Possible hook names include:
		 *
		 *  - `delete_blog_metadata_by_mid`
		 *  - `delete_post_metadata_by_mid`
		 *  - `delete_comment_metadata_by_mid`
		 *  - `delete_term_metadata_by_mid`
		 *  - `delete_user_metadata_by_mid`
		 *
		 * @since 5.0.0
		 *
		 * @param null|bool $delete  Whether to allow metadata deletion of the given type.
		 * @param int       $meta_id Meta ID.
		 */
		$check = apply_filters( "delete_{$meta_type}_metadata_by_mid", null, $meta_id );
		if ( null !== $check ) {
			return (bool) $check;
		}

		// Fetch the meta and go on if it's found.
		$meta = WP_Meta_Functions::get_metadata_by_mid( $meta_type, $meta_id );
		if ( $meta ) {
			$object_id = (int) $meta->{$column};

			/** This action is documented in wp-includes/meta.php */
			do_action( "delete_{$meta_type}_meta", (array) $meta_id, $object_id, $meta->meta_key, $meta->meta_value );

			// Old-style action.
			if ( 'post' === $meta_type || 'comment' === $meta_type ) {
				/**
				 * Fires immediately before deleting post or comment metadata of a specific type.
				 *
				 * The dynamic portion of the hook name, `$meta_type`, refers to the meta
				 * object type (post or comment).
				 *
				 * Possible hook names include:
				 *
				 *  - `delete_postmeta`
				 *  - `delete_commentmeta`
				 *
				 * @since 3.4.0
				 *
				 * @param int $meta_id ID of the metadata entry to delete.
				 */
				do_action( "delete_{$meta_type}meta", $meta_id );
			}

			// Run the query, will return true if deleted, false otherwise.
			$result = (bool) $wpdb->delete( $table, array( $id_column => $meta_id ) );

			// Clear the caches.
			wp_cache_delete( $object_id, $meta_type . '_meta' );

			/** This action is documented in wp-includes/meta.php */
			do_action( "deleted_{$meta_type}_meta", (array) $meta_id, $object_id, $meta->meta_key, $meta->meta_value );

			// Old-style action.
			if ( 'post' === $meta_type || 'comment' === $meta_type ) {
				/**
				 * Fires immediately after deleting post or comment metadata of a specific type.
				 *
				 * The dynamic portion of the hook name, `$meta_type`, refers to the meta
				 * object type (post or comment).
				 *
				 * Possible hook names include:
				 *
				 *  - `deleted_postmeta`
				 *  - `deleted_commentmeta`
				 *
				 * @since 3.4.0
				 *
				 * @param int $meta_id Deleted metadata entry ID.
				 */
				do_action( "deleted_{$meta_type}meta", $meta_id );
			}

			return $result;

		}

		// Meta ID was not found.
		return false;
	}

	/** @see update_meta_cache() */
	public static function update_meta_cache( $meta_type, $object_ids ) {
		global $wpdb;

		if ( ! $meta_type || ! $object_ids ) {
			return false;
		}

		$table = WP_Meta_Functions::_get_meta_table( $meta_type );
		if ( ! $table ) {
			return false;
		}

		$column = WP_Formatting_Functions::sanitize_key( $meta_type . '_id' );

		if ( ! is_array( $object_ids ) ) {
			$object_ids = preg_replace( '|[^0-9,]|', '', $object_ids );
			$object_ids = explode( ',', $object_ids );
		}

		$object_ids = array_map( 'intval', $object_ids );

		/**
		 * Short-circuits updating the metadata cache of a specific type.
		 *
		 * The dynamic portion of the hook name, `$meta_type`, refers to the meta object type
		 * (blog, post, comment, term, user, or any other type with an associated meta table).
		 * Returning a non-null value will effectively short-circuit the function.
		 *
		 * Possible hook names include:
		 *
		 *  - `update_blog_metadata_cache`
		 *  - `update_post_metadata_cache`
		 *  - `update_comment_metadata_cache`
		 *  - `update_term_metadata_cache`
		 *  - `update_user_metadata_cache`
		 *
		 * @since 5.0.0
		 *
		 * @param mixed $check      Whether to allow updating the meta cache of the given type.
		 * @param int[] $object_ids Array of object IDs to update the meta cache for.
		 */
		$check = apply_filters( "update_{$meta_type}_metadata_cache", null, $object_ids );
		if ( null !== $check ) {
			return (bool) $check;
		}

		$cache_group       = $meta_type . '_meta';
		$non_cached_ids    = array();
		$invalid_cache_ids = array();
		$cache             = array();
		$cache_values      = wp_cache_get_multiple( $object_ids, $cache_group );

		foreach ( $cache_values as $id => $cached_object ) {
			if ( false === $cached_object ) {
				$non_cached_ids[] = $id;
			} elseif ( ! is_array( $cached_object ) ) {
				// A cached value that is not an array is unusable, treat it as a cache miss.
				$non_cached_ids[]    = $id;
				$invalid_cache_ids[] = $id;
			} else {
				$cache[ $id ] = $cached_object;
			}
		}

		/*
		 * Remove unusable cached values so that the regenerated values can be added.
		 * A delete followed by an add is used instead of wp_cache_set_multiple()
		 * so that wp_suspend_cache_addition() is still respected.
		 */
		if ( ! empty( $invalid_cache_ids ) ) {
			wp_cache_delete_multiple( $invalid_cache_ids, $cache_group );
		}

		if ( empty( $non_cached_ids ) ) {
			return $cache;
		}

		// Get meta info.
		$id_list   = implode( ',', $non_cached_ids );
		$id_column = ( 'user' === $meta_type ) ? 'umeta_id' : 'meta_id';

		$meta_list = $wpdb->get_results( "SELECT $column, meta_key, meta_value FROM $table WHERE $column IN ($id_list) ORDER BY $id_column ASC", ARRAY_A );

		if ( ! empty( $meta_list ) ) {
			foreach ( $meta_list as $metarow ) {
				$mpid = (int) $metarow[ $column ];
				$mkey = $metarow['meta_key'];
				$mval = $metarow['meta_value'];

				// Force subkeys to be array type.
				if ( ! isset( $cache[ $mpid ] ) || ! is_array( $cache[ $mpid ] ) ) {
					$cache[ $mpid ] = array();
				}
				if ( ! isset( $cache[ $mpid ][ $mkey ] ) || ! is_array( $cache[ $mpid ][ $mkey ] ) ) {
					$cache[ $mpid ][ $mkey ] = array();
				}

				// Add a value to the current pid/key.
				$cache[ $mpid ][ $mkey ][] = $mval;
			}
		}

		$data = array();
		foreach ( $non_cached_ids as $id ) {
			$cache[ $id ] ??= array();
			$data[ $id ]    = $cache[ $id ];
		}

		wp_cache_add_multiple( $data, $cache_group );

		return $cache;
	}

	/** @see wp_metadata_lazyloader() */
	public static function wp_metadata_lazyloader() {
		static $wp_metadata_lazyloader;

		if ( null === $wp_metadata_lazyloader ) {
			$wp_metadata_lazyloader = new WP_Metadata_Lazyloader();
		}

		return $wp_metadata_lazyloader;
	}

	/** @see get_meta_sql() */
	public static function get_meta_sql( $meta_query, $type, $primary_table, $primary_id_column, $context = null ) {
		$meta_query_obj = new WP_Meta_Query( $meta_query );
		return $meta_query_obj->get_sql( $type, $primary_table, $primary_id_column, $context );
	}

	/** @see _get_meta_table() */
	public static function _get_meta_table( $type ) {
		global $wpdb;

		$table_name = $type . 'meta';

		if ( empty( $wpdb->$table_name ) ) {
			return false;
		}

		return $wpdb->$table_name;
	}

	/** @see is_protected_meta() */
	public static function is_protected_meta( $meta_key, $meta_type = '' ) {
		$sanitized_key = preg_replace( "/[^\x20-\x7E\p{L}]/", '', $meta_key );
		$protected     = strlen( $sanitized_key ) > 0 && ( '_' === $sanitized_key[0] );

		/**
		 * Filters whether a meta key is considered protected.
		 *
		 * @since 3.2.0
		 *
		 * @param bool   $protected Whether the key is considered protected.
		 * @param string $meta_key  Metadata key.
		 * @param string $meta_type Type of object metadata is for. Accepts 'blog', 'post', 'comment', 'term',
		 *                          'user', or any other object type with an associated meta table.
		 */
		return apply_filters( 'is_protected_meta', $protected, $meta_key, $meta_type );
	}

	/** @see sanitize_meta() */
	public static function sanitize_meta( $meta_key, $meta_value, $object_type, $object_subtype = '' ) {
		if ( ! empty( $object_subtype ) && WP_Plugin_Functions::has_filter( "sanitize_{$object_type}_meta_{$meta_key}_for_{$object_subtype}" ) ) {

			/**
			 * Filters the sanitization of a specific meta key of a specific meta type and subtype.
			 *
			 * The dynamic portions of the hook name, `$object_type`, `$meta_key`,
			 * and `$object_subtype`, refer to the metadata object type (blog, comment, post, term, or user),
			 * the meta key value, and the object subtype respectively.
			 *
			 * @since 4.9.8
			 *
			 * @param mixed  $meta_value     Metadata value to sanitize.
			 * @param string $meta_key       Metadata key.
			 * @param string $object_type    Type of object metadata is for. Accepts 'blog', 'post', 'comment', 'term',
			 *                               'user', or any other object type with an associated meta table.
			 * @param string $object_subtype Object subtype.
			 */
			return apply_filters( "sanitize_{$object_type}_meta_{$meta_key}_for_{$object_subtype}", $meta_value, $meta_key, $object_type, $object_subtype );
		}

		/**
		 * Filters the sanitization of a specific meta key of a specific meta type.
		 *
		 * The dynamic portions of the hook name, `$meta_type`, and `$meta_key`,
		 * refer to the metadata object type (blog, comment, post, term, or user) and the meta
		 * key value, respectively.
		 *
		 * @since 3.3.0
		 *
		 * @param mixed  $meta_value  Metadata value to sanitize.
		 * @param string $meta_key    Metadata key.
		 * @param string $object_type Type of object metadata is for. Accepts 'blog', 'post', 'comment', 'term',
		 *                            'user', or any other object type with an associated meta table.
		 */
		return apply_filters( "sanitize_{$object_type}_meta_{$meta_key}", $meta_value, $meta_key, $object_type );
	}

	/** @see filter_default_metadata() */
	public static function filter_default_metadata( $value, $object_id, $meta_key, $single, $meta_type ) {
		global $wp_meta_keys;

		if ( WP_Load_Functions::wp_installing() ) {
			return $value;
		}

		if ( ! is_array( $wp_meta_keys ) || ! isset( $wp_meta_keys[ $meta_type ] ) ) {
			return $value;
		}

		$defaults = array();
		foreach ( $wp_meta_keys[ $meta_type ] as $sub_type => $meta_data ) {
			foreach ( $meta_data as $_meta_key => $args ) {
				if ( $_meta_key === $meta_key && array_key_exists( 'default', $args ) ) {
					$defaults[ $sub_type ] = $args;
				}
			}
		}

		if ( ! $defaults ) {
			return $value;
		}

		// If this meta type does not have subtypes, then the default is keyed as an empty string.
		if ( isset( $defaults[''] ) ) {
			$metadata = $defaults[''];
		} else {
			$sub_type = WP_Meta_Functions::get_object_subtype( $meta_type, $object_id );
			if ( ! isset( $defaults[ $sub_type ] ) ) {
				return $value;
			}
			$metadata = $defaults[ $sub_type ];
		}

		if ( $single ) {
			$value = $metadata['default'];
		} else {
			$value = array( $metadata['default'] );
		}

		return $value;
	}

	/** @see registered_meta_key_exists() */
	public static function registered_meta_key_exists( $object_type, $meta_key, $object_subtype = '' ) {
		$meta_keys = WP_Meta_Functions::get_registered_meta_keys( $object_type, $object_subtype );

		return isset( $meta_keys[ $meta_key ] );
	}

	/** @see unregister_meta_key() */
	public static function unregister_meta_key( $object_type, $meta_key, $object_subtype = '' ) {
		global $wp_meta_keys;

		if ( ! WP_Meta_Functions::registered_meta_key_exists( $object_type, $meta_key, $object_subtype ) ) {
			return false;
		}

		$args = $wp_meta_keys[ $object_type ][ $object_subtype ][ $meta_key ];

		if ( isset( $args['sanitize_callback'] ) && is_callable( $args['sanitize_callback'] ) ) {
			if ( ! empty( $object_subtype ) ) {
				WP_Plugin_Functions::remove_filter( "sanitize_{$object_type}_meta_{$meta_key}_for_{$object_subtype}", $args['sanitize_callback'] );
			} else {
				WP_Plugin_Functions::remove_filter( "sanitize_{$object_type}_meta_{$meta_key}", $args['sanitize_callback'] );
			}
		}

		if ( isset( $args['auth_callback'] ) && is_callable( $args['auth_callback'] ) ) {
			if ( ! empty( $object_subtype ) ) {
				WP_Plugin_Functions::remove_filter( "auth_{$object_type}_meta_{$meta_key}_for_{$object_subtype}", $args['auth_callback'] );
			} else {
				WP_Plugin_Functions::remove_filter( "auth_{$object_type}_meta_{$meta_key}", $args['auth_callback'] );
			}
		}

		unset( $wp_meta_keys[ $object_type ][ $object_subtype ][ $meta_key ] );

		// Do some clean up.
		if ( empty( $wp_meta_keys[ $object_type ][ $object_subtype ] ) ) {
			unset( $wp_meta_keys[ $object_type ][ $object_subtype ] );
		}
		if ( empty( $wp_meta_keys[ $object_type ] ) ) {
			unset( $wp_meta_keys[ $object_type ] );
		}

		return true;
	}

	/** @see get_registered_meta_keys() */
	public static function get_registered_meta_keys( $object_type, $object_subtype = '' ) {
		global $wp_meta_keys;

		if ( ! is_array( $wp_meta_keys ) || ! isset( $wp_meta_keys[ $object_type ] ) || ! isset( $wp_meta_keys[ $object_type ][ $object_subtype ] ) ) {
			return array();
		}

		return $wp_meta_keys[ $object_type ][ $object_subtype ];
	}

	/** @see get_registered_metadata() */
	public static function get_registered_metadata( $object_type, $object_id, $meta_key = '' ) {
		$object_subtype = WP_Meta_Functions::get_object_subtype( $object_type, $object_id );

		if ( ! empty( $meta_key ) ) {
			if ( ! empty( $object_subtype ) && ! WP_Meta_Functions::registered_meta_key_exists( $object_type, $meta_key, $object_subtype ) ) {
				$object_subtype = '';
			}

			if ( ! WP_Meta_Functions::registered_meta_key_exists( $object_type, $meta_key, $object_subtype ) ) {
				return false;
			}

			$meta_keys     = WP_Meta_Functions::get_registered_meta_keys( $object_type, $object_subtype );
			$meta_key_data = $meta_keys[ $meta_key ];

			$data = WP_Meta_Functions::get_metadata( $object_type, $object_id, $meta_key, $meta_key_data['single'] );

			return $data;
		}

		$data = WP_Meta_Functions::get_metadata( $object_type, $object_id );
		if ( ! $data ) {
			return array();
		}

		$meta_keys = WP_Meta_Functions::get_registered_meta_keys( $object_type );
		if ( ! empty( $object_subtype ) ) {
			$meta_keys = array_merge( $meta_keys, WP_Meta_Functions::get_registered_meta_keys( $object_type, $object_subtype ) );
		}

		return array_intersect_key( $data, $meta_keys );
	}

	/** @see _wp_register_meta_args_allowed_list() */
	public static function _wp_register_meta_args_allowed_list( $args, $default_args ) {
		return array_intersect_key( $args, $default_args );
	}

	/** @see get_object_subtype() */
	public static function get_object_subtype( $object_type, $object_id ) {
		$object_id      = (int) $object_id;
		$object_subtype = '';

		switch ( $object_type ) {
			case 'post':
				$post_type = WP_Post_Functions::get_post_type( $object_id );

				if ( ! empty( $post_type ) ) {
					$object_subtype = $post_type;
				}
				break;

			case 'term':
				$term = WP_Taxonomy_Functions::get_term( $object_id );
				if ( ! $term instanceof WP_Term ) {
					break;
				}

				$object_subtype = $term->taxonomy;
				break;

			case 'comment':
				$comment = WP_Comment_Functions::get_comment( $object_id );
				if ( ! $comment ) {
					break;
				}

				$object_subtype = 'comment';
				break;

			case 'user':
				$user = get_user_by( 'id', $object_id );
				if ( ! $user ) {
					break;
				}

				$object_subtype = 'user';
				break;

			case 'blog':
				if ( ! WP_Load_Functions::is_multisite() || $object_id <= 0 ) {
					break;
				}

				$site = WP_MS_Site_Functions::get_site( $object_id );
				if ( ! $site ) {
					break;
				}

				$object_subtype = 'blog';
				break;
		}

		/**
		 * Filters the object subtype identifier.
		 *
		 * The dynamic portion of the hook name, `$object_type`, refers to the meta object type
		 * (blog, post, comment, term, user, or any other type with an associated meta table).
		 *
		 * Possible hook names include:
		 *
		 *  - `get_object_subtype_blog`
		 *  - `get_object_subtype_post`
		 *  - `get_object_subtype_comment`
		 *  - `get_object_subtype_term`
		 *  - `get_object_subtype_user`
		 *
		 * @since 4.9.8
		 *
		 * @param string $object_subtype Object subtype or empty string to override.
		 * @param int    $object_id      ID of the object to get the subtype for.
		 */
		return apply_filters( "get_object_subtype_{$object_type}", $object_subtype, $object_id );
	}

	/** @see register_meta() */
	public static function register_meta( $object_type, $meta_key, $args, $deprecated = null ) {
		global $wp_meta_keys;

		if ( ! is_array( $wp_meta_keys ) ) {
			$wp_meta_keys = array();
		}

		$defaults = array(
			'object_subtype'    => '',
			'type'              => 'string',
			'label'             => '',
			'description'       => '',
			'default'           => '',
			'single'            => false,
			'sanitize_callback' => null,
			'auth_callback'     => null,
			'show_in_rest'      => false,
			'revisions_enabled' => false,
		);

		// There used to be individual args for sanitize and auth callbacks.
		$has_old_sanitize_cb = false;
		$has_old_auth_cb     = false;

		if ( is_callable( $args ) ) {
			$args = array(
				'sanitize_callback' => $args,
			);

			$has_old_sanitize_cb = true;
		} else {
			$args = (array) $args;
		}

		if ( is_callable( $deprecated ) ) {
			$args['auth_callback'] = $deprecated;
			$has_old_auth_cb       = true;
		}

		/**
		 * Filters the registration arguments when registering meta.
		 *
		 * @since 4.6.0
		 *
		 * @param array  $args        Array of meta registration arguments.
		 * @param array  $defaults    Array of default arguments.
		 * @param string $object_type Type of object metadata is for. Accepts 'blog', 'post', 'comment', 'term',
		 *                            'user', or any other object type with an associated meta table.
		 * @param string $meta_key    Meta key.
		 */
		$args = apply_filters( 'register_meta_args', $args, $defaults, $object_type, $meta_key );
		unset( $defaults['default'] );
		$args = WP_Functions_Functions::wp_parse_args( $args, $defaults );

		// Require an item schema when registering array meta.
		if ( false !== $args['show_in_rest'] && 'array' === $args['type'] ) {
			if ( ! is_array( $args['show_in_rest'] ) || ! isset( $args['show_in_rest']['schema']['items'] ) ) {
				WP_Functions_Functions::_doing_it_wrong( 'register_meta', __( 'When registering an "array" meta type to show in the REST API, you must specify the schema for each array item in "show_in_rest.schema.items".' ), '5.3.0' );

				return false;
			}
		}

		$object_subtype = ! empty( $args['object_subtype'] ) ? $args['object_subtype'] : '';
		if ( $args['revisions_enabled'] ) {
			if ( 'post' !== $object_type ) {
				WP_Functions_Functions::_doing_it_wrong( 'register_meta', __( 'Meta keys cannot enable revisions support unless the object type supports revisions.' ), '6.4.0' );

				return false;
			} elseif ( ! empty( $object_subtype ) && ! WP_Post_Functions::post_type_supports( $object_subtype, 'revisions' ) ) {
				WP_Functions_Functions::_doing_it_wrong( 'register_meta', __( 'Meta keys cannot enable revisions support unless the object subtype supports revisions.' ), '6.4.0' );

				return false;
			}
		}

		// If `auth_callback` is not provided, fall back to `is_protected_meta()`.
		if ( empty( $args['auth_callback'] ) ) {
			if ( WP_Meta_Functions::is_protected_meta( $meta_key, $object_type ) ) {
				$args['auth_callback'] = '__return_false';
			} else {
				$args['auth_callback'] = '__return_true';
			}
		}

		// Back-compat: old sanitize and auth callbacks are applied to all of an object type.
		if ( is_callable( $args['sanitize_callback'] ) ) {
			if ( ! empty( $object_subtype ) ) {
				WP_Plugin_Functions::add_filter( "sanitize_{$object_type}_meta_{$meta_key}_for_{$object_subtype}", $args['sanitize_callback'], 10, 4 );
			} else {
				WP_Plugin_Functions::add_filter( "sanitize_{$object_type}_meta_{$meta_key}", $args['sanitize_callback'], 10, 3 );
			}
		}

		if ( is_callable( $args['auth_callback'] ) ) {
			if ( ! empty( $object_subtype ) ) {
				WP_Plugin_Functions::add_filter( "auth_{$object_type}_meta_{$meta_key}_for_{$object_subtype}", $args['auth_callback'], 10, 6 );
			} else {
				WP_Plugin_Functions::add_filter( "auth_{$object_type}_meta_{$meta_key}", $args['auth_callback'], 10, 6 );
			}
		}

		if ( array_key_exists( 'default', $args ) ) {
			$schema = $args;
			if ( is_array( $args['show_in_rest'] ) && isset( $args['show_in_rest']['schema'] ) ) {
				$schema = array_merge( $schema, $args['show_in_rest']['schema'] );
			}

			$check = WP_REST_Api_Functions::rest_validate_value_from_schema( $args['default'], $schema );
			if ( WP_Load_Functions::is_wp_error( $check ) ) {
				WP_Functions_Functions::_doing_it_wrong( 'register_meta', __( 'When registering a default meta value the data must match the type provided.' ), '5.5.0' );

				return false;
			}

			if ( ! WP_Plugin_Functions::has_filter( "default_{$object_type}_metadata", 'filter_default_metadata' ) ) {
				WP_Plugin_Functions::add_filter( "default_{$object_type}_metadata", 'filter_default_metadata', 10, 5 );
			}
		}

		// Global registry only contains meta keys registered with the array of arguments added in 4.6.0.
		if ( ! $has_old_auth_cb && ! $has_old_sanitize_cb ) {
			unset( $args['object_subtype'] );

			$wp_meta_keys[ $object_type ][ $object_subtype ][ $meta_key ] = $args;

			return true;
		}

		return false;
	}
}
