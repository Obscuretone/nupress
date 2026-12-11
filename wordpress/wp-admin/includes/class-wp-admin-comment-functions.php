<?php
/**
 * Implements functions declared in comment.php.
 *
 * @package WordPress
 */

class WP_Admin_Comment_Functions {
	/** @see comment_exists() */
	public static function comment_exists( $comment_author, $comment_date, $timezone = 'blog' ) {
		global $wpdb;

		$date_field = 'comment_date';
		if ( 'gmt' === $timezone ) {
			$date_field = 'comment_date_gmt';
		}

		return $wpdb->get_var(
			$wpdb->prepare(
				"SELECT comment_post_ID FROM $wpdb->comments
			WHERE comment_author = %s AND $date_field = %s",
				stripslashes( $comment_author ),
				stripslashes( $comment_date )
			)
		);
	}

	/** @see edit_comment() */
	public static function edit_comment() {
		if ( ! current_user_can( 'edit_comment', (int) $_POST['comment_ID'] ) ) {
			wp_die( __( 'Sorry, you are not allowed to edit comments on this post.' ) );
		}

		if ( isset( $_POST['newcomment_author'] ) ) {
			$_POST['comment_author'] = $_POST['newcomment_author'];
		}
		if ( isset( $_POST['newcomment_author_email'] ) ) {
			$_POST['comment_author_email'] = $_POST['newcomment_author_email'];
		}
		if ( isset( $_POST['newcomment_author_url'] ) ) {
			$_POST['comment_author_url'] = $_POST['newcomment_author_url'];
		}
		if ( isset( $_POST['comment_status'] ) ) {
			$_POST['comment_approved'] = $_POST['comment_status'];
		}
		if ( isset( $_POST['content'] ) ) {
			$_POST['comment_content'] = $_POST['content'];
		}
		if ( isset( $_POST['comment_ID'] ) ) {
			$_POST['comment_ID'] = (int) $_POST['comment_ID'];
		}

		$comment_id = (int) $_POST['comment_ID'];
		$comment    = get_comment( $comment_id );

		// Reactions are only validated on creation. Removing one is a delete.
		if ( $comment && 'reaction' === $comment->comment_type ) {
			wp_die( __( 'Reactions cannot be edited. Remove the reaction and add a new one instead.' ), 403 );
		}

		/*
		 * The comment type is not editable from the Edit Comment screen. Changing it
		 * would turn a private note into a public comment or vice versa, and would
		 * break the rule that replies share their parent's type.
		 */
		if ( $comment && isset( $_POST['comment_type'] ) && $_POST['comment_type'] !== $comment->comment_type ) {
			return new WP_Error( 'comment_type_invalid', __( 'The comment type cannot be changed.' ) );
		}

		/*
		 * The capability check above only establishes that the comment may be edited
		 * where it currently sits, because 'edit_comment' maps to 'edit_post' on the
		 * comment's current post. Moving the comment to another post has to be
		 * authorized separately, otherwise a user who can edit a comment on their own
		 * post could attach it to any post, including posts they can neither read nor
		 * edit.
		 */

		$comment_post_id = $comment ? (int) $comment->comment_post_ID : 0;

		if ( $comment && isset( $_POST['comment_post_ID'] ) ) {
			$target_post_id = (int) $_POST['comment_post_ID'];

			$_POST['comment_post_ID'] = $target_post_id;

			if ( $target_post_id !== $comment_post_id ) {
				$target_post_check = _wp_check_comment_target_post( $comment, $target_post_id );

				if ( is_wp_error( $target_post_check ) ) {
					return $target_post_check;
				}

				$comment_post_id = $target_post_id;
			}
		}

		if ( isset( $_POST['comment_parent'] ) ) {
			$comment_parent = (int) $_POST['comment_parent'];

			$_POST['comment_parent'] = $comment_parent;

			if ( $comment && $comment_parent && $comment_parent !== (int) $comment->comment_parent ) {
				if ( ! get_option( 'thread_comments' ) ) {
					return new WP_Error( 'comment_parent_invalid', __( 'The comment parent cannot be changed because threaded comments are disabled.' ) );
				}

				if ( $comment_parent === $comment_id ) {
					return new WP_Error( 'comment_parent_invalid', __( 'A comment cannot be a reply to itself.' ) );
				}

				$parent              = get_comment( $comment_parent );
				$parent_status       = $parent ? wp_get_comment_status( $parent ) : false;
				$comment_status      = $_POST['comment_approved'] ?? $comment->comment_approved;
				$comment_is_approved = in_array( $comment_status, array( 1, '1', 'approve' ), true );

				// The parent must be a comment of the same type, on the post the comment will be on, and publicly visible if the comment is approved.
				if (
					! $parent
					|| (int) $parent->comment_post_ID !== $comment_post_id
					|| $parent->comment_type !== $comment->comment_type
					|| in_array( $parent_status, array( 'spam', 'trash' ), true )
					|| ( $comment_is_approved && 'approved' !== $parent_status )
				) {
					return new WP_Error( 'comment_parent_invalid', __( 'Invalid parent comment.' ) );
				}

				// Walk up the new parent's ancestors to prevent creating a threading loop.
				$ancestors    = array();
				$ancestor     = $parent;
				$parent_depth = 1;

				while ( $ancestor && $ancestor->comment_parent && ! isset( $ancestors[ $ancestor->comment_ID ] ) ) {
					if ( (int) $ancestor->comment_parent === $comment_id ) {
						return new WP_Error( 'comment_parent_invalid', __( 'A comment cannot be a reply to one of its own replies.' ) );
					}

					$ancestors[ $ancestor->comment_ID ] = true;
					++$parent_depth;

					$ancestor = get_comment( $ancestor->comment_parent );
				}

				$max_thread_depth = (int) get_option( 'thread_comments_depth' );

				if ( $max_thread_depth ) {
					/*
					 * The comment's replies move with it, so the whole subtree must stay within
					 * the maximum depth. Measure its height one level of replies at a time,
					 * stopping as soon as the subtree cannot fit, which also bounds the loop
					 * should the stored comment hierarchy contain a cycle.
					 */
					$subtree_height = 1;
					$level_ids      = array( $comment_id );

					while ( $level_ids && $parent_depth + $subtree_height <= $max_thread_depth ) {
						$level_ids = get_comments(
							array(
								'parent__in' => $level_ids,
								'fields'     => 'ids',
								'status'     => 'any',
								'orderby'    => 'none',
							)
						);

						if ( $level_ids ) {
							++$subtree_height;
						}
					}

					if ( $parent_depth + $subtree_height > $max_thread_depth ) {
						return new WP_Error( 'comment_parent_invalid', __( 'The comment cannot be moved there because it or its replies would exceed the maximum threading depth.' ) );
					}
				}
			}
		}

		// The checks above only run when the parent changes. A kept parent must be on the destination post too.
		if ( $comment && $comment_post_id !== (int) $comment->comment_post_ID ) {
			$kept_parent = (int) ( isset( $_POST['comment_parent'] ) && is_numeric( $_POST['comment_parent'] ) ? $_POST['comment_parent'] : $comment->comment_parent );

			if ( $kept_parent ) {
				$parent = get_comment( $kept_parent );

				if ( ! $parent || (int) $parent->comment_post_ID !== $comment_post_id ) {
					return new WP_Error( 'comment_parent_invalid', __( 'Invalid parent comment.' ) );
				}
			}
		}

		foreach ( array( 'aa', 'mm', 'jj', 'hh', 'mn' ) as $timeunit ) {
			if ( ! empty( $_POST[ 'hidden_' . $timeunit ] ) && $_POST[ 'hidden_' . $timeunit ] !== $_POST[ $timeunit ] ) {
				$_POST['edit_date'] = '1';
				break;
			}
		}

		if ( ! empty( $_POST['edit_date'] ) ) {
			$aa = $_POST['aa'];
			$mm = $_POST['mm'];
			$jj = $_POST['jj'];
			$hh = $_POST['hh'];
			$mn = $_POST['mn'];
			$ss = $_POST['ss'];
			$jj = ( $jj > 31 ) ? 31 : $jj;
			$hh = ( $hh > 23 ) ? $hh - 24 : $hh;
			$mn = ( $mn > 59 ) ? $mn - 60 : $mn;
			$ss = ( $ss > 59 ) ? $ss - 60 : $ss;

			$_POST['comment_date'] = "$aa-$mm-$jj $hh:$mn:$ss";
		}

		return wp_update_comment( $_POST, true );
	}

	/** @see get_comment_to_edit() */
	public static function get_comment_to_edit( $id ) {
		$comment = get_comment( $id );
		if ( ! $comment ) {
			return false;
		}

		$comment->comment_ID      = (int) $comment->comment_ID;
		$comment->comment_post_ID = (int) $comment->comment_post_ID;

		$comment->comment_content = format_to_edit( $comment->comment_content );
		/**
		 * Filters the comment content before editing.
		 *
		 * @since 2.0.0
		 *
		 * @param string $comment_content Comment content.
		 */
		$comment->comment_content = apply_filters( 'comment_edit_pre', $comment->comment_content );

		$comment->comment_author       = format_to_edit( $comment->comment_author );
		$comment->comment_author_email = format_to_edit( $comment->comment_author_email );
		$comment->comment_author_url   = format_to_edit( $comment->comment_author_url );
		$comment->comment_author_url   = esc_url( $comment->comment_author_url );

		return $comment;
	}

	/** @see get_pending_comments_num() */
	public static function get_pending_comments_num( $post_id ) {
		global $wpdb;

		$single = false;
		if ( ! is_array( $post_id ) ) {
			$post_id_array = (array) $post_id;
			$single        = true;
		} else {
			$post_id_array = $post_id;
		}
		$post_id_array = array_map( 'intval', $post_id_array );
		$post_id_in    = "'" . implode( "', '", $post_id_array ) . "'";

		$pending = $wpdb->get_results( "SELECT comment_post_ID, COUNT(comment_ID) as num_comments FROM $wpdb->comments WHERE comment_post_ID IN ( $post_id_in ) AND comment_approved = '0' AND comment_type NOT IN ( 'note', 'reaction' ) GROUP BY comment_post_ID", ARRAY_A );

		if ( $single ) {
			if ( empty( $pending ) ) {
				return 0;
			} else {
				return absint( $pending[0]['num_comments'] );
			}
		}

		$pending_keyed = array();

		// Default to zero pending for all posts in request.
		foreach ( $post_id_array as $id ) {
			$pending_keyed[ $id ] = 0;
		}

		if ( ! empty( $pending ) ) {
			foreach ( $pending as $pend ) {
				$pending_keyed[ $pend['comment_post_ID'] ] = absint( $pend['num_comments'] );
			}
		}

		return $pending_keyed;
	}

	/** @see floated_admin_avatar() */
	public static function floated_admin_avatar( $name ) {
		$avatar = get_avatar( get_comment(), 32, 'mystery' );
		return "$avatar $name";
	}

	/** @see enqueue_comment_hotkeys_js() */
	public static function enqueue_comment_hotkeys_js() {
		if ( 'true' === get_user_option( 'comment_shortcuts' ) ) {
			wp_enqueue_script( 'jquery-table-hotkeys' );
		}
	}

	/** @see _wp_check_comment_target_post() */
	public static function _wp_check_comment_target_post( WP_Comment $comment, int $post_id ) {
		$post = $post_id ? get_post( $post_id ) : null;

		if ( ! $post ) {
			return new WP_Error( 'comment_post_invalid', __( 'Invalid post ID.' ) );
		}

		/*
		 * Notes are editorial content, so they may only be attached to a post the
		 * user can edit. Any other comment needs either comment moderation rights
		 * or edit access to the post, matching what 'edit_comment' requires on the
		 * post the comment is moving away from.
		 */
		$is_note = 'note' === strtolower( $comment->comment_type );

		if ( $is_note ) {
			$can_target_post = current_user_can( 'edit_post', $post->ID );
		} else {
			$can_target_post = current_user_can( 'moderate_comments' ) || current_user_can( 'edit_post', $post->ID );
		}

		if ( ! $can_target_post ) {
			return new WP_Error( 'comment_post_invalid', __( 'Sorry, you are not allowed to move this comment to that post.' ) );
		}

		if ( ! $is_note ) {
			return true;
		}

		$supports_notes = false;
		$supports       = get_all_post_type_supports( $post->post_type );

		if ( isset( $supports['editor'] ) && is_array( $supports['editor'] ) ) {
			$supports_notes = array_any(
				$supports['editor'],
				static function ( $item ) {
					return is_array( $item ) && ! empty( $item['notes'] );
				}
			);
		}

		if ( ! $supports_notes ) {
			return new WP_Error( 'comment_post_invalid', __( 'Sorry, this post type does not support notes.' ) );
		}

		if ( 'trash' === $post->post_status || ! current_user_can( 'read_post', $post->ID ) ) {
			return new WP_Error( 'comment_post_invalid', __( 'Sorry, you are not allowed to move this comment to that post.' ) );
		}

		// Replies and reactions stay on the note's post, so a move would separate them.
		$children = get_comments(
			array(
				'parent' => $comment->comment_ID,
				'type'   => array( 'note', 'reaction' ),
				'status' => 'any',
				'count'  => true,
			)
		);

		if ( $children ) {
			return new WP_Error( 'comment_post_invalid', __( 'A note with replies or reactions cannot be moved to another post.' ) );
		}

		return true;
	}

	/** @see comment_footer_die() */
	public static function comment_footer_die( $msg ) {
		echo "<div class='wrap'><p>$msg</p></div>";
		require_once ABSPATH . 'wp-admin/admin-footer.php';
		die;
	}
}
