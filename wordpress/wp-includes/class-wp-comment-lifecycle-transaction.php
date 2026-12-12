<?php
/**
 * Comment creation, editing, moderation status, and deletion workflows.
 *
 * @package WordPress
 */

class WP_Comment_Lifecycle_Transaction {
	public static function delete( &$wpdb, &$wp_dependency_comment, $comment_id, $force_delete = false ) {
		$comment = WP_Comment_Functions::get_comment( $wp_dependency_comment, $comment_id );
		if ( ! $comment ) {
			return false;
		}

		if ( ! $force_delete && EMPTY_TRASH_DAYS && ! in_array( WP_Comment_Functions::wp_get_comment_status( $comment ), array( 'trash', 'spam' ), true ) ) {
			return WP_Comment_Functions::wp_trash_comment( $comment_id );
		}

		/**
		 * Fires immediately before a comment is deleted from the database.
		 *
		 * @since 1.2.0
		 * @since 4.9.0 Added the `$comment` parameter.
		 *
		 * @param string     $comment_id The comment ID as a numeric string.
		 * @param WP_Comment $comment    The comment to be deleted.
		 */
		do_action( 'delete_comment', $comment->comment_ID, $comment );

		/*
		 * Delete a note's reactions rather than letting them be reparented below.
		 * A reaction only means anything attached to its note, and an orphaned one
		 * would keep the reactor's identity on a note that no longer exists. This
		 * covers every status: a reaction the user removed is trashed, not deleted.
		 */
		if ( 'note' === $comment->comment_type ) {
			$reaction_ids = WP_Comment_Functions::get_comments(
				array(
					'parent' => $comment->comment_ID,
					'type'   => 'reaction',
					'status' => 'any',
					'fields' => 'ids',
				)
			);

			foreach ( $reaction_ids as $reaction_id ) {
				WP_Comment_Functions::wp_delete_comment( $wpdb, $wp_dependency_comment, $reaction_id, true );
			}
		}

		// Move children up a level.
		$children = WP_Comment_Gateway::find_child_ids( $wpdb, $comment->comment_ID );
		if ( ! empty( $children ) ) {
			WP_Comment_Gateway::reparent_children( $wpdb, $comment->comment_ID, $comment->comment_parent );
			WP_Comment_Functions::clean_comment_cache( $children );
		}

		// Delete metadata.
		$meta_ids = WP_Comment_Gateway::find_meta_ids( $wpdb, $comment->comment_ID );
		foreach ( $meta_ids as $mid ) {
			\delete_metadata_by_mid( 'comment', $mid );
		}

		if ( ! WP_Comment_Gateway::delete( $wpdb, $comment->comment_ID ) ) {
			return false;
		}

		/**
		 * Fires immediately after a comment is deleted from the database.
		 *
		 * @since 2.9.0
		 * @since 4.9.0 Added the `$comment` parameter.
		 *
		 * @param string     $comment_id The comment ID as a numeric string.
		 * @param WP_Comment $comment    The deleted comment.
		 */
		do_action( 'deleted_comment', $comment->comment_ID, $comment );

		$post_id = $comment->comment_post_ID;
		if ( $post_id && '1' === $comment->comment_approved ) {
			WP_Comment_Functions::wp_update_comment_count( $post_id );
		}

		WP_Comment_Functions::clean_comment_cache( $comment->comment_ID );

		/** This action is documented in wp-includes/comment.php */
		do_action( 'wp_set_comment_status', $comment->comment_ID, 'delete' );

		WP_Comment_Functions::wp_transition_comment_status( 'delete', $comment->comment_approved, $comment );

		return true;
	}

	public static function insert( &$wpdb, &$wp_dependency_comment, $commentdata ) {
		$data = WP_Formatting_Functions::wp_unslash( $commentdata );

		$comment_author       = ! isset( $data['comment_author'] ) ? '' : $data['comment_author'];
		$comment_author_email = ! isset( $data['comment_author_email'] ) ? '' : $data['comment_author_email'];
		$comment_author_url   = ! isset( $data['comment_author_url'] ) ? '' : $data['comment_author_url'];
		$comment_author_ip    = ! isset( $data['comment_author_IP'] ) ? '' : $data['comment_author_IP'];

		$comment_date     = ! isset( $data['comment_date'] ) ? WP_Functions_Functions::current_time( 'mysql' ) : $data['comment_date'];
		$comment_date_gmt = ! isset( $data['comment_date_gmt'] ) ? WP_Formatting_Functions::get_gmt_from_date( $comment_date ) : $data['comment_date_gmt'];

		$comment_post_id  = ! isset( $data['comment_post_ID'] ) ? 0 : $data['comment_post_ID'];
		$comment_content  = ! isset( $data['comment_content'] ) ? '' : $data['comment_content'];
		$comment_karma    = ! isset( $data['comment_karma'] ) ? 0 : $data['comment_karma'];
		$comment_approved = ! isset( $data['comment_approved'] ) ? 1 : $data['comment_approved'];
		$comment_agent    = ! isset( $data['comment_agent'] ) ? '' : $data['comment_agent'];
		$comment_type     = empty( $data['comment_type'] ) ? 'comment' : $data['comment_type'];
		$comment_parent   = ! isset( $data['comment_parent'] ) ? 0 : $data['comment_parent'];

		$user_id = ! isset( $data['user_id'] ) ? 0 : $data['user_id'];

		$compacted = array(
			'comment_post_ID'   => $comment_post_id,
			'comment_author_IP' => $comment_author_ip,
		);

		$compacted += compact(
			'comment_author',
			'comment_author_email',
			'comment_author_url',
			'comment_date',
			'comment_date_gmt',
			'comment_content',
			'comment_karma',
			'comment_approved',
			'comment_agent',
			'comment_type',
			'comment_parent',
			'user_id'
		);

		if ( ! WP_Comment_Gateway::insert( $wpdb, $compacted ) ) {
			return false;
		}

		$id = (int) $wpdb->insert_id;

		if ( 1 === (int) $comment_approved ) {
			WP_Comment_Functions::wp_update_comment_count( $comment_post_id );

			$data = array();
			foreach ( array( 'server', 'gmt', 'blog' ) as $timezone ) {
				$data[] = "lastcommentmodified:$timezone";
			}
			wp_cache_delete_multiple( $data, 'timeinfo' );
		}

		WP_Comment_Functions::clean_comment_cache( $id );

		$comment = WP_Comment_Functions::get_comment( $wp_dependency_comment, $id );

		// If metadata is provided, store it.
		if ( isset( $commentdata['comment_meta'] ) && is_array( $commentdata['comment_meta'] ) ) {
			foreach ( $commentdata['comment_meta'] as $meta_key => $meta_value ) {
				WP_Comment_Functions::add_comment_meta( $comment->comment_ID, $meta_key, $meta_value, true );
			}
		}

		/**
		 * Fires immediately after a comment is inserted into the database.
		 *
		 * @since 2.8.0
		 *
		 * @param int        $id      The comment ID.
		 * @param WP_Comment $comment Comment object.
		 */
		do_action( 'wp_insert_comment', $id, $comment );

		return $id;
	}

	public static function create( &$wpdb, &$request_server, &$wp_dependency_comment, $commentdata, $wp_error = false ) {
		/*
		 * Normalize `user_ID` to `user_id`, but pass the old key
		 * to the `preprocess_comment` filter for backward compatibility.
		 */
		if ( isset( $commentdata['user_ID'] ) ) {
			$commentdata['user_ID'] = (int) $commentdata['user_ID'];
			$commentdata['user_id'] = $commentdata['user_ID'];
		} elseif ( isset( $commentdata['user_id'] ) ) {
			$commentdata['user_id'] = (int) $commentdata['user_id'];
			$commentdata['user_ID'] = $commentdata['user_id'];
		}

		$prefiltered_user_id = ( isset( $commentdata['user_id'] ) ) ? (int) $commentdata['user_id'] : 0;

		$commentdata['comment_author_IP'] ??= $request_server['REMOTE_ADDR'];
		$commentdata['comment_agent']     ??= $request_server['HTTP_USER_AGENT'] ?? '';

		/**
		 * Filters a comment's data before it is sanitized and inserted into the database.
		 *
		 * @since 1.5.0
		 * @since 5.6.0 Comment data includes the `comment_agent` and `comment_author_IP` values.
		 *
		 * @param array $commentdata Comment data.
		 */
		$commentdata = apply_filters( 'preprocess_comment', $commentdata );

		$commentdata['comment_post_ID'] = (int) $commentdata['comment_post_ID'];

		// Normalize `user_ID` to `user_id` again, after the filter.
		if ( isset( $commentdata['user_ID'] ) && $prefiltered_user_id !== (int) $commentdata['user_ID'] ) {
			$commentdata['user_ID'] = (int) $commentdata['user_ID'];
			$commentdata['user_id'] = $commentdata['user_ID'];
		} elseif ( isset( $commentdata['user_id'] ) ) {
			$commentdata['user_id'] = (int) $commentdata['user_id'];
			$commentdata['user_ID'] = $commentdata['user_id'];
		}

		$commentdata['comment_parent'] = isset( $commentdata['comment_parent'] ) ? WP_Load_Functions::absint( $commentdata['comment_parent'] ) : 0;

		$parent_status = ( $commentdata['comment_parent'] > 0 ) ? WP_Comment_Functions::wp_get_comment_status( $commentdata['comment_parent'] ) : '';

		$commentdata['comment_parent'] = ( 'approved' === $parent_status || 'unapproved' === $parent_status ) ? $commentdata['comment_parent'] : 0;

		$commentdata['comment_author_IP'] = preg_replace( '/[^0-9a-fA-F:., ]/', '', $commentdata['comment_author_IP'] );

		$commentdata['comment_agent'] = substr( $commentdata['comment_agent'], 0, 254 );

		if ( empty( $commentdata['comment_date'] ) ) {
			$commentdata['comment_date'] = WP_Functions_Functions::current_time( 'mysql' );
		}

		if ( empty( $commentdata['comment_date_gmt'] ) ) {
			$commentdata['comment_date_gmt'] = WP_Functions_Functions::current_time( 'mysql', true );
		}

		if ( empty( $commentdata['comment_type'] ) ) {
			$commentdata['comment_type'] = 'comment';
		}

		$commentdata['comment_approved'] = WP_Comment_Functions::wp_allow_comment( $wpdb, $commentdata, $wp_error );

		if ( WP_Load_Functions::is_wp_error( $commentdata['comment_approved'] ) ) {
			return $commentdata['comment_approved'];
		}

		$commentdata = WP_Comment_Functions::wp_filter_comment( $commentdata );

		if ( ! in_array( $commentdata['comment_approved'], array( 'trash', 'spam' ), true ) ) {
			// Validate the comment again after filters are applied to comment data.
			$commentdata['comment_approved'] = WP_Comment_Functions::wp_check_comment_data( $wpdb, $commentdata );
		}

		if ( WP_Load_Functions::is_wp_error( $commentdata['comment_approved'] ) ) {
			return $commentdata['comment_approved'];
		}

		$comment_id = WP_Comment_Functions::wp_insert_comment( $wpdb, $wp_dependency_comment, $commentdata );

		if ( ! $comment_id ) {
			$fields = array( 'comment_author', 'comment_author_email', 'comment_author_url', 'comment_content' );

			foreach ( $fields as $field ) {
				if ( isset( $commentdata[ $field ] ) ) {
					$commentdata[ $field ] = $wpdb->strip_invalid_text_for_column( $wpdb->comments, $field, $commentdata[ $field ] );
				}
			}

			$commentdata = WP_Comment_Functions::wp_filter_comment( $commentdata );

			$commentdata['comment_approved'] = WP_Comment_Functions::wp_allow_comment( $wpdb, $commentdata, $wp_error );
			if ( WP_Load_Functions::is_wp_error( $commentdata['comment_approved'] ) ) {
				return $commentdata['comment_approved'];
			}

			$comment_id = WP_Comment_Functions::wp_insert_comment( $wpdb, $wp_dependency_comment, $commentdata );
			if ( ! $comment_id ) {
				return false;
			}
		}

		/**
		 * Fires immediately after a comment is inserted into the database.
		 *
		 * @since 1.2.0
		 * @since 4.5.0 The `$commentdata` parameter was added.
		 *
		 * @param int        $comment_id       The comment ID.
		 * @param int|string $comment_approved 1 if the comment is approved, 0 if not, 'spam' if spam.
		 * @param array      $commentdata      Comment data.
		 */
		do_action( 'comment_post', $comment_id, $commentdata['comment_approved'], $commentdata );

		return $comment_id;
	}

	public static function set_status( &$wpdb, &$wp_dependency_comment, $comment_id, $comment_status, $wp_error = false, ?callable $create_error = null ) {
		$create_error ??= array( WP_Error_Factory::class, 'create' );

		switch ( $comment_status ) {
			case 'hold':
			case '0':
				$status = '0';
				break;
			case 'approve':
			case '1':
				$status = '1';
				WP_Plugin_Functions::add_action( 'wp_set_comment_status', 'wp_new_comment_notify_postauthor' );
				break;
			case 'spam':
				$status = 'spam';
				break;
			case 'trash':
				$status = 'trash';
				break;
			default:
				return false;
		}

		$comment_old = clone WP_Comment_Functions::get_comment( $wp_dependency_comment, $comment_id );

		if ( ! WP_Comment_Gateway::update( $wpdb, $comment_old->comment_ID, array( 'comment_approved' => $status ) ) ) {
			if ( $wp_error ) {
				return $create_error( 'db_update_error', __( 'Could not update comment status.' ), $wpdb->last_error );
			} else {
				return false;
			}
		}

		WP_Comment_Functions::clean_comment_cache( $comment_old->comment_ID );

		$comment = WP_Comment_Functions::get_comment( $wp_dependency_comment, $comment_old->comment_ID );

		/**
		 * Fires immediately after transitioning a comment's status from one to another in the database
		 * and removing the comment from the object cache, but prior to all status transition hooks.
		 *
		 * @since 1.5.0
		 *
		 * @param string $comment_id     Comment ID as a numeric string.
		 * @param string $comment_status Current comment status. Possible values include
		 *                               'hold', '0', 'approve', '1', 'spam', and 'trash'.
		 */
		do_action( 'wp_set_comment_status', $comment->comment_ID, $comment_status );

		WP_Comment_Functions::wp_transition_comment_status( $comment_status, $comment_old->comment_approved, $comment );

		WP_Comment_Functions::wp_update_comment_count( $comment->comment_post_ID );

		return true;
	}

	public static function update( &$wpdb, &$wp_dependency_comment, $commentarr, $wp_error = false, ?callable $create_error = null ) {
		$create_error ??= array( WP_Error_Factory::class, 'create' );

		// First, get all of the original fields.
		$comment = WP_Comment_Functions::get_comment( $wp_dependency_comment, $commentarr['comment_ID'], ARRAY_A );

		if ( empty( $comment ) ) {
			if ( $wp_error ) {
				return $create_error( 'invalid_comment_id', __( 'Invalid comment ID.' ) );
			} else {
				return false;
			}
		}

		// Make sure that the comment post ID is valid (if specified).
		if ( ! empty( $commentarr['comment_post_ID'] ) && ! \get_post( $commentarr['comment_post_ID'] ) ) {
			if ( $wp_error ) {
				return $create_error( 'invalid_post_id', __( 'Invalid post ID.' ) );
			} else {
				return false;
			}
		}

		$filter_comment = false;
		if ( ! \has_filter( 'pre_comment_content', 'wp_filter_kses' ) ) {
			$filter_comment = ! WP_Capabilities_Functions::user_can( $comment['user_id'] ?? 0, 'unfiltered_html' );
		}

		if ( $filter_comment ) {
			\add_filter( 'pre_comment_content', 'wp_filter_kses' );
		}

		// Escape data pulled from DB.
		$comment = WP_Formatting_Functions::wp_slash( $comment );

		$old_status = $comment['comment_approved'];

		// Merge old and new fields with new fields overwriting old ones.
		$commentarr = array_merge( $comment, $commentarr );

		$commentarr = WP_Comment_Functions::wp_filter_comment( $commentarr );

		if ( $filter_comment ) {
			\remove_filter( 'pre_comment_content', 'wp_filter_kses' );
		}

		// Now extract the merged array.
		$data = WP_Formatting_Functions::wp_unslash( $commentarr );

		/**
		 * Filters the comment content before it is updated in the database.
		 *
		 * @since 1.5.0
		 *
		 * @param string $comment_content The comment data.
		 */
		$data['comment_content'] = apply_filters( 'comment_save_pre', $data['comment_content'] );

		$data['comment_date_gmt'] = WP_Formatting_Functions::get_gmt_from_date( $data['comment_date'] );

		if ( ! isset( $data['comment_approved'] ) ) {
			$data['comment_approved'] = 1;
		} elseif ( 'hold' === $data['comment_approved'] ) {
			$data['comment_approved'] = 0;
		} elseif ( 'approve' === $data['comment_approved'] ) {
			$data['comment_approved'] = 1;
		}

		$comment_id      = $data['comment_ID'];
		$comment_post_id = $data['comment_post_ID'];

		/**
		 * Filters the comment data immediately before it is updated in the database.
		 *
		 * Note: data being passed to the filter is already unslashed.
		 *
		 * @since 4.7.0
		 * @since 5.5.0 Returning a WP_Error value from the filter will short-circuit comment update
		 *              and allow skipping further processing.
		 *
		 * @param array|WP_Error $data       The new, processed comment data, or WP_Error.
		 * @param array          $comment    The old, unslashed comment data.
		 * @param array          $commentarr The new, raw comment data.
		 */
		$data = apply_filters( 'wp_update_comment_data', $data, $comment, $commentarr );

		// Do not continue on failure.
		if ( WP_Load_Functions::is_wp_error( $data ) ) {
			if ( $wp_error ) {
				return $data;
			} else {
				return false;
			}
		}

		$keys = array(
			'comment_post_ID',
			'comment_author',
			'comment_author_email',
			'comment_author_url',
			'comment_author_IP',
			'comment_date',
			'comment_date_gmt',
			'comment_content',
			'comment_karma',
			'comment_approved',
			'comment_agent',
			'comment_type',
			'comment_parent',
			'user_id',
		);

		$data = WP_Functions_Functions::wp_array_slice_assoc( $data, $keys );

		$result = WP_Comment_Gateway::update( $wpdb, $comment_id, $data );

		if ( false === $result ) {
			if ( $wp_error ) {
				return $create_error( 'db_update_error', __( 'Could not update comment in the database.' ), $wpdb->last_error );
			} else {
				return false;
			}
		}

		// If metadata is provided, store it.
		if ( isset( $commentarr['comment_meta'] ) && is_array( $commentarr['comment_meta'] ) ) {
			foreach ( $commentarr['comment_meta'] as $meta_key => $meta_value ) {
				WP_Comment_Functions::update_comment_meta( $comment_id, $meta_key, $meta_value );
			}
		}

		WP_Comment_Functions::clean_comment_cache( $comment_id );
		WP_Comment_Functions::wp_update_comment_count( $comment_post_id );

		/**
		 * Fires immediately after a comment is updated in the database.
		 *
		 * The hook also fires immediately before comment status transition hooks are fired.
		 *
		 * @since 1.2.0
		 * @since 4.6.0 Added the `$data` parameter.
		 *
		 * @param int   $comment_id The comment ID.
		 * @param array $data       Comment data.
		 */
		do_action( 'edit_comment', $comment_id, $data );

		$comment = WP_Comment_Functions::get_comment( $wp_dependency_comment, $comment_id );

		WP_Comment_Functions::wp_transition_comment_status( $comment->comment_approved, $old_status, $comment );

		return $result;
	}
}
