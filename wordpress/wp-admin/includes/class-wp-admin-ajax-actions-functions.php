<?php
/**
 * Implements functions declared in ajax-actions.php.
 *
 * @package WordPress
 */

class WP_Admin_Ajax_Actions_Functions {
	/** @see wp_ajax_nopriv_heartbeat() */
	public static function wp_ajax_nopriv_heartbeat( &$wp_request_post ) {
		$response = array();

		// 'screen_id' is the same as $current_screen->id and the JS global 'pagenow'.
		if ( ! empty( $wp_request_post['screen_id'] ) ) {
			$screen_id = WP_Formatting_Functions::sanitize_key( $wp_request_post['screen_id'] );
		} else {
			$screen_id = 'front';
		}

		if ( ! empty( $wp_request_post['data'] ) ) {
			$data = WP_Formatting_Functions::wp_unslash( (array) $wp_request_post['data'] );

			/**
			 * Filters Heartbeat Ajax response in no-privilege environments.
			 *
			 * @since 3.6.0
			 *
			 * @param array  $response  The no-priv Heartbeat response.
			 * @param array  $data      The $_POST data sent.
			 * @param string $screen_id The screen ID.
			 */
			$response = apply_filters( 'heartbeat_nopriv_received', $response, $data, $screen_id );
		}

		/**
		 * Filters Heartbeat Ajax response in no-privilege environments when no data is passed.
		 *
		 * @since 3.6.0
		 *
		 * @param array  $response  The no-priv Heartbeat response.
		 * @param string $screen_id The screen ID.
		 */
		$response = apply_filters( 'heartbeat_nopriv_send', $response, $screen_id );

		/**
		 * Fires when Heartbeat ticks in no-privilege environments.
		 *
		 * Allows the transport to be easily replaced with long-polling.
		 *
		 * @since 3.6.0
		 *
		 * @param array  $response  The no-priv Heartbeat response.
		 * @param string $screen_id The screen ID.
		 */
		do_action( 'heartbeat_nopriv_tick', $response, $screen_id );

		// Send the current time according to the server.
		$response['server_time'] = time();

		WP_Functions_Functions::wp_send_json( $response );
	}

	/** @see wp_ajax_fetch_list() */
	public static function wp_ajax_fetch_list( &$request_get ) {
		$list_class = $request_get['list_args']['class'];
		check_ajax_referer( "fetch-list-$list_class", '_ajax_fetch_list_nonce' );

		$wp_list_table = WP_Admin_List_Table_Functions::_get_list_table( $list_class, array( 'screen' => $request_get['list_args']['screen']['id'] ) );
		if ( ! $wp_list_table ) {
			WP_Functions_Functions::wp_die( 0 );
		}

		if ( ! $wp_list_table->ajax_user_can() ) {
			WP_Functions_Functions::wp_die( -1 );
		}

		$wp_list_table->ajax_response();

		WP_Functions_Functions::wp_die( 0 );
	}

	/** @see wp_ajax_ajax_tag_search() */
	public static function wp_ajax_ajax_tag_search( &$request_get ) {
		if ( ! isset( $request_get['tax'] ) ) {
			WP_Functions_Functions::wp_die( 0 );
		}

		$taxonomy        = WP_Formatting_Functions::sanitize_key( $request_get['tax'] );
		$taxonomy_object = WP_Taxonomy_Functions::get_taxonomy( $taxonomy );

		if ( ! $taxonomy_object ) {
			WP_Functions_Functions::wp_die( 0 );
		}

		if ( ! WP_Capabilities_Functions::current_user_can( $taxonomy_object->cap->assign_terms ) ) {
			WP_Functions_Functions::wp_die( -1 );
		}

		$search = WP_Formatting_Functions::wp_unslash( $request_get['q'] );

		$comma = _x( ',', 'tag delimiter' );
		if ( ',' !== $comma ) {
			$search = str_replace( $comma, ',', $search );
		}

		if ( str_contains( $search, ',' ) ) {
			$search = explode( ',', $search );
			$search = array_last( $search );
		}

		$search = trim( $search );

		/**
		 * Filters the minimum number of characters required to fire a tag search via Ajax.
		 *
		 * @since 4.0.0
		 *
		 * @param int         $characters      The minimum number of characters required. Default 2.
		 * @param WP_Taxonomy $taxonomy_object The taxonomy object.
		 * @param string      $search          The search term.
		 */
		$term_search_min_chars = (int) apply_filters( 'term_search_min_chars', 2, $taxonomy_object, $search );

		/*
		 * Require $term_search_min_chars chars for matching (default: 2)
		 * ensure it's a non-negative, non-zero integer.
		 */
		if ( ( 0 === $term_search_min_chars ) || ( strlen( $search ) < $term_search_min_chars ) ) {
			WP_Functions_Functions::wp_die();
		}

		$results = WP_Taxonomy_Functions::get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'name__like' => $search,
				'fields'     => 'names',
				'hide_empty' => false,
				'number'     => isset( $request_get['number'] ) ? (int) $request_get['number'] : 0,
			)
		);

		/**
		 * Filters the Ajax term search results.
		 *
		 * @since 6.1.0
		 *
		 * @param string[]    $results         Array of term names.
		 * @param WP_Taxonomy $taxonomy_object The taxonomy object.
		 * @param string      $search          The search term.
		 */
		$results = apply_filters( 'ajax_term_search_results', $results, $taxonomy_object, $search );

		echo implode( "\n", $results );
		WP_Functions_Functions::wp_die();
	}

	/** @see wp_ajax_oembed_cache() */
	public static function wp_ajax_oembed_cache( &$wp_dependency_wp_embed, &$request_get ) {
		$wp_dependency_wp_embed->cache_oembed( $request_get['post'] );
		WP_Functions_Functions::wp_die( 0 );
	}

	/** @see wp_ajax_autocomplete_user() */
	public static function wp_ajax_autocomplete_user( &$request_parameters ) {
		if ( ! WP_Load_Functions::is_multisite() || ! WP_Capabilities_Functions::current_user_can( 'promote_users' ) || WP_MS_Functions_Functions::wp_is_large_network( 'users' ) ) {
			WP_Functions_Functions::wp_die( -1 );
		}

		/** This filter is documented in wp-admin/user-new.php */
		if ( ! WP_Capabilities_Functions::current_user_can( 'manage_network_users' ) && ! apply_filters( 'autocomplete_users_for_site_admins', false ) ) {
			WP_Functions_Functions::wp_die( -1 );
		}

		$return = array();

		// Obtain the search term, and short-circuit missing/invalid search term.
		if ( ! isset( $request_parameters['term'] ) || ! is_string( $request_parameters['term'] ) ) {
			WP_Functions_Functions::wp_die( 0 );
		}
		/*
		 * Asterisks are trimmed since wildcards are appended below. Without this, a
		 * term consisting only of asterisks would result in an empty search that
		 * matches all users.
		 */
		$term = trim( WP_Formatting_Functions::sanitize_text_field( WP_Formatting_Functions::wp_unslash( $request_parameters['term'] ) ), '*' );
		if ( '' === $term ) {
			WP_Functions_Functions::wp_die( 0 );
		}

		/*
		 * Check the type of request.
		 * Current allowed values are `add` and `search`.
		 */
		if ( isset( $request_parameters['autocomplete_type'] ) && 'search' === $request_parameters['autocomplete_type'] ) {
			$type = $request_parameters['autocomplete_type'];
		} else {
			$type = 'add';
		}

		/*
		 * Check the desired field for value.
		 * Current allowed values are `user_email` and `user_login`.
		 */
		if ( isset( $request_parameters['autocomplete_field'] ) && 'user_email' === $request_parameters['autocomplete_field'] ) {
			$field = $request_parameters['autocomplete_field'];
		} else {
			$field = 'user_login';
		}

		// Exclude current users of this blog.
		if ( isset( $request_parameters['site_id'] ) ) {
			$id = WP_Load_Functions::absint( $request_parameters['site_id'] );
		} else {
			$id = WP_Load_Functions::get_current_blog_id();
		}

		$include_blog_users = ( 'search' === $type ? WP_User_Functions::get_users(
			array(
				'blog_id' => $id,
				'fields'  => 'ID',
			)
		) : array() );

		$exclude_blog_users = ( 'add' === $type ? WP_User_Functions::get_users(
			array(
				'blog_id' => $id,
				'fields'  => 'ID',
			)
		) : array() );

		$users = WP_User_Functions::get_users(
			array(
				'blog_id'        => false,
				'search'         => '*' . $term . '*',
				'include'        => $include_blog_users,
				'exclude'        => $exclude_blog_users,
				'search_columns' => array( 'user_login', 'user_nicename', 'user_email' ),
			)
		);

		foreach ( $users as $user ) {
			$return[] = array(
				/* translators: 1: User login, 2: User email address. */
				'label' => sprintf( _x( '%1$s (%2$s)', 'user autocomplete result' ), $user->user_login, $user->user_email ),
				'value' => $user->$field,
			);
		}

		WP_Functions_Functions::wp_die( WP_Functions_Functions::wp_json_encode( $return ) );
	}

	/** @see wp_ajax_get_community_events() */
	public static function wp_ajax_get_community_events( &$wp_request_post ) {
		class_exists( 'WP_Community_Events' );

		check_ajax_referer( 'community_events' );

		$search         = isset( $wp_request_post['location'] ) ? WP_Formatting_Functions::wp_unslash( $wp_request_post['location'] ) : '';
		$timezone       = isset( $wp_request_post['timezone'] ) ? WP_Formatting_Functions::wp_unslash( $wp_request_post['timezone'] ) : '';
		$user_id        = WP_User_Functions::get_current_user_id();
		$saved_location = WP_User_Functions::get_user_option( 'community-events-location', $user_id );
		$events_client  = new WP_Community_Events( $user_id, $saved_location );
		$events         = $events_client->get_events( $search, $timezone );
		$ip_changed     = false;

		if ( WP_Load_Functions::is_wp_error( $events ) ) {
			WP_Functions_Functions::wp_send_json_error(
				array(
					'error' => $events->get_error_message(),
				)
			);
		} else {
			if ( empty( $saved_location['ip'] ) && ! empty( $events['location']['ip'] ) ) {
				$ip_changed = true;
			} elseif ( isset( $saved_location['ip'] ) && ! empty( $events['location']['ip'] ) && $saved_location['ip'] !== $events['location']['ip'] ) {
				$ip_changed = true;
			}

			/*
			 * The location should only be updated when it changes. The API doesn't always return
			 * a full location; sometimes it's missing the description or country. The location
			 * that was saved during the initial request is known to be good and complete, though.
			 * It should be left intact until the user explicitly changes it (either by manually
			 * searching for a new location, or by changing their IP address).
			 *
			 * If the location was updated with an incomplete response from the API, then it could
			 * break assumptions that the UI makes (e.g., that there will always be a description
			 * that corresponds to a latitude/longitude location).
			 *
			 * The location is stored network-wide, so that the user doesn't have to set it on each site.
			 */
			if ( $ip_changed || $search ) {
				WP_User_Functions::update_user_meta( $user_id, 'community-events-location', $events['location'] );
			}

			WP_Functions_Functions::wp_send_json_success( $events );
		}
	}

	/** @see wp_ajax_logged_in() */
	public static function wp_ajax_logged_in() {
		WP_Functions_Functions::wp_die( 1 );
	}

	/** @see _wp_ajax_delete_comment_response() */
	public static function _wp_ajax_delete_comment_response( &$wp_request_post, $comment_id, $delta = -1 ) {
		$total    = isset( $wp_request_post['_total'] ) ? (int) $wp_request_post['_total'] : 0;
		$per_page = isset( $wp_request_post['_per_page'] ) ? (int) $wp_request_post['_per_page'] : 0;
		$page     = isset( $wp_request_post['_page'] ) ? (int) $wp_request_post['_page'] : 0;
		$url      = isset( $wp_request_post['_url'] ) ? WP_Formatting_Functions::sanitize_url( $wp_request_post['_url'] ) : '';

		// JS didn't send us everything we need to know. Just die with success message.
		if ( ! $total || ! $per_page || ! $page || ! $url ) {
			$time           = time();
			$comment        = WP_Comment_Functions::get_comment( $comment_id );
			$comment_status = '';
			$comment_link   = '';

			if ( $comment ) {
				$comment_status = $comment->comment_approved;
			}

			if ( 1 === (int) $comment_status ) {
				$comment_link = \get_comment_link( $comment );
			}

			$counts = WP_Comment_Functions::wp_count_comments();

			$response = new WP_Ajax_Response(
				array(
					'what'         => 'comment',
					// Here for completeness - not used.
					'id'           => $comment_id,
					'supplemental' => array(
						'status'               => $comment_status,
						'postId'               => $comment ? $comment->comment_post_ID : '',
						'time'                 => $time,
						'in_moderation'        => $counts->moderated,
						'i18n_comments_text'   => sprintf(
							/* translators: %s: Number of comments. */
							_n( '%s Comment', '%s Comments', $counts->approved ),
							WP_Functions_Functions::number_format_i18n( $counts->approved )
						),
						'i18n_moderation_text' => sprintf(
							/* translators: %s: Number of comments. */
							_n( '%s Comment in moderation', '%s Comments in moderation', $counts->moderated ),
							WP_Functions_Functions::number_format_i18n( $counts->moderated )
						),
						'comment_link'         => $comment_link,
					),
				)
			);
			$response->send();
		}

		$total += $delta;
		if ( $total < 0 ) {
			$total = 0;
		}

		// Only do the expensive stuff on a page-break, and about 1 other time per page.
		if ( 0 === $total % $per_page || 1 === mt_rand( 1, $per_page ) ) {
			$post_id = 0;
			// What type of comment count are we looking for?
			$status = 'all';
			$parsed = parse_url( $url );

			if ( isset( $parsed['query'] ) ) {
				parse_str( $parsed['query'], $query_vars );

				if ( ! empty( $query_vars['comment_status'] ) ) {
					$status = $query_vars['comment_status'];
				}

				if ( ! empty( $query_vars['p'] ) ) {
					$post_id = (int) $query_vars['p'];
				}

				if ( ! empty( $query_vars['comment_type'] ) ) {
					$type = $query_vars['comment_type'];
				}
			}

			if ( empty( $type ) ) {
				// Only use the comment count if not filtering by a comment_type.
				$comment_count = WP_Comment_Functions::wp_count_comments( $post_id );

				// We're looking for a known type of comment count.
				if ( isset( $comment_count->$status ) ) {
					$total = $comment_count->$status;
				}
			}
			// Else use the decremented value from above.
		}

		// The time since the last comment count.
		$time    = time();
		$comment = WP_Comment_Functions::get_comment( $comment_id );
		$counts  = WP_Comment_Functions::wp_count_comments();

		$response = new WP_Ajax_Response(
			array(
				'what'         => 'comment',
				'id'           => $comment_id,
				'supplemental' => array(
					'status'               => $comment ? $comment->comment_approved : '',
					'postId'               => $comment ? $comment->comment_post_ID : '',
					/* translators: %s: Number of comments. */
					'total_items_i18n'     => sprintf( _n( '%s item', '%s items', $total ), WP_Functions_Functions::number_format_i18n( $total ) ),
					'total_pages'          => (int) ceil( $total / $per_page ),
					'total_pages_i18n'     => WP_Functions_Functions::number_format_i18n( (int) ceil( $total / $per_page ) ),
					'total'                => $total,
					'time'                 => $time,
					'in_moderation'        => $counts->moderated,
					'i18n_moderation_text' => sprintf(
						/* translators: %s: Number of comments. */
						_n( '%s Comment in moderation', '%s Comments in moderation', $counts->moderated ),
						WP_Functions_Functions::number_format_i18n( $counts->moderated )
					),
				),
			)
		);
		$response->send();
	}

	/** @see _wp_ajax_add_hierarchical_term() */
	public static function _wp_ajax_add_hierarchical_term( &$wp_request_post ) {
		$action   = $wp_request_post['action'];
		$taxonomy = WP_Taxonomy_Functions::get_taxonomy( substr( $action, 4 ) );
		check_ajax_referer( $action, '_ajax_nonce-add-' . $taxonomy->name );

		if ( ! WP_Capabilities_Functions::current_user_can( $taxonomy->cap->edit_terms ) ) {
			WP_Functions_Functions::wp_die( -1 );
		}

		$names  = explode( ',', $wp_request_post[ 'new' . $taxonomy->name ] );
		$parent = isset( $wp_request_post[ 'new' . $taxonomy->name . '_parent' ] ) ? (int) $wp_request_post[ 'new' . $taxonomy->name . '_parent' ] : 0;

		if ( 0 > $parent ) {
			$parent = 0;
		}

		if ( 'category' === $taxonomy->name ) {
			$post_category = isset( $wp_request_post['post_category'] ) ? (array) $wp_request_post['post_category'] : array();
		} else {
			$post_category = ( isset( $wp_request_post['tax_input'] ) && isset( $wp_request_post['tax_input'][ $taxonomy->name ] ) ) ? (array) $wp_request_post['tax_input'][ $taxonomy->name ] : array();
		}

		$checked_categories = array_map( 'absint', (array) $post_category );
		$popular_ids        = WP_Admin_Template_Functions::wp_popular_terms_checklist( $taxonomy->name, 0, 10, false );

		foreach ( $names as $category_name ) {
			$category_name     = trim( $category_name );
			$category_nicename = WP_Formatting_Functions::sanitize_title( $category_name );

			if ( '' === $category_nicename ) {
				continue;
			}

			$category_id = WP_Taxonomy_Functions::wp_insert_term( $category_name, $taxonomy->name, array( 'parent' => $parent ) );

			if ( ! $category_id || WP_Load_Functions::is_wp_error( $category_id ) ) {
				continue;
			} else {
				$category_id = $category_id['term_id'];
			}

			$checked_categories[] = $category_id;

			if ( $parent ) { // Do these all at once in a second.
				continue;
			}

			ob_start();

			WP_Admin_Template_Functions::wp_terms_checklist(
				0,
				array(
					'taxonomy'             => $taxonomy->name,
					'descendants_and_self' => $category_id,
					'selected_cats'        => $checked_categories,
					'popular_cats'         => $popular_ids,
				)
			);

			$data = ob_get_clean();

			$add = array(
				'what'     => $taxonomy->name,
				'id'       => $category_id,
				'data'     => str_replace( array( "\n", "\t" ), '', $data ),
				'position' => -1,
			);
		}

		if ( $parent ) { // Foncy - replace the parent and all its children.
			$parent  = WP_Taxonomy_Functions::get_term( $parent, $taxonomy->name );
			$term_id = $parent->term_id;

			while ( $parent->parent ) { // Get the top parent.
				$parent = WP_Taxonomy_Functions::get_term( $parent->parent, $taxonomy->name );
				if ( WP_Load_Functions::is_wp_error( $parent ) ) {
					break;
				}
				$term_id = $parent->term_id;
			}

			ob_start();

			WP_Admin_Template_Functions::wp_terms_checklist(
				0,
				array(
					'taxonomy'             => $taxonomy->name,
					'descendants_and_self' => $term_id,
					'selected_cats'        => $checked_categories,
					'popular_cats'         => $popular_ids,
				)
			);

			$data = ob_get_clean();

			$add = array(
				'what'     => $taxonomy->name,
				'id'       => $term_id,
				'data'     => str_replace( array( "\n", "\t" ), '', $data ),
				'position' => -1,
			);
		}

		$parent_dropdown_args = array(
			'taxonomy'         => $taxonomy->name,
			'hide_empty'       => 0,
			'name'             => 'new' . $taxonomy->name . '_parent',
			'orderby'          => 'name',
			'hierarchical'     => 1,
			'show_option_none' => '&mdash; ' . $taxonomy->labels->parent_item . ' &mdash;',
		);

		/** This filter is documented in wp-admin/includes/meta-boxes.php */
		$parent_dropdown_args = apply_filters( 'post_edit_category_parent_dropdown_args', $parent_dropdown_args );

		ob_start();

		WP_Category_Template_Functions::wp_dropdown_categories( $parent_dropdown_args );

		$supplemental = ob_get_clean();

		$add['supplemental'] = array( 'newcat_parent' => $supplemental );

		$response = new WP_Ajax_Response( $add );
		$response->send();
	}

	/** @see wp_ajax_delete_comment() */
	public static function wp_ajax_delete_comment( &$wp_request_post ) {
		$id = isset( $wp_request_post['id'] ) ? (int) $wp_request_post['id'] : 0;

		$comment = WP_Comment_Functions::get_comment( $id );

		if ( ! $comment ) {
			WP_Functions_Functions::wp_die( time() );
		}

		if ( ! WP_Capabilities_Functions::current_user_can( 'edit_comment', $comment->comment_ID ) ) {
			WP_Functions_Functions::wp_die( -1 );
		}

		check_ajax_referer( "delete-comment_$id" );
		$status = WP_Comment_Functions::wp_get_comment_status( $comment );
		$delta  = -1;

		if ( isset( $wp_request_post['trash'] ) && '1' === $wp_request_post['trash'] ) {
			if ( 'trash' === $status ) {
				WP_Functions_Functions::wp_die( time() );
			}

			$result = WP_Comment_Functions::wp_trash_comment( $comment );
		} elseif ( isset( $wp_request_post['untrash'] ) && '1' === $wp_request_post['untrash'] ) {
			if ( 'trash' !== $status ) {
				WP_Functions_Functions::wp_die( time() );
			}

			$result = WP_Comment_Functions::wp_untrash_comment( $comment );

			// Undo trash, not in Trash.
			if ( ! isset( $wp_request_post['comment_status'] ) || 'trash' !== $wp_request_post['comment_status'] ) {
				$delta = 1;
			}
		} elseif ( isset( $wp_request_post['spam'] ) && '1' === $wp_request_post['spam'] ) {
			if ( 'spam' === $status ) {
				WP_Functions_Functions::wp_die( time() );
			}

			$result = WP_Comment_Functions::wp_spam_comment( $comment );
		} elseif ( isset( $wp_request_post['unspam'] ) && '1' === $wp_request_post['unspam'] ) {
			if ( 'spam' !== $status ) {
				WP_Functions_Functions::wp_die( time() );
			}

			$result = WP_Comment_Functions::wp_unspam_comment( $comment );

			// Undo spam, not in spam.
			if ( ! isset( $wp_request_post['comment_status'] ) || 'spam' !== $wp_request_post['comment_status'] ) {
				$delta = 1;
			}
		} elseif ( isset( $wp_request_post['delete'] ) && '1' === $wp_request_post['delete'] ) {
			$result = WP_Comment_Functions::wp_delete_comment( $comment );
		} else {
			WP_Functions_Functions::wp_die( -1 );
		}

		if ( $result ) {
			// Decide if we need to send back '1' or a more complicated response including page links and comment counts.
			WP_Admin_Ajax_Actions_Functions::_wp_ajax_delete_comment_response( $wp_request_post, $comment->comment_ID, $delta );
		}

		WP_Functions_Functions::wp_die( 0 );
	}

	/** @see wp_ajax_delete_tag() */
	public static function wp_ajax_delete_tag( &$wp_request_post ) {
		$tag_id = (int) $wp_request_post['tag_ID'];
		check_ajax_referer( "delete-tag_$tag_id" );

		if ( ! WP_Capabilities_Functions::current_user_can( 'delete_term', $tag_id ) ) {
			WP_Functions_Functions::wp_die( -1 );
		}

		$taxonomy = ! empty( $wp_request_post['taxonomy'] ) ? $wp_request_post['taxonomy'] : 'post_tag';
		$tag      = WP_Taxonomy_Functions::get_term( $tag_id, $taxonomy );

		if ( ! $tag || WP_Load_Functions::is_wp_error( $tag ) ) {
			WP_Functions_Functions::wp_die( 1 );
		}

		if ( WP_Taxonomy_Functions::wp_delete_term( $tag_id, $taxonomy ) ) {
			WP_Functions_Functions::wp_die( 1 );
		} else {
			WP_Functions_Functions::wp_die( 0 );
		}
	}

	/** @see wp_ajax_delete_link() */
	public static function wp_ajax_delete_link( &$wp_request_post ) {
		$id = isset( $wp_request_post['id'] ) ? (int) $wp_request_post['id'] : 0;

		check_ajax_referer( "delete-bookmark_$id" );

		if ( ! WP_Capabilities_Functions::current_user_can( 'manage_links' ) ) {
			WP_Functions_Functions::wp_die( -1 );
		}

		$link = get_bookmark( $id );
		if ( ! $link || WP_Load_Functions::is_wp_error( $link ) ) {
			WP_Functions_Functions::wp_die( 1 );
		}

		if ( \wp_delete_link( $id ) ) {
			WP_Functions_Functions::wp_die( 1 );
		} else {
			WP_Functions_Functions::wp_die( 0 );
		}
	}

	/** @see wp_ajax_delete_meta() */
	public static function wp_ajax_delete_meta( &$wp_request_post ) {
		$id = isset( $wp_request_post['id'] ) ? (int) $wp_request_post['id'] : 0;

		check_ajax_referer( "delete-meta_$id" );
		$meta = \get_metadata_by_mid( 'post', $id );

		if ( ! $meta ) {
			WP_Functions_Functions::wp_die( 1 );
		}

		if ( WP_Meta_Functions::is_protected_meta( $meta->meta_key, 'post' ) || ! WP_Capabilities_Functions::current_user_can( 'delete_post_meta', $meta->post_id, $meta->meta_key ) ) {
			WP_Functions_Functions::wp_die( -1 );
		}

		if ( WP_Admin_Post_Functions::delete_meta( $meta->meta_id ) ) {
			WP_Functions_Functions::wp_die( 1 );
		}

		WP_Functions_Functions::wp_die( 0 );
	}

	/** @see wp_ajax_delete_post() */
	public static function wp_ajax_delete_post( &$wp_request_post, $action ) {
		if ( empty( $action ) ) {
			$action = 'delete-post';
		}

		$id = isset( $wp_request_post['id'] ) ? (int) $wp_request_post['id'] : 0;
		check_ajax_referer( "{$action}_$id" );

		if ( ! WP_Capabilities_Functions::current_user_can( 'delete_post', $id ) ) {
			WP_Functions_Functions::wp_die( -1 );
		}

		if ( ! \get_post( $id ) ) {
			WP_Functions_Functions::wp_die( 1 );
		}

		if ( \wp_delete_post( $id ) ) {
			WP_Functions_Functions::wp_die( 1 );
		} else {
			WP_Functions_Functions::wp_die( 0 );
		}
	}

	/** @see wp_ajax_trash_post() */
	public static function wp_ajax_trash_post( &$wp_request_post, $action ) {
		if ( empty( $action ) ) {
			$action = 'trash-post';
		}

		$id = isset( $wp_request_post['id'] ) ? (int) $wp_request_post['id'] : 0;
		check_ajax_referer( "{$action}_$id" );

		if ( ! WP_Capabilities_Functions::current_user_can( 'delete_post', $id ) ) {
			WP_Functions_Functions::wp_die( -1 );
		}

		if ( ! \get_post( $id ) ) {
			WP_Functions_Functions::wp_die( 1 );
		}

		if ( 'trash-post' === $action ) {
			$done = WP_Post_Functions::wp_trash_post( $id );
		} else {
			$done = WP_Post_Functions::wp_untrash_post( $id );
		}

		if ( $done ) {
			WP_Functions_Functions::wp_die( 1 );
		}

		WP_Functions_Functions::wp_die( 0 );
	}

	/** @see wp_ajax_untrash_post() */
	public static function wp_ajax_untrash_post( $action ) {
		if ( empty( $action ) ) {
			$action = 'untrash-post';
		}

		\wp_ajax_trash_post( $action );
	}

	/** @see wp_ajax_delete_page() */
	public static function wp_ajax_delete_page( &$wp_request_post, $action ) {
		if ( empty( $action ) ) {
			$action = 'delete-page';
		}

		$id = isset( $wp_request_post['id'] ) ? (int) $wp_request_post['id'] : 0;
		check_ajax_referer( "{$action}_$id" );

		if ( ! WP_Capabilities_Functions::current_user_can( 'delete_page', $id ) ) {
			WP_Functions_Functions::wp_die( -1 );
		}

		if ( ! \get_post( $id ) ) {
			WP_Functions_Functions::wp_die( 1 );
		}

		if ( \wp_delete_post( $id ) ) {
			WP_Functions_Functions::wp_die( 1 );
		} else {
			WP_Functions_Functions::wp_die( 0 );
		}
	}

	/** @see wp_ajax_dim_comment() */
	public static function wp_ajax_dim_comment( &$wp_request_post ) {
		$id      = isset( $wp_request_post['id'] ) ? (int) $wp_request_post['id'] : 0;
		$comment = WP_Comment_Functions::get_comment( $id );

		if ( ! $comment ) {
			$response = new WP_Ajax_Response(
				array(
					'what' => 'comment',
					'id'   => new WP_Error(
						'invalid_comment',
						/* translators: %d: Comment ID. */
						sprintf( __( 'Comment %d does not exist' ), $id )
					),
				)
			);
			$response->send();
		}

		if ( ! WP_Capabilities_Functions::current_user_can( 'edit_comment', $comment->comment_ID ) && ! WP_Capabilities_Functions::current_user_can( 'moderate_comments' ) ) {
			WP_Functions_Functions::wp_die( -1 );
		}

		$current = WP_Comment_Functions::wp_get_comment_status( $comment );

		if ( isset( $wp_request_post['new'] ) && $wp_request_post['new'] === $current ) {
			WP_Functions_Functions::wp_die( time() );
		}

		check_ajax_referer( "approve-comment_$id" );

		if ( in_array( $current, array( 'unapproved', 'spam' ), true ) ) {
			$result = WP_Comment_Functions::wp_set_comment_status( $comment, 'approve', true );
		} else {
			$result = WP_Comment_Functions::wp_set_comment_status( $comment, 'hold', true );
		}

		if ( WP_Load_Functions::is_wp_error( $result ) ) {
			$response = new WP_Ajax_Response(
				array(
					'what' => 'comment',
					'id'   => $result,
				)
			);
			$response->send();
		}

		// Decide if we need to send back '1' or a more complicated response including page links and comment counts.
		WP_Admin_Ajax_Actions_Functions::_wp_ajax_delete_comment_response( $wp_request_post, $comment->comment_ID );
		WP_Functions_Functions::wp_die( 0 );
	}

	/** @see wp_ajax_add_link_category() */
	public static function wp_ajax_add_link_category( &$wp_request_post, $action ) {
		if ( empty( $action ) ) {
			$action = 'add-link-category';
		}

		check_ajax_referer( $action );

		$taxonomy_object = WP_Taxonomy_Functions::get_taxonomy( 'link_category' );

		if ( ! WP_Capabilities_Functions::current_user_can( $taxonomy_object->cap->manage_terms ) ) {
			WP_Functions_Functions::wp_die( -1 );
		}

		$names    = explode( ',', WP_Formatting_Functions::wp_unslash( $wp_request_post['newcat'] ) );
		$response = new WP_Ajax_Response();

		foreach ( $names as $category_name ) {
			$category_name = trim( $category_name );
			$slug          = WP_Formatting_Functions::sanitize_title( $category_name );

			if ( '' === $slug ) {
				continue;
			}

			$category_id = WP_Taxonomy_Functions::wp_insert_term( $category_name, 'link_category' );

			if ( ! $category_id || WP_Load_Functions::is_wp_error( $category_id ) ) {
				continue;
			} else {
				$category_id = $category_id['term_id'];
			}

			$category_name = WP_Formatting_Functions::esc_html( $category_name );

			$response->add(
				array(
					'what'     => 'link-category',
					'id'       => $category_id,
					'data'     => "<li id='link-category-$category_id'><label for='in-link-category-$category_id' class='selectit'><input value='" . WP_Formatting_Functions::esc_attr( $category_id ) . "' type='checkbox' checked='checked' name='link_category[]' id='in-link-category-$category_id'/> $category_name</label></li>",
					'position' => -1,
				)
			);
		}

		$response->send();
	}

	/** @see wp_ajax_get_tagcloud() */
	public static function wp_ajax_get_tagcloud( &$wp_request_post ) {
		if ( ! isset( $wp_request_post['tax'] ) ) {
			WP_Functions_Functions::wp_die( 0 );
		}

		$taxonomy        = WP_Formatting_Functions::sanitize_key( $wp_request_post['tax'] );
		$taxonomy_object = WP_Taxonomy_Functions::get_taxonomy( $taxonomy );

		if ( ! $taxonomy_object ) {
			WP_Functions_Functions::wp_die( 0 );
		}

		if ( ! WP_Capabilities_Functions::current_user_can( $taxonomy_object->cap->assign_terms ) ) {
			WP_Functions_Functions::wp_die( -1 );
		}

		$tags = WP_Taxonomy_Functions::get_terms(
			array(
				'taxonomy' => $taxonomy,
				'number'   => 45,
				'orderby'  => 'count',
				'order'    => 'DESC',
			)
		);

		if ( empty( $tags ) ) {
			WP_Functions_Functions::wp_die( $taxonomy_object->labels->not_found );
		}

		if ( WP_Load_Functions::is_wp_error( $tags ) ) {
			WP_Functions_Functions::wp_die( $tags->get_error_message() );
		}

		foreach ( $tags as $key => $tag ) {
			$tags[ $key ]->link = '#';
			$tags[ $key ]->id   = $tag->term_id;
		}

		// We need raw tag names here, so don't filter the output.
		$return = WP_Category_Template_Functions::wp_generate_tag_cloud(
			$tags,
			array(
				'filter' => 0,
				'format' => 'list',
			)
		);

		if ( empty( $return ) ) {
			WP_Functions_Functions::wp_die( 0 );
		}

		echo $return;
		WP_Functions_Functions::wp_die();
	}

	/** @see wp_ajax_get_comments() */
	public static function wp_ajax_get_comments( &$post_id, &$request_parameters, $action ) {
		if ( empty( $action ) ) {
			$action = 'get-comments';
		}

		check_ajax_referer( $action );

		if ( empty( $post_id ) && ! empty( $request_parameters['p'] ) ) {
			$id = WP_Load_Functions::absint( $request_parameters['p'] );
			if ( ! empty( $id ) ) {
				$post_id = $id;
			}
		}

		if ( empty( $post_id ) ) {
			WP_Functions_Functions::wp_die( -1 );
		}

		$wp_list_table = WP_Admin_List_Table_Functions::_get_list_table( 'WP_Post_Comments_List_Table', array( 'screen' => 'edit-comments' ) );

		if ( ! WP_Capabilities_Functions::current_user_can( 'edit_post', $post_id ) ) {
			WP_Functions_Functions::wp_die( -1 );
		}

		$wp_list_table->prepare_items();

		if ( ! $wp_list_table->has_items() ) {
			WP_Functions_Functions::wp_die( 1 );
		}

		$response = new WP_Ajax_Response();

		ob_start();
		foreach ( $wp_list_table->items as $comment ) {
			if ( ! WP_Capabilities_Functions::current_user_can( 'edit_comment', $comment->comment_ID ) && 0 === $comment->comment_approved ) {
				continue;
			}
			WP_Comment_Functions::get_comment( $comment );
			$wp_list_table->single_row( $comment );
		}
		$comment_list_item = ob_get_clean();

		$response->add(
			array(
				'what' => 'comments',
				'data' => $comment_list_item,
			)
		);

		$response->send();
	}

	/** @see wp_ajax_edit_comment() */
	public static function wp_ajax_edit_comment( &$wp_request_post ) {
		check_ajax_referer( 'replyto-comment', '_ajax_nonce-replyto-comment' );

		$comment_id = (int) $wp_request_post['comment_ID'];

		if ( ! WP_Capabilities_Functions::current_user_can( 'edit_comment', $comment_id ) ) {
			WP_Functions_Functions::wp_die( -1 );
		}

		if ( '' === $wp_request_post['content'] ) {
			WP_Functions_Functions::wp_die( __( 'Please type your comment text.' ) );
		}

		if ( isset( $wp_request_post['status'] ) ) {
			$wp_request_post['comment_status'] = $wp_request_post['status'];
		}

		$updated = WP_Admin_Comment_Functions::edit_comment();
		if ( WP_Load_Functions::is_wp_error( $updated ) ) {
			WP_Functions_Functions::wp_die( $updated->get_error_message() );
		}

		$position = ( isset( $wp_request_post['position'] ) && (int) $wp_request_post['position'] ) ? (int) $wp_request_post['position'] : '-1';
		/*
		 * Checkbox is used to differentiate between the Edit Comments screen (1)
		 * and the Comments section on the Edit Post screen (0).
		 */
		$checkbox      = ( isset( $wp_request_post['checkbox'] ) && '1' === $wp_request_post['checkbox'] ) ? 1 : 0;
		$wp_list_table = WP_Admin_List_Table_Functions::_get_list_table( $checkbox ? 'WP_Comments_List_Table' : 'WP_Post_Comments_List_Table', array( 'screen' => 'edit-comments' ) );

		$comment = WP_Comment_Functions::get_comment( $comment_id );

		if ( empty( $comment->comment_ID ) ) {
			WP_Functions_Functions::wp_die( -1 );
		}

		ob_start();
		$wp_list_table->single_row( $comment );
		$comment_list_item = ob_get_clean();

		$response = new WP_Ajax_Response();

		$response->add(
			array(
				'what'     => 'edit_comment',
				'id'       => $comment->comment_ID,
				'data'     => $comment_list_item,
				'position' => $position,
			)
		);

		$response->send();
	}

	/** @see wp_ajax_add_meta() */
	public static function wp_ajax_add_meta( &$wp_request_post ) {
		check_ajax_referer( 'add-meta', '_ajax_nonce-add-meta' );
		$count   = 0;
		$post_id = (int) $wp_request_post['post_id'];
		$post    = \get_post( $post_id );

		if ( isset( $wp_request_post['metakeyselect'] ) || isset( $wp_request_post['metakeyinput'] ) ) {
			if ( ! $post || ! WP_Capabilities_Functions::current_user_can( 'edit_post', $post_id ) ) {
				WP_Functions_Functions::wp_die( -1 );
			}

			if ( isset( $wp_request_post['metakeyselect'] ) && '#NONE#' === $wp_request_post['metakeyselect'] && empty( $wp_request_post['metakeyinput'] ) ) {
				WP_Functions_Functions::wp_die( 1 );
			}

			// If the post is an autodraft, save the post as a draft and then attempt to save the meta.
			if ( 'auto-draft' === $post->post_status ) {
				$post_data                = array();
				$post_data['action']      = 'draft'; // Warning fix.
				$post_data['post_ID']     = $post_id;
				$post_data['post_type']   = $post->post_type;
				$post_data['post_status'] = 'draft';
				$now                      = time();

				$post_data['post_title'] = sprintf(
					/* translators: 1: Post creation date, 2: Post creation time. */
					__( 'Draft created on %1$s at %2$s' ),
					gmdate( __( 'F j, Y' ), $now ),
					gmdate( __( 'g:i a' ), $now )
				);

				$post_id = WP_Admin_Post_Functions::edit_post( $post_data );

				if ( $post_id ) {
					if ( WP_Load_Functions::is_wp_error( $post_id ) ) {
						$response = new WP_Ajax_Response(
							array(
								'what' => 'meta',
								'data' => $post_id,
							)
						);
						$response->send();
					}

					$meta_id = WP_Admin_Post_Functions::add_meta( $post_id );

					if ( ! $meta_id ) {
						WP_Functions_Functions::wp_die( __( 'Please provide a custom field value.' ) );
					}
				} else {
					WP_Functions_Functions::wp_die( 0 );
				}
			} else {
				$meta_id = WP_Admin_Post_Functions::add_meta( $post_id );

				if ( ! $meta_id ) {
					WP_Functions_Functions::wp_die( __( 'Please provide a custom field value.' ) );
				}
			}

			$meta    = \get_metadata_by_mid( 'post', $meta_id );
			$post_id = (int) $meta->post_id;
			$meta    = get_object_vars( $meta );

			$response = new WP_Ajax_Response(
				array(
					'what'         => 'meta',
					'id'           => $meta_id,
					'data'         => WP_Admin_Template_Functions::_list_meta_row( $meta, $count ),
					'position'     => 1,
					'supplemental' => array( 'postid' => $post_id ),
				)
			);
		} else { // Update?
			$meta_id = (int) key( $wp_request_post['meta'] );
			$key     = WP_Formatting_Functions::wp_unslash( $wp_request_post['meta'][ $meta_id ]['key'] );
			$value   = WP_Formatting_Functions::wp_unslash( $wp_request_post['meta'][ $meta_id ]['value'] );

			if ( '' === trim( $key ) ) {
				WP_Functions_Functions::wp_die( __( 'Please provide a custom field name.' ) );
			}

			$meta = \get_metadata_by_mid( 'post', $meta_id );

			if ( ! $meta ) {
				WP_Functions_Functions::wp_die( 0 ); // If meta doesn't exist.
			}

			if (
				WP_Meta_Functions::is_protected_meta( $meta->meta_key, 'post' ) || WP_Meta_Functions::is_protected_meta( $key, 'post' ) ||
				! WP_Capabilities_Functions::current_user_can( 'edit_post_meta', $meta->post_id, $meta->meta_key ) ||
				! WP_Capabilities_Functions::current_user_can( 'edit_post_meta', $meta->post_id, $key )
			) {
				WP_Functions_Functions::wp_die( -1 );
			}

			if ( $meta->meta_value !== $value || $meta->meta_key !== $key ) {
				$update_result = \update_metadata_by_mid( 'post', $meta_id, $value, $key );

				if ( ! $update_result ) {
					WP_Functions_Functions::wp_die( 0 ); // We know meta exists; we also know it's unchanged (or DB error, in which case there are bigger problems).
				}
			}

			$response = new WP_Ajax_Response(
				array(
					'what'         => 'meta',
					'id'           => $meta_id,
					'old_id'       => $meta_id,
					'data'         => WP_Admin_Template_Functions::_list_meta_row(
						array(
							'meta_key'   => $key,
							'meta_value' => $value,
							'meta_id'    => $meta_id,
						),
						$count
					),
					'position'     => 0,
					'supplemental' => array( 'postid' => $meta->post_id ),
				)
			);
		}

		$response->send();
	}

	/** @see wp_ajax_add_user() */
	public static function wp_ajax_add_user( $action ) {
		if ( empty( $action ) ) {
			$action = 'add-user';
		}

		check_ajax_referer( $action );

		if ( ! WP_Capabilities_Functions::current_user_can( 'create_users' ) ) {
			WP_Functions_Functions::wp_die( -1 );
		}

		$user_id = \edit_user();

		if ( ! $user_id ) {
			WP_Functions_Functions::wp_die( 0 );
		} elseif ( WP_Load_Functions::is_wp_error( $user_id ) ) {
			$response = new WP_Ajax_Response(
				array(
					'what' => 'user',
					'id'   => $user_id,
				)
			);
			$response->send();
		}

		$user_object   = get_userdata( $user_id );
		$wp_list_table = WP_Admin_List_Table_Functions::_get_list_table( 'WP_Users_List_Table' );

		$role = current( $user_object->roles );

		$response = new WP_Ajax_Response(
			array(
				'what'         => 'user',
				'id'           => $user_id,
				'data'         => $wp_list_table->single_row( $user_object, '', $role ),
				'supplemental' => array(
					'show-link' => sprintf(
						/* translators: %s: The new user. */
						__( 'User %s added' ),
						'<a href="#user-' . $user_id . '">' . WP_Formatting_Functions::esc_html( $user_object->user_login ) . '</a>'
					),
					'role'      => $role,
				),
			)
		);
		$response->send();
	}

	/** @see wp_ajax_closed_postboxes() */
	public static function wp_ajax_closed_postboxes( &$wp_request_post ) {
		check_ajax_referer( 'closedpostboxes', 'closedpostboxesnonce' );
		$closed = isset( $wp_request_post['closed'] ) ? explode( ',', $wp_request_post['closed'] ) : array();
		$closed = array_filter( $closed );

		$hidden = isset( $wp_request_post['hidden'] ) ? explode( ',', $wp_request_post['hidden'] ) : array();
		$hidden = array_filter( $hidden );

		$page = $wp_request_post['page'] ?? '';

		if ( WP_Formatting_Functions::sanitize_key( $page ) !== $page ) {
			WP_Functions_Functions::wp_die( 0 );
		}

		$user = wp_get_current_user();
		if ( ! $user ) {
			WP_Functions_Functions::wp_die( -1 );
		}

		if ( is_array( $closed ) ) {
			WP_User_Functions::update_user_meta( $user->ID, "closedpostboxes_$page", $closed );
		}

		if ( is_array( $hidden ) ) {
			// Postboxes that are always shown.
			$hidden = array_diff( $hidden, array( 'submitdiv', 'linksubmitdiv', 'manage-menu', 'create-menu' ) );
			WP_User_Functions::update_user_meta( $user->ID, "metaboxhidden_$page", $hidden );
		}

		WP_Functions_Functions::wp_die( 1 );
	}

	/** @see wp_ajax_hidden_columns() */
	public static function wp_ajax_hidden_columns( &$wp_request_post ) {
		check_ajax_referer( 'screen-options-nonce', 'screenoptionnonce' );
		$page = $wp_request_post['page'] ?? '';

		if ( WP_Formatting_Functions::sanitize_key( $page ) !== $page ) {
			WP_Functions_Functions::wp_die( 0 );
		}

		$user = wp_get_current_user();
		if ( ! $user ) {
			WP_Functions_Functions::wp_die( -1 );
		}

		$hidden = ! empty( $wp_request_post['hidden'] ) ? explode( ',', $wp_request_post['hidden'] ) : array();
		WP_User_Functions::update_user_meta( $user->ID, "manage{$page}columnshidden", $hidden );

		WP_Functions_Functions::wp_die( 1 );
	}

	/** @see wp_ajax_meta_box_reordering() */
	public static function wp_ajax_meta_box_reordering( &$wp_request_post ) {
		check_ajax_referer( 'screen-options-nonce', 'screenoptionnonce' );

		$enabled = isset( $wp_request_post['enabled'] ) && '1' === (string) $wp_request_post['enabled'];
		WP_User_Functions::update_user_option( WP_User_Functions::get_current_user_id(), 'meta_box_reordering', $enabled ? 'enabled' : 'disabled' );

		WP_Functions_Functions::wp_die( 1 );
	}

	/** @see wp_ajax_update_welcome_panel() */
	public static function wp_ajax_update_welcome_panel( &$wp_request_post ) {
		check_ajax_referer( 'welcome-panel-nonce', 'welcomepanelnonce' );

		if ( ! WP_Capabilities_Functions::current_user_can( 'edit_theme_options' ) ) {
			WP_Functions_Functions::wp_die( -1 );
		}

		WP_User_Functions::update_user_meta( WP_User_Functions::get_current_user_id(), 'show_welcome_panel', empty( $wp_request_post['visible'] ) ? 0 : 1 );

		WP_Functions_Functions::wp_die( 1 );
	}

	/** @see wp_ajax_wp_link_ajax() */
	public static function wp_ajax_wp_link_ajax( &$wp_request_post ) {
		check_ajax_referer( 'internal-linking', '_ajax_linking_nonce' );

		$args = array();

		if ( isset( $wp_request_post['search'] ) ) {
			$args['s'] = WP_Formatting_Functions::wp_unslash( $wp_request_post['search'] );
		}

		if ( isset( $wp_request_post['term'] ) ) {
			$args['s'] = WP_Formatting_Functions::wp_unslash( $wp_request_post['term'] );
		}

		$args['pagenum'] = ! empty( $wp_request_post['page'] ) ? WP_Load_Functions::absint( $wp_request_post['page'] ) : 1;

		if ( ! class_exists( '_WP_Editors', false ) ) {
			class_exists( '_WP_Editors' );
		}

		$results = _WP_Editors::wp_link_query( $args );

		if ( ! isset( $results ) ) {
			WP_Functions_Functions::wp_die( 0 );
		}

		echo WP_Functions_Functions::wp_json_encode( $results );
		echo "\n";

		WP_Functions_Functions::wp_die();
	}

	/** @see wp_ajax_menu_locations_save() */
	public static function wp_ajax_menu_locations_save( &$wp_request_post ) {
		if ( ! WP_Capabilities_Functions::current_user_can( 'edit_theme_options' ) ) {
			WP_Functions_Functions::wp_die( -1 );
		}

		check_ajax_referer( 'add-menu_item', 'menu-settings-column-nonce' );

		if ( ! isset( $wp_request_post['menu-locations'] ) ) {
			WP_Functions_Functions::wp_die( 0 );
		}

		WP_Theme_Functions::set_theme_mod( 'nav_menu_locations', array_map( 'absint', $wp_request_post['menu-locations'] ) );
		WP_Functions_Functions::wp_die( 1 );
	}

	/** @see wp_ajax_meta_box_order() */
	public static function wp_ajax_meta_box_order( &$wp_request_post ) {
		check_ajax_referer( 'meta-box-order' );
		$order        = isset( $wp_request_post['order'] ) ? (array) $wp_request_post['order'] : false;
		$page_columns = $wp_request_post['page_columns'] ?? 'auto';

		if ( 'auto' !== $page_columns ) {
			$page_columns = (int) $page_columns;
		}

		$page = $wp_request_post['page'] ?? '';

		if ( WP_Formatting_Functions::sanitize_key( $page ) !== $page ) {
			WP_Functions_Functions::wp_die( 0 );
		}

		$user = wp_get_current_user();
		if ( ! $user ) {
			WP_Functions_Functions::wp_die( -1 );
		}

		if ( $order ) {
			WP_User_Functions::update_user_meta( $user->ID, "meta-box-order_$page", $order );
		}

		if ( $page_columns ) {
			WP_User_Functions::update_user_meta( $user->ID, "screen_layout_$page", $page_columns );
		}

		WP_Functions_Functions::wp_send_json_success();
	}

	/** @see wp_ajax_get_permalink() */
	public static function wp_ajax_get_permalink( &$wp_request_post ) {
		check_ajax_referer( 'getpermalink', 'getpermalinknonce' );
		$post_id = isset( $wp_request_post['post_id'] ) ? (int) $wp_request_post['post_id'] : 0;
		if ( ! $post_id ) {
			// Bypass call to get_preview_post_link() for unspecified post ID.
			WP_Functions_Functions::wp_die( '' );
		}
		if ( ! WP_Capabilities_Functions::current_user_can( 'edit_post', $post_id ) ) {
			WP_Functions_Functions::wp_die( -1 );
		}
		WP_Functions_Functions::wp_die( WP_Link_Template_Functions::get_preview_post_link( $post_id ) );
	}

	/** @see wp_ajax_sample_permalink() */
	public static function wp_ajax_sample_permalink( &$wp_request_post ) {
		check_ajax_referer( 'samplepermalink', 'samplepermalinknonce' );
		$post_id = isset( $wp_request_post['post_id'] ) ? (int) $wp_request_post['post_id'] : 0;
		if ( ! $post_id ) {
			// Bypass call to get_sample_permalink_html() for unspecified post ID.
			WP_Functions_Functions::wp_die( '' );
		}
		if ( ! WP_Capabilities_Functions::current_user_can( 'edit_post', $post_id ) ) {
			WP_Functions_Functions::wp_die( -1 );
		}
		$title = $wp_request_post['new_title'] ?? '';
		$slug  = $wp_request_post['new_slug'] ?? null;
		WP_Functions_Functions::wp_die( WP_Admin_Post_Functions::get_sample_permalink_html( $post_id, $title, $slug ) );
	}

	/** @see wp_ajax_inline_save() */
	public static function wp_ajax_inline_save( &$mode, &$wp_request_post ) {
		check_ajax_referer( 'inlineeditnonce', '_inline_edit' );

		if ( ! isset( $wp_request_post['post_ID'] ) || ! (int) $wp_request_post['post_ID'] ) {
			WP_Functions_Functions::wp_die();
		}

		$post_id = (int) $wp_request_post['post_ID'];

		if ( 'page' === $wp_request_post['post_type'] ) {
			if ( ! WP_Capabilities_Functions::current_user_can( 'edit_page', $post_id ) ) {
				WP_Functions_Functions::wp_die( __( 'Sorry, you are not allowed to edit this page.' ) );
			}
		} else {
			if ( ! WP_Capabilities_Functions::current_user_can( 'edit_post', $post_id ) ) {
				WP_Functions_Functions::wp_die( __( 'Sorry, you are not allowed to edit this post.' ) );
			}
		}

		$last = WP_Admin_Post_Functions::wp_check_post_lock( $post_id );

		if ( $last ) {
			$last_user      = get_userdata( $last );
			$last_user_name = $last_user ? $last_user->display_name : __( 'Someone' );

			/* translators: %s: User's display name. */
			$msg_template = __( 'Saving is disabled: %s is currently editing this post.' );

			if ( 'page' === $wp_request_post['post_type'] ) {
				/* translators: %s: User's display name. */
				$msg_template = __( 'Saving is disabled: %s is currently editing this page.' );
			}

			printf( $msg_template, WP_Formatting_Functions::esc_html( $last_user_name ) );
			WP_Functions_Functions::wp_die();
		}

		$data = &$wp_request_post;

		$post = \get_post( $post_id, ARRAY_A );
		if ( ! $post ) {
			WP_Functions_Functions::wp_die();
		}

		// Since it's coming from the database.
		$post = WP_Formatting_Functions::wp_slash( $post );

		$data['content'] = $post['post_content'];
		$data['excerpt'] = $post['post_excerpt'];

		// Rename.
		$data['user_ID'] = WP_User_Functions::get_current_user_id();

		if ( isset( $data['post_parent'] ) ) {
			$data['parent_id'] = $data['post_parent'];
		}

		// Status.
		if ( isset( $data['keep_private'] ) && 'private' === $data['keep_private'] ) {
			$data['visibility']  = 'private';
			$data['post_status'] = 'private';
		} elseif ( isset( $data['_status'] ) ) {
			$data['post_status'] = $data['_status'];
		}

		if ( empty( $data['comment_status'] ) ) {
			$data['comment_status'] = 'closed';
		}

		if ( empty( $data['ping_status'] ) ) {
			$data['ping_status'] = 'closed';
		}

		// Exclude terms from taxonomies that are not supposed to appear in Quick Edit.
		if ( ! empty( $data['tax_input'] ) ) {
			foreach ( $data['tax_input'] as $taxonomy => $terms ) {
				$tax_object = WP_Taxonomy_Functions::get_taxonomy( $taxonomy );
				/** This filter is documented in wp-admin/includes/class-wp-posts-list-table.php */
				if ( ! apply_filters( 'quick_edit_show_taxonomy', $tax_object->show_in_quick_edit, $taxonomy, $post['post_type'] ) ) {
					unset( $data['tax_input'][ $taxonomy ] );
				}
			}
		}

		// Hack: wp_unique_post_slug() doesn't work for drafts, so we will fake that our post is published.
		if ( ! empty( $data['post_name'] ) && in_array( $post['post_status'], array( 'draft', 'pending' ), true ) ) {
			$post['post_status'] = 'publish';
			$data['post_name']   = \wp_unique_post_slug( $data['post_name'], $post['ID'], $post['post_status'], $post['post_type'], $post['post_parent'] );
		}

		// Update the post.
		WP_Admin_Post_Functions::edit_post();

		$wp_list_table = WP_Admin_List_Table_Functions::_get_list_table( 'WP_Posts_List_Table', array( 'screen' => $wp_request_post['screen'] ) );

		$mode = 'excerpt' === $wp_request_post['post_view'] ? 'excerpt' : 'list';

		$level = 0;
		if ( WP_Post_Functions::is_post_type_hierarchical( $wp_list_table->screen->post_type ) ) {
			$request_post = array( \get_post( $wp_request_post['post_ID'] ) );
			$parent       = $request_post[0]->post_parent;

			while ( $parent > 0 ) {
				$parent_post = \get_post( $parent );
				$parent      = $parent_post->post_parent;
				++$level;
			}
		}

		$wp_list_table->display_rows( array( \get_post( $wp_request_post['post_ID'] ) ), $level );

		WP_Functions_Functions::wp_die();
	}

	/** @see wp_ajax_inline_save_tax() */
	public static function wp_ajax_inline_save_tax( &$wp_request_post ) {
		check_ajax_referer( 'taxinlineeditnonce', '_inline_edit' );

		$taxonomy        = WP_Formatting_Functions::sanitize_key( $wp_request_post['taxonomy'] );
		$taxonomy_object = WP_Taxonomy_Functions::get_taxonomy( $taxonomy );

		if ( ! $taxonomy_object ) {
			WP_Functions_Functions::wp_die( 0 );
		}

		if ( ! isset( $wp_request_post['tax_ID'] ) || ! (int) $wp_request_post['tax_ID'] ) {
			WP_Functions_Functions::wp_die( -1 );
		}

		$id = (int) $wp_request_post['tax_ID'];

		if ( ! WP_Capabilities_Functions::current_user_can( 'edit_term', $id ) ) {
			WP_Functions_Functions::wp_die( -1 );
		}

		$wp_list_table = WP_Admin_List_Table_Functions::_get_list_table( 'WP_Terms_List_Table', array( 'screen' => 'edit-' . $taxonomy ) );

		$tag                  = WP_Taxonomy_Functions::get_term( $id, $taxonomy );
		$wp_request_post['description'] = $tag->description;

		$updated = WP_Taxonomy_Functions::wp_update_term( $id, $taxonomy, $wp_request_post );

		if ( $updated && ! WP_Load_Functions::is_wp_error( $updated ) ) {
			$tag = WP_Taxonomy_Functions::get_term( $updated['term_id'], $taxonomy );
			if ( ! $tag || WP_Load_Functions::is_wp_error( $tag ) ) {
				if ( WP_Load_Functions::is_wp_error( $tag ) && $tag->get_error_message() ) {
					WP_Functions_Functions::wp_die( $tag->get_error_message() );
				}
				WP_Functions_Functions::wp_die( __( 'Item not updated.' ) );
			}
		} else {
			if ( WP_Load_Functions::is_wp_error( $updated ) && $updated->get_error_message() ) {
				WP_Functions_Functions::wp_die( $updated->get_error_message() );
			}
			WP_Functions_Functions::wp_die( __( 'Item not updated.' ) );
		}

		$level  = 0;
		$parent = $tag->parent;

		while ( $parent > 0 ) {
			$parent_tag = WP_Taxonomy_Functions::get_term( $parent, $taxonomy );
			$parent     = $parent_tag->parent;
			++$level;
		}

		$wp_list_table->single_row( $tag, $level );
		WP_Functions_Functions::wp_die();
	}

	/** @see wp_ajax_find_posts() */
	public static function wp_ajax_find_posts( &$wp_request_post ) {
		check_ajax_referer( 'find-posts' );

		$post_types = \get_post_types( array( 'public' => true ), 'objects' );
		unset( $post_types['attachment'] );

		$args = array(
			'post_type'      => array_keys( $post_types ),
			'post_status'    => 'any',
			'posts_per_page' => 50,
		);

		$search = WP_Formatting_Functions::wp_unslash( $wp_request_post['ps'] );

		if ( '' !== $search ) {
			$args['s'] = $search;
		}

		$posts = WP_Post_Functions::get_posts( $args );

		if ( ! $posts ) {
			WP_Functions_Functions::wp_send_json_error( __( 'No items found.' ) );
		}

		$html      = '<table class="widefat"><thead><tr><th class="found-radio"><br /></th><th>' . __( 'Title' ) . '</th><th class="no-break">' . __( 'Type' ) . '</th><th class="no-break">' . __( 'Date' ) . '</th><th class="no-break">' . __( 'Status' ) . '</th></tr></thead><tbody>';
		$alternate = '';
		foreach ( $posts as $post ) {
			$title     = trim( $post->post_title ) ? $post->post_title : __( '(no title)' );
			$alternate = ( 'alternate' === $alternate ) ? '' : 'alternate';

			switch ( $post->post_status ) {
				case 'publish':
				case 'private':
					$stat = __( 'Published' );
					break;
				case 'future':
					$stat = __( 'Scheduled' );
					break;
				case 'pending':
					$stat = __( 'Pending Review' );
					break;
				case 'draft':
					$stat = __( 'Draft' );
					break;
			}

			if ( '0000-00-00 00:00:00' === $post->post_date ) {
				$time = '';
			} else {
				/* translators: Date format in table columns, see https://www.php.net/manual/datetime.format.php */
				$time = WP_Functions_Functions::mysql2date( __( 'Y/m/d' ), $post->post_date );
			}

			$html .= '<tr class="' . trim( 'found-posts ' . $alternate ) . '"><td class="found-radio"><input type="radio" id="found-' . $post->ID . '" name="found_post_id" value="' . WP_Formatting_Functions::esc_attr( $post->ID ) . '"></td>';
			$html .= '<td><label for="found-' . $post->ID . '">' . WP_Formatting_Functions::esc_html( $title ) . '</label></td><td class="no-break">' . WP_Formatting_Functions::esc_html( $post_types[ $post->post_type ]->labels->singular_name ) . '</td><td class="no-break">' . WP_Formatting_Functions::esc_html( $time ) . '</td><td class="no-break">' . WP_Formatting_Functions::esc_html( $stat ) . ' </td></tr>' . "\n\n";
		}

		$html .= '</tbody></table>';

		WP_Functions_Functions::wp_send_json_success( $html );
	}

	/** @see wp_ajax_widgets_order() */
	public static function wp_ajax_widgets_order( &$wp_request_post ) {
		check_ajax_referer( 'save-sidebar-widgets', 'savewidgets' );

		if ( ! WP_Capabilities_Functions::current_user_can( 'edit_theme_options' ) ) {
			WP_Functions_Functions::wp_die( -1 );
		}

		unset( $wp_request_post['savewidgets'], $wp_request_post['action'] );

		// Save widgets order for all sidebars.
		if ( is_array( $wp_request_post['sidebars'] ) ) {
			$sidebars = array();

			foreach ( WP_Formatting_Functions::wp_unslash( $wp_request_post['sidebars'] ) as $key => $val ) {
				$sidebar = array();

				if ( ! empty( $val ) ) {
					$val = explode( ',', $val );

					foreach ( $val as $k => $v ) {
						if ( ! str_contains( $v, 'widget-' ) ) {
							continue;
						}

						$sidebar[ $k ] = substr( $v, strpos( $v, '_' ) + 1 );
					}
				}
				$sidebars[ $key ] = $sidebar;
			}

			WP_Widgets_Functions::wp_set_sidebars_widgets( $sidebars );
			WP_Functions_Functions::wp_die( 1 );
		}

		WP_Functions_Functions::wp_die( -1 );
	}

	/** @see wp_ajax_save_widget() */
	public static function wp_ajax_save_widget( &$wp_registered_widgets, &$wp_registered_widget_controls, &$wp_registered_widget_updates, &$wp_request_post ) {
		check_ajax_referer( 'save-sidebar-widgets', 'savewidgets' );

		if ( ! WP_Capabilities_Functions::current_user_can( 'edit_theme_options' ) || ! isset( $wp_request_post['id_base'] ) ) {
			WP_Functions_Functions::wp_die( -1 );
		}

		unset( $wp_request_post['savewidgets'], $wp_request_post['action'] );

		/**
		 * Fires early when editing the widgets displayed in sidebars.
		 *
		 * @since 2.8.0
		 */
		do_action( 'load-widgets.php' ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores

		/**
		 * Fires early when editing the widgets displayed in sidebars.
		 *
		 * @since 2.8.0
		 */
		do_action( 'widgets.php' ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores

		/** This action is documented in wp-admin/widgets-form.php */
		do_action( 'sidebar_admin_setup' );

		$id_base      = WP_Formatting_Functions::wp_unslash( $wp_request_post['id_base'] );
		$widget_id    = WP_Formatting_Functions::wp_unslash( $wp_request_post['widget-id'] );
		$sidebar_id   = $wp_request_post['sidebar'];
		$multi_number = ! empty( $wp_request_post['multi_number'] ) ? (int) $wp_request_post['multi_number'] : 0;
		$settings     = isset( $wp_request_post[ 'widget-' . $id_base ] ) && is_array( $wp_request_post[ 'widget-' . $id_base ] ) ? $wp_request_post[ 'widget-' . $id_base ] : false;
		$error        = '<p>' . __( 'An error has occurred. Please reload the page and try again.' ) . '</p>';

		$sidebars = WP_Widgets_Functions::wp_get_sidebars_widgets();
		$sidebar  = $sidebars[ $sidebar_id ] ?? array();

		// Delete.
		if ( isset( $wp_request_post['delete_widget'] ) && $wp_request_post['delete_widget'] ) {

			if ( ! isset( $wp_registered_widgets[ $widget_id ] ) ) {
				WP_Functions_Functions::wp_die( $error );
			}

			$sidebar = array_diff( $sidebar, array( $widget_id ) );
			$wp_request_post   = array(
				'sidebar'            => $sidebar_id,
				'widget-' . $id_base => array(),
				'the-widget-id'      => $widget_id,
				'delete_widget'      => '1',
			);

			/** This action is documented in wp-admin/widgets-form.php */
			do_action( 'delete_widget', $widget_id, $sidebar_id, $id_base );

		} elseif ( $settings && preg_match( '/__i__|%i%/', key( $settings ) ) ) {
			if ( ! $multi_number ) {
				WP_Functions_Functions::wp_die( $error );
			}

			$wp_request_post[ 'widget-' . $id_base ] = array( $multi_number => reset( $settings ) );
			$widget_id                     = $id_base . '-' . $multi_number;
			$sidebar[]                     = $widget_id;
		}
		$wp_request_post['widget-id'] = $sidebar;

		foreach ( (array) $wp_registered_widget_updates as $name => $control ) {

			if ( $name === $id_base ) {
				if ( ! is_callable( $control['callback'] ) ) {
					continue;
				}

				ob_start();
					call_user_func_array( $control['callback'], $control['params'] );
				ob_end_clean();
				break;
			}
		}

		if ( isset( $wp_request_post['delete_widget'] ) && $wp_request_post['delete_widget'] ) {
			$sidebars[ $sidebar_id ] = $sidebar;
			WP_Widgets_Functions::wp_set_sidebars_widgets( $sidebars );
			echo "deleted:$widget_id";
			WP_Functions_Functions::wp_die();
		}

		if ( ! empty( $wp_request_post['add_new'] ) ) {
			WP_Functions_Functions::wp_die();
		}

		$form = $wp_registered_widget_controls[ $widget_id ];
		if ( $form ) {
			call_user_func_array( $form['callback'], $form['params'] );
		}

		WP_Functions_Functions::wp_die();
	}

	/** @see wp_ajax_update_widget() */
	public static function wp_ajax_update_widget( &$wp_customize ) {
		$wp_customize->widgets->wp_ajax_update_widget();
	}

	/** @see wp_ajax_delete_inactive_widgets() */
	public static function wp_ajax_delete_inactive_widgets( &$wp_request_post ) {
		check_ajax_referer( 'remove-inactive-widgets', 'removeinactivewidgets' );

		if ( ! WP_Capabilities_Functions::current_user_can( 'edit_theme_options' ) ) {
			WP_Functions_Functions::wp_die( -1 );
		}

		unset( $wp_request_post['removeinactivewidgets'], $wp_request_post['action'] );
		/** This action is documented in wp-admin/includes/ajax-actions.php */
		do_action( 'load-widgets.php' ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores
		/** This action is documented in wp-admin/includes/ajax-actions.php */
		do_action( 'widgets.php' ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores
		/** This action is documented in wp-admin/widgets-form.php */
		do_action( 'sidebar_admin_setup' );

		$sidebars_widgets = WP_Widgets_Functions::wp_get_sidebars_widgets();

		foreach ( $sidebars_widgets['wp_inactive_widgets'] as $key => $widget_id ) {
			$pieces       = explode( '-', $widget_id );
			$multi_number = array_pop( $pieces );
			$id_base      = implode( '-', $pieces );
			$widget       = WP_Option_Functions::get_option( 'widget_' . $id_base );
			unset( $widget[ $multi_number ] );
			WP_Option_Functions::update_option( 'widget_' . $id_base, $widget );
			unset( $sidebars_widgets['wp_inactive_widgets'][ $key ] );
		}

		WP_Widgets_Functions::wp_set_sidebars_widgets( $sidebars_widgets );

		WP_Functions_Functions::wp_die();
	}

	/** @see wp_ajax_media_create_image_subsizes() */
	public static function wp_ajax_media_create_image_subsizes( &$wp_request_post ) {
		check_ajax_referer( 'media-form' );

		if ( ! WP_Capabilities_Functions::current_user_can( 'upload_files' ) ) {
			WP_Functions_Functions::wp_send_json_error( array( 'message' => __( 'Sorry, you are not allowed to upload files.' ) ) );
		}

		if ( empty( $wp_request_post['attachment_id'] ) ) {
			WP_Functions_Functions::wp_send_json_error( array( 'message' => __( 'Upload failed. Please reload and try again.' ) ) );
		}

		$attachment_id = (int) $wp_request_post['attachment_id'];

		if ( ! empty( $wp_request_post['_wp_upload_failed_cleanup'] ) ) {
			// Upload failed. Cleanup.
			if ( WP_Post_Functions::wp_attachment_is_image( $attachment_id ) && WP_Capabilities_Functions::current_user_can( 'delete_post', $attachment_id ) ) {
				$attachment = \get_post( $attachment_id );

				// Created at most 10 min ago.
				if ( $attachment && ( time() - strtotime( $attachment->post_date_gmt ) < 600 ) ) {
					\wp_delete_attachment( $attachment_id, true );
					WP_Functions_Functions::wp_send_json_success();
				}
			}
		}

		/*
		 * Set a custom header with the attachment_id.
		 * Used by the browser/client to resume creating image sub-sizes after a PHP fatal error.
		 */
		if ( ! headers_sent() ) {
			header( 'X-WP-Upload-Attachment-ID: ' . $attachment_id );
		}

		/*
		 * This can still be pretty slow and cause timeout or out of memory errors.
		 * The js that handles the response would need to also handle HTTP 500 errors.
		 */
		WP_Admin_Image_Functions::wp_update_image_subsizes( $attachment_id );

		if ( ! empty( $wp_request_post['_legacy_support'] ) ) {
			// The old (inline) uploader. Only needs the attachment_id.
			$response = array( 'id' => $attachment_id );
		} else {
			// Media modal and Media Library grid view.
			$response = WP_Media_Functions::wp_prepare_attachment_for_js( $attachment_id );

			if ( ! $response ) {
				WP_Functions_Functions::wp_send_json_error( array( 'message' => __( 'Upload failed.' ) ) );
			}
		}

		// At this point the image has been uploaded successfully.
		WP_Functions_Functions::wp_send_json_success( $response );
	}

	/** @see wp_ajax_upload_attachment() */
	public static function wp_ajax_upload_attachment( &$request_files, &$request_parameters ) {
		check_ajax_referer( 'media-form' );
		/*
		 * This function does not use wp_send_json_success() / wp_send_json_error()
		 * as the html4 Plupload handler requires a text/html Content-Type for older IE.
		 * See https://core.trac.wordpress.org/ticket/31037
		 */

		if ( ! WP_Capabilities_Functions::current_user_can( 'upload_files' ) ) {
			echo WP_Functions_Functions::wp_json_encode(
				array(
					'success' => false,
					'data'    => array(
						'message'  => __( 'Sorry, you are not allowed to upload files.' ),
						'filename' => WP_Formatting_Functions::esc_html( $request_files['async-upload']['name'] ),
					),
				)
			);

			WP_Functions_Functions::wp_die();
		}

		if ( isset( $request_parameters['post_id'] ) ) {
			$post_id = $request_parameters['post_id'];

			if ( ! WP_Capabilities_Functions::current_user_can( 'edit_post', $post_id ) ) {
				echo WP_Functions_Functions::wp_json_encode(
					array(
						'success' => false,
						'data'    => array(
							'message'  => __( 'Sorry, you are not allowed to attach files to this post.' ),
							'filename' => WP_Formatting_Functions::esc_html( $request_files['async-upload']['name'] ),
						),
					)
				);

				WP_Functions_Functions::wp_die();
			}
		} else {
			$post_id = null;
		}

		$post_data = ! empty( $request_parameters['post_data'] ) ? WP_Admin_Post_Functions::_wp_get_allowed_postdata( WP_Admin_Post_Functions::_wp_translate_postdata( false, (array) $request_parameters['post_data'] ) ) : array();

		if ( WP_Load_Functions::is_wp_error( $post_data ) ) {
			WP_Functions_Functions::wp_die( $post_data->get_error_message() );
		}

		// If the context is custom header or background, make sure the uploaded file is an image.
		if ( isset( $post_data['context'] ) && in_array( $post_data['context'], array( 'custom-header', 'custom-background' ), true ) ) {
			$wp_filetype = WP_Functions_Functions::wp_check_filetype_and_ext( $request_files['async-upload']['tmp_name'], $request_files['async-upload']['name'] );

			if ( ! WP_Post_Functions::wp_match_mime_types( 'image', $wp_filetype['type'] ) ) {
				echo WP_Functions_Functions::wp_json_encode(
					array(
						'success' => false,
						'data'    => array(
							'message'  => __( 'The uploaded file is not a valid image. Please try again.' ),
							'filename' => WP_Formatting_Functions::esc_html( $request_files['async-upload']['name'] ),
						),
					)
				);

				WP_Functions_Functions::wp_die();
			}
		}

		$attachment_id = WP_Admin_Media_Functions::media_handle_upload( 'async-upload', $post_id, $post_data );

		if ( WP_Load_Functions::is_wp_error( $attachment_id ) ) {
			echo WP_Functions_Functions::wp_json_encode(
				array(
					'success' => false,
					'data'    => array(
						'message'  => $attachment_id->get_error_message(),
						'filename' => WP_Formatting_Functions::esc_html( $request_files['async-upload']['name'] ),
					),
				)
			);

			WP_Functions_Functions::wp_die();
		}

		if ( isset( $post_data['context'] ) && isset( $post_data['theme'] ) ) {
			if ( 'custom-background' === $post_data['context'] ) {
				WP_Post_Functions::update_post_meta( $attachment_id, '_wp_attachment_is_custom_background', $post_data['theme'] );
			}

			if ( 'custom-header' === $post_data['context'] ) {
				WP_Post_Functions::update_post_meta( $attachment_id, '_wp_attachment_is_custom_header', $post_data['theme'] );
			}
		}

		$attachment = WP_Media_Functions::wp_prepare_attachment_for_js( $attachment_id );
		if ( ! $attachment ) {
			WP_Functions_Functions::wp_die();
		}

		echo WP_Functions_Functions::wp_json_encode(
			array(
				'success' => true,
				'data'    => $attachment,
			)
		);

		WP_Functions_Functions::wp_die();
	}

	/** @see wp_ajax_set_post_thumbnail() */
	public static function wp_ajax_set_post_thumbnail( &$request_parameters, &$wp_request_post ) {
		$json = ! empty( $request_parameters['json'] ); // New-style request.

		$post_id = (int) $wp_request_post['post_id'];
		if ( ! WP_Capabilities_Functions::current_user_can( 'edit_post', $post_id ) ) {
			WP_Functions_Functions::wp_die( -1 );
		}

		$thumbnail_id = (int) $wp_request_post['thumbnail_id'];

		if ( $json ) {
			check_ajax_referer( "update-post_$post_id" );
		} else {
			check_ajax_referer( "set_post_thumbnail-$post_id" );
		}

		if ( -1 === $thumbnail_id ) {
			if ( WP_Post_Functions::delete_post_thumbnail( $post_id ) ) {
				$return = WP_Admin_Post_Functions::_wp_post_thumbnail_html( null, $post_id );
				$json ? WP_Functions_Functions::wp_send_json_success( $return ) : WP_Functions_Functions::wp_die( $return );
			} else {
				WP_Functions_Functions::wp_die( 0 );
			}
		}

		if ( WP_Post_Functions::set_post_thumbnail( $post_id, $thumbnail_id ) ) {
			$return = WP_Admin_Post_Functions::_wp_post_thumbnail_html( $thumbnail_id, $post_id );
			$json ? WP_Functions_Functions::wp_send_json_success( $return ) : WP_Functions_Functions::wp_die( $return );
		}

		WP_Functions_Functions::wp_die( 0 );
	}

	/** @see wp_ajax_get_post_thumbnail_html() */
	public static function wp_ajax_get_post_thumbnail_html( &$wp_request_post ) {
		$post_id = (int) $wp_request_post['post_id'];

		check_ajax_referer( "update-post_$post_id" );

		if ( ! WP_Capabilities_Functions::current_user_can( 'edit_post', $post_id ) ) {
			WP_Functions_Functions::wp_die( -1 );
		}

		$thumbnail_id = (int) $wp_request_post['thumbnail_id'];

		// For backward compatibility, -1 refers to no featured image.
		if ( -1 === $thumbnail_id ) {
			$thumbnail_id = null;
		}

		$return = WP_Admin_Post_Functions::_wp_post_thumbnail_html( $thumbnail_id, $post_id );
		WP_Functions_Functions::wp_send_json_success( $return );
	}

	/** @see wp_ajax_set_attachment_thumbnail() */
	public static function wp_ajax_set_attachment_thumbnail( &$wp_request_post ) {
		if ( empty( $wp_request_post['urls'] ) || ! is_array( $wp_request_post['urls'] ) ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		$thumbnail_id = (int) $wp_request_post['thumbnail_id'];
		if ( empty( $thumbnail_id ) ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		if ( false === check_ajax_referer( 'set-attachment-thumbnail', '_ajax_nonce', false ) ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		$post_ids = array();
		// For each URL, try to find its corresponding post ID.
		foreach ( $wp_request_post['urls'] as $url ) {
			$post_id = WP_Media_Functions::attachment_url_to_postid( $url );
			if ( ! empty( $post_id ) ) {
				$post_ids[] = $post_id;
			}
		}

		if ( empty( $post_ids ) ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		$success = 0;
		// For each found attachment, set its thumbnail.
		foreach ( $post_ids as $post_id ) {
			if ( ! WP_Capabilities_Functions::current_user_can( 'edit_post', $post_id ) ) {
				continue;
			}

			if ( WP_Post_Functions::set_post_thumbnail( $post_id, $thumbnail_id ) ) {
				++$success;
			}
		}

		if ( 0 === $success ) {
			WP_Functions_Functions::wp_send_json_error();
		} else {
			WP_Functions_Functions::wp_send_json_success();
		}

		WP_Functions_Functions::wp_send_json_error();
	}

	/** @see wp_ajax_date_format() */
	public static function wp_ajax_date_format( &$wp_request_post ) {
		WP_Functions_Functions::wp_die( WP_Functions_Functions::date_i18n( WP_Formatting_Functions::sanitize_option( 'date_format', WP_Formatting_Functions::wp_unslash( $wp_request_post['date'] ) ) ) );
	}

	/** @see wp_ajax_time_format() */
	public static function wp_ajax_time_format( &$wp_request_post ) {
		WP_Functions_Functions::wp_die( WP_Functions_Functions::date_i18n( WP_Formatting_Functions::sanitize_option( 'time_format', WP_Formatting_Functions::wp_unslash( $wp_request_post['date'] ) ) ) );
	}

	/** @see wp_ajax_wp_fullscreen_save_post() */
	public static function wp_ajax_wp_fullscreen_save_post( &$wp_request_post ) {
		$post_id = isset( $wp_request_post['post_ID'] ) ? (int) $wp_request_post['post_ID'] : 0;

		$post = null;

		if ( $post_id ) {
			$post = \get_post( $post_id );
		}

		check_ajax_referer( 'update-post_' . $post_id, '_wpnonce' );

		$post_id = WP_Admin_Post_Functions::edit_post();

		if ( WP_Load_Functions::is_wp_error( $post_id ) ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		if ( $post ) {
			$last_date = WP_Functions_Functions::mysql2date( __( 'F j, Y' ), $post->post_modified );
			$last_time = WP_Functions_Functions::mysql2date( __( 'g:i a' ), $post->post_modified );
		} else {
			$last_date = WP_Functions_Functions::date_i18n( __( 'F j, Y' ) );
			$last_time = WP_Functions_Functions::date_i18n( __( 'g:i a' ) );
		}

		$last_id = WP_Post_Functions::get_post_meta( $post_id, '_edit_last', true );
		if ( $last_id ) {
			$last_user = get_userdata( $last_id );
			/* translators: 1: User's display name, 2: Date of last edit, 3: Time of last edit. */
			$last_edited = sprintf( __( 'Last edited by %1$s on %2$s at %3$s' ), WP_Formatting_Functions::esc_html( $last_user->display_name ), $last_date, $last_time );
		} else {
			/* translators: 1: Date of last edit, 2: Time of last edit. */
			$last_edited = sprintf( __( 'Last edited on %1$s at %2$s' ), $last_date, $last_time );
		}

		WP_Functions_Functions::wp_send_json_success( array( 'last_edited' => $last_edited ) );
	}

	/** @see wp_ajax_wp_remove_post_lock() */
	public static function wp_ajax_wp_remove_post_lock( &$wp_request_post ) {
		if ( empty( $wp_request_post['post_ID'] ) || empty( $wp_request_post['active_post_lock'] ) ) {
			WP_Functions_Functions::wp_die( 0 );
		}

		$post_id = (int) $wp_request_post['post_ID'];
		$post    = \get_post( $post_id );

		if ( ! $post ) {
			WP_Functions_Functions::wp_die( 0 );
		}

		check_ajax_referer( 'update-post_' . $post_id );

		if ( ! WP_Capabilities_Functions::current_user_can( 'edit_post', $post_id ) ) {
			WP_Functions_Functions::wp_die( -1 );
		}

		$active_lock = array_map( 'absint', explode( ':', $wp_request_post['active_post_lock'] ) );

		if ( WP_User_Functions::get_current_user_id() !== $active_lock[1] ) {
			WP_Functions_Functions::wp_die( 0 );
		}

		/**
		 * Filters the post lock window duration.
		 *
		 * @since 3.3.0
		 *
		 * @param int $interval The interval in seconds the post lock duration
		 *                      should last, plus 5 seconds. Default 150.
		 */
		$new_lock = ( time() - apply_filters( 'wp_check_post_lock_window', 150 ) + 5 ) . ':' . $active_lock[1];
		WP_Post_Functions::update_post_meta( $post_id, '_edit_lock', $new_lock, implode( ':', $active_lock ) );
		WP_Functions_Functions::wp_die( 1 );
	}

	/** @see wp_ajax_dismiss_wp_pointer() */
	public static function wp_ajax_dismiss_wp_pointer( &$wp_request_post ) {
		$pointer = $wp_request_post['pointer'];

		if ( WP_Formatting_Functions::sanitize_key( $pointer ) !== $pointer ) {
			WP_Functions_Functions::wp_die( 0 );
		}

		//  check_ajax_referer( 'dismiss-pointer_' . $pointer );

		$dismissed = array_filter( explode( ',', (string) WP_User_Functions::get_user_meta( WP_User_Functions::get_current_user_id(), 'dismissed_wp_pointers', true ) ) );

		if ( in_array( $pointer, $dismissed, true ) ) {
			WP_Functions_Functions::wp_die( 0 );
		}

		$dismissed[] = $pointer;
		$dismissed   = implode( ',', $dismissed );

		WP_User_Functions::update_user_meta( WP_User_Functions::get_current_user_id(), 'dismissed_wp_pointers', $dismissed );
		WP_Functions_Functions::wp_die( 1 );
	}

	/** @see wp_ajax_get_attachment() */
	public static function wp_ajax_get_attachment( &$request_parameters ) {
		if ( ! isset( $request_parameters['id'] ) ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		$id = WP_Load_Functions::absint( $request_parameters['id'] );
		if ( ! $id ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		$post = \get_post( $id );
		if ( ! $post ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		if ( 'attachment' !== $post->post_type ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		if ( ! WP_Capabilities_Functions::current_user_can( 'upload_files' ) ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		$attachment = WP_Media_Functions::wp_prepare_attachment_for_js( $id );
		if ( ! $attachment ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		WP_Functions_Functions::wp_send_json_success( $attachment );
	}

	/** @see wp_ajax_query_attachments() */
	public static function wp_ajax_query_attachments( &$request_parameters ) {
		if ( ! WP_Capabilities_Functions::current_user_can( 'upload_files' ) ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		$query = isset( $request_parameters['query'] ) ? (array) $request_parameters['query'] : array();
		$keys  = array(
			's',
			'order',
			'orderby',
			'posts_per_page',
			'paged',
			'post_mime_type',
			'post_parent',
			'author',
			'post__in',
			'post__not_in',
			'year',
			'monthnum',
		);

		foreach ( WP_Media_Functions::get_taxonomies_for_attachments( 'objects' ) as $taxonomy ) {
			if ( $taxonomy->query_var && isset( $query[ $taxonomy->query_var ] ) ) {
				$keys[] = $taxonomy->query_var;
			}
		}

		$query              = array_intersect_key( $query, array_flip( $keys ) );
		$query['post_type'] = 'attachment';

		if (
			MEDIA_TRASH &&
			! empty( $request_parameters['query']['post_status'] ) &&
			'trash' === $request_parameters['query']['post_status']
		) {
			$query['post_status'] = 'trash';
		} else {
			$query['post_status'] = 'inherit';
		}

		if ( WP_Capabilities_Functions::current_user_can( \get_post_type_object( 'attachment' )->cap->read_private_posts ) ) {
			$query['post_status'] .= ',private';
		}

		// Filter query clauses to include filenames.
		if ( isset( $query['s'] ) ) {
			WP_Plugin_Functions::add_filter( 'wp_allow_query_attachment_by_filename', '__return_true' );
		}

		/**
		 * Filters the arguments passed to WP_Query during an Ajax
		 * call for querying attachments.
		 *
		 * @since 3.7.0
		 *
		 * @see WP_Query::parse_query()
		 *
		 * @param array $query An array of query variables.
		 */
		$query             = apply_filters( 'ajax_query_attachments_args', $query );
		$attachments_query = new WP_Query( $query );
		WP_Post_Functions::update_post_parent_caches( $attachments_query->posts );

		$posts       = array_map( 'wp_prepare_attachment_for_js', $attachments_query->posts );
		$posts       = array_filter( $posts );
		$total_posts = $attachments_query->found_posts;

		if ( $total_posts < 1 ) {
			// Out-of-bounds, run the query again without LIMIT for total count.
			unset( $query['paged'] );

			$count_query = new WP_Query();
			$count_query->query( $query );
			$total_posts = $count_query->found_posts;
		}

		$posts_per_page = (int) $attachments_query->get( 'posts_per_page' );

		$max_pages = $posts_per_page ? (int) ceil( $total_posts / $posts_per_page ) : 0;

		header( 'X-WP-Total: ' . (int) $total_posts );
		header( 'X-WP-TotalPages: ' . $max_pages );

		WP_Functions_Functions::wp_send_json_success( $posts );
	}

	/** @see wp_ajax_save_attachment() */
	public static function wp_ajax_save_attachment( &$request_parameters ) {
		if ( ! isset( $request_parameters['id'] ) || ! isset( $request_parameters['changes'] ) ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		$id = WP_Load_Functions::absint( $request_parameters['id'] );
		if ( ! $id ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		check_ajax_referer( 'update-post_' . $id, 'nonce' );

		if ( ! WP_Capabilities_Functions::current_user_can( 'edit_post', $id ) ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		$changes = $request_parameters['changes'];
		$post    = \get_post( $id, ARRAY_A );
		if ( ! $post ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		if ( 'attachment' !== $post['post_type'] ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		if ( isset( $changes['parent'] ) ) {
			$post['post_parent'] = $changes['parent'];
		}

		if ( isset( $changes['title'] ) ) {
			$post['post_title'] = $changes['title'];
		}

		if ( isset( $changes['caption'] ) ) {
			$post['post_excerpt'] = $changes['caption'];
		}

		if ( isset( $changes['description'] ) ) {
			$post['post_content'] = $changes['description'];
		}

		if ( MEDIA_TRASH && isset( $changes['status'] ) ) {
			$post['post_status'] = $changes['status'];
		}

		if ( isset( $changes['alt'] ) ) {
			$alt = WP_Formatting_Functions::wp_unslash( $changes['alt'] );
			if ( WP_Post_Functions::get_post_meta( $id, '_wp_attachment_image_alt', true ) !== $alt ) {
				$alt = WP_Formatting_Functions::wp_strip_all_tags( $alt, true );
				WP_Post_Functions::update_post_meta( $id, '_wp_attachment_image_alt', WP_Formatting_Functions::wp_slash( $alt ) );
			}
		}

		if ( WP_Post_Functions::wp_attachment_is( 'audio', $post['ID'] ) ) {
			$changed  = false;
			$id3_data = WP_Post_Functions::wp_get_attachment_metadata( $post['ID'] );

			if ( ! is_array( $id3_data ) ) {
				$changed  = true;
				$id3_data = array();
			}

			foreach ( WP_Media_Functions::wp_get_attachment_id3_keys( (object) $post, 'edit' ) as $key => $label ) {
				if ( isset( $changes[ $key ] ) ) {
					$changed          = true;
					$id3_data[ $key ] = WP_Formatting_Functions::sanitize_text_field( WP_Formatting_Functions::wp_unslash( $changes[ $key ] ) );
				}
			}

			if ( $changed ) {
				WP_Post_Functions::wp_update_attachment_metadata( $id, $id3_data );
			}
		}

		if ( MEDIA_TRASH && isset( $changes['status'] ) && 'trash' === $changes['status'] ) {
			\wp_delete_post( $id );
		} else {
			WP_Post_Functions::wp_update_post( $post );
		}

		WP_Functions_Functions::wp_send_json_success();
	}

	/** @see wp_ajax_save_attachment_compat() */
	public static function wp_ajax_save_attachment_compat( &$request_parameters ) {
		if ( ! isset( $request_parameters['id'] ) ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		$id = WP_Load_Functions::absint( $request_parameters['id'] );
		if ( ! $id ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		if ( empty( $request_parameters['attachments'] ) || empty( $request_parameters['attachments'][ $id ] ) ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		$attachment_data = $request_parameters['attachments'][ $id ];

		check_ajax_referer( 'update-post_' . $id, 'nonce' );

		if ( ! WP_Capabilities_Functions::current_user_can( 'edit_post', $id ) ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		$post = \get_post( $id, ARRAY_A );
		if ( ! $post ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		if ( 'attachment' !== $post['post_type'] ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		/** This filter is documented in wp-admin/includes/media.php */
		$post = apply_filters( 'attachment_fields_to_save', $post, $attachment_data );

		if ( isset( $post['errors'] ) ) {
			$errors = $post['errors']; // @todo return me and display me!
			unset( $post['errors'] );
		}

		WP_Post_Functions::wp_update_post( $post );

		foreach ( WP_Media_Functions::get_attachment_taxonomies( $post ) as $taxonomy ) {
			if ( isset( $attachment_data[ $taxonomy ] ) ) {
				WP_Taxonomy_Functions::wp_set_object_terms( $id, array_map( 'trim', preg_split( '/,+/', $attachment_data[ $taxonomy ] ) ), $taxonomy, false );
			}
		}

		$attachment = WP_Media_Functions::wp_prepare_attachment_for_js( $id );

		if ( ! $attachment ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		WP_Functions_Functions::wp_send_json_success( $attachment );
	}

	/** @see wp_ajax_save_attachment_order() */
	public static function wp_ajax_save_attachment_order( &$request_parameters ) {
		if ( ! isset( $request_parameters['post_id'] ) ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		$post_id = WP_Load_Functions::absint( $request_parameters['post_id'] );
		if ( ! $post_id ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		if ( empty( $request_parameters['attachments'] ) ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		check_ajax_referer( 'update-post_' . $post_id, 'nonce' );

		$attachments = $request_parameters['attachments'];

		if ( ! WP_Capabilities_Functions::current_user_can( 'edit_post', $post_id ) ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		foreach ( $attachments as $attachment_id => $menu_order ) {
			if ( ! WP_Capabilities_Functions::current_user_can( 'edit_post', $attachment_id ) ) {
				continue;
			}

			$attachment = \get_post( $attachment_id );

			if ( ! $attachment ) {
				continue;
			}

			if ( 'attachment' !== $attachment->post_type ) {
				continue;
			}

			WP_Post_Functions::wp_update_post(
				array(
					'ID'         => $attachment_id,
					'menu_order' => $menu_order,
				)
			);
		}

		WP_Functions_Functions::wp_send_json_success();
	}

	/** @see wp_ajax_send_attachment_to_editor() */
	public static function wp_ajax_send_attachment_to_editor( &$wp_request_post ) {
		check_ajax_referer( 'media-send-to-editor', 'nonce' );

		$attachment = WP_Formatting_Functions::wp_unslash( $wp_request_post['attachment'] );

		$id = (int) $attachment['id'];

		$post = \get_post( $id );
		if ( ! $post ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		if ( 'attachment' !== $post->post_type ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		if ( WP_Capabilities_Functions::current_user_can( 'edit_post', $id ) ) {
			// If this attachment is unattached, attach it. Primarily a back compat thing.
			$insert_into_post_id = (int) $wp_request_post['post_id'];

			if ( 0 === $post->post_parent && $insert_into_post_id ) {
				WP_Post_Functions::wp_update_post(
					array(
						'ID'          => $id,
						'post_parent' => $insert_into_post_id,
					)
				);
			}
		}

		$url = empty( $attachment['url'] ) ? '' : $attachment['url'];
		$rel = ( str_contains( $url, 'attachment_id' ) || WP_Link_Template_Functions::get_attachment_link( $id ) === $url );

		WP_Plugin_Functions::remove_filter( 'media_send_to_editor', 'image_media_send_to_editor' );

		if ( str_starts_with( $post->post_mime_type, 'image' ) ) {
			$align = $attachment['align'] ?? 'none';
			$size  = $attachment['image-size'] ?? 'medium';
			$alt   = $attachment['image_alt'] ?? '';

			// No whitespace-only captions.
			$caption = $attachment['post_excerpt'] ?? '';
			if ( '' === trim( $caption ) ) {
				$caption = '';
			}

			$title = ''; // We no longer insert title tags into <img> tags, as they are redundant.
			$html  = WP_Admin_Media_Functions::get_image_send_to_editor( $id, $caption, $title, $align, $url, $rel, $size, $alt );
		} elseif ( WP_Post_Functions::wp_attachment_is( 'video', $post ) || WP_Post_Functions::wp_attachment_is( 'audio', $post ) ) {
			$html = WP_Formatting_Functions::stripslashes_deep( $wp_request_post['html'] );
		} else {
			$html = $attachment['post_title'] ?? '';
			$rel  = $rel ? ' rel="attachment wp-att-' . $id . '"' : ''; // Hard-coded string, $id is already sanitized.

			if ( ! empty( $url ) ) {
				$html = '<a href="' . WP_Formatting_Functions::esc_url( $url ) . '"' . $rel . '>' . $html . '</a>';
			}
		}

		/** This filter is documented in wp-admin/includes/media.php */
		$html = apply_filters( 'media_send_to_editor', $html, $id, $attachment );

		WP_Functions_Functions::wp_send_json_success( $html );
	}

	/** @see wp_ajax_send_link_to_editor() */
	public static function wp_ajax_send_link_to_editor( &$post, &$wp_embed, &$wp_request_post ) {
		check_ajax_referer( 'media-send-to-editor', 'nonce' );

		$src = WP_Formatting_Functions::wp_unslash( $wp_request_post['src'] );
		if ( ! $src ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		if ( ! strpos( $src, '://' ) ) {
			$src = 'http://' . $src;
		}

		$src = WP_Formatting_Functions::sanitize_url( $src );
		if ( ! $src ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		$link_text = trim( WP_Formatting_Functions::wp_unslash( $wp_request_post['link_text'] ) );
		if ( ! $link_text ) {
			$link_text = WP_Formatting_Functions::wp_basename( $src );
		}

		$post = \get_post( $wp_request_post['post_id'] ?? 0 );

		// Ping WordPress for an embed.
		$check_embed = $wp_embed->run_shortcode( '[embed]' . $src . '[/embed]' );

		// Fallback that WordPress creates when no oEmbed was found.
		$fallback = $wp_embed->maybe_make_link( $src );

		if ( $check_embed !== $fallback ) {
			// TinyMCE view for [embed] will parse this.
			$html = '[embed]' . $src . '[/embed]';
		} elseif ( $link_text ) {
			$html = '<a href="' . WP_Formatting_Functions::esc_url( $src ) . '">' . $link_text . '</a>';
		} else {
			$html = '';
		}

		// Figure out what filter to run:
		$type      = 'file';
		$extension = preg_replace( '/^.+?\.([^.]+)$/', '$1', $src );
		if ( $extension ) {
			$extension_type = WP_Functions_Functions::wp_ext2type( $extension );
			if ( 'audio' === $extension_type || 'video' === $extension_type ) {
				$type = $extension_type;
			}
		}

		/** This filter is documented in wp-admin/includes/media.php */
		$html = apply_filters( "{$type}_send_to_editor_url", $html, $src, $link_text );

		WP_Functions_Functions::wp_send_json_success( $html );
	}

	/** @see wp_ajax_heartbeat() */
	public static function wp_ajax_heartbeat( &$wp_request_post ) {
		if ( empty( $wp_request_post['_nonce'] ) ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		$response    = array();
		$data        = array();
		$nonce_state = wp_verify_nonce( $wp_request_post['_nonce'], 'heartbeat-nonce' );

		// 'screen_id' is the same as $current_screen->id and the JS global 'pagenow'.
		if ( ! empty( $wp_request_post['screen_id'] ) ) {
			$screen_id = WP_Formatting_Functions::sanitize_key( $wp_request_post['screen_id'] );
		} else {
			$screen_id = 'front';
		}

		if ( ! empty( $wp_request_post['data'] ) ) {
			$data = WP_Formatting_Functions::wp_unslash( (array) $wp_request_post['data'] );
		}

		if ( 1 !== $nonce_state ) {
			/**
			 * Filters the nonces to send to the New/Edit Post screen.
			 *
			 * @since 4.3.0
			 *
			 * @param array  $response  The Heartbeat response.
			 * @param array  $data      The $_POST data sent.
			 * @param string $screen_id The screen ID.
			 */
			$response = apply_filters( 'wp_refresh_nonces', $response, $data, $screen_id );

			if ( false === $nonce_state ) {
				// User is logged in but nonces have expired.
				$response['nonces_expired'] = true;
				WP_Functions_Functions::wp_send_json( $response );
			}
		}

		if ( ! empty( $data ) ) {
			/**
			 * Filters the Heartbeat response received.
			 *
			 * @since 3.6.0
			 *
			 * @param array  $response  The Heartbeat response.
			 * @param array  $data      The $_POST data sent.
			 * @param string $screen_id The screen ID.
			 */
			$response = apply_filters( 'heartbeat_received', $response, $data, $screen_id );
		}

		/**
		 * Filters the Heartbeat response sent.
		 *
		 * @since 3.6.0
		 *
		 * @param array  $response  The Heartbeat response.
		 * @param string $screen_id The screen ID.
		 */
		$response = apply_filters( 'heartbeat_send', $response, $screen_id );

		/**
		 * Fires when Heartbeat ticks in logged-in environments.
		 *
		 * Allows the transport to be easily replaced with long-polling.
		 *
		 * @since 3.6.0
		 *
		 * @param array  $response  The Heartbeat response.
		 * @param string $screen_id The screen ID.
		 */
		do_action( 'heartbeat_tick', $response, $screen_id );

		// Send the current time according to the server.
		$response['server_time'] = time();

		WP_Functions_Functions::wp_send_json( $response );
	}

	/** @see wp_ajax_save_user_color_scheme() */
	public static function wp_ajax_save_user_color_scheme( &$_wp_admin_css_colors, &$wp_request_post ) {
		check_ajax_referer( 'save-color-scheme', 'nonce' );

		$color_scheme = WP_Formatting_Functions::sanitize_key( $wp_request_post['color_scheme'] );

		if ( ! isset( $_wp_admin_css_colors[ $color_scheme ] ) ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		$previous_color_scheme = WP_User_Functions::get_user_meta( WP_User_Functions::get_current_user_id(), 'admin_color', true );
		WP_User_Functions::update_user_meta( WP_User_Functions::get_current_user_id(), 'admin_color', $color_scheme );

		WP_Functions_Functions::wp_send_json_success(
			array(
				'previousScheme' => 'admin-color-' . $previous_color_scheme,
				'currentScheme'  => 'admin-color-' . $color_scheme,
			)
		);
	}

	/** @see wp_ajax_query_themes() */
	public static function wp_ajax_query_themes( &$themes_allowedtags, &$theme_field_defaults, &$request_parameters ) {
		if ( ! WP_Capabilities_Functions::current_user_can( 'install_themes' ) ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		$args = WP_Functions_Functions::wp_parse_args(
			WP_Formatting_Functions::wp_unslash( $request_parameters['request'] ),
			array(
				'per_page' => 20,
				'fields'   => array_merge(
					(array) $theme_field_defaults,
					array(
						'reviews_url' => true, // Explicitly request the reviews URL to be linked from the Add Themes screen.
					)
				),
			)
		);

		if ( isset( $args['browse'] ) && 'favorites' === $args['browse'] && ! isset( $args['user'] ) ) {
			$user = WP_User_Functions::get_user_option( 'wporg_favorites' );
			if ( $user ) {
				$args['user'] = $user;
			}
		}

		$old_filter = $args['browse'] ?? 'search';

		/** This filter is documented in wp-admin/includes/class-wp-theme-install-list-table.php */
		$args = apply_filters( 'install_themes_table_api_args_' . $old_filter, $args );

		$api = WP_Admin_Theme_Functions::themes_api( 'query_themes', $args );

		if ( WP_Load_Functions::is_wp_error( $api ) ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		$update_php = WP_Link_Template_Functions::network_admin_url( 'update.php?action=install-theme' );

		$installed_themes = WP_Theme_Functions::search_theme_directories();

		if ( false === $installed_themes ) {
			$installed_themes = array();
		}

		foreach ( $installed_themes as $theme_slug => $theme_data ) {
			// Ignore child themes.
			if ( str_contains( $theme_slug, '/' ) ) {
				unset( $installed_themes[ $theme_slug ] );
			}
		}

		foreach ( $api->themes as &$theme ) {
			$theme->install_url = WP_Functions_Functions::add_query_arg(
				array(
					'theme'    => $theme->slug,
					'_wpnonce' => wp_create_nonce( 'install-theme_' . $theme->slug ),
				),
				$update_php
			);

			if ( WP_Capabilities_Functions::current_user_can( 'switch_themes' ) ) {
				if ( WP_Load_Functions::is_multisite() ) {
					$theme->activate_url = WP_Functions_Functions::add_query_arg(
						array(
							'action'   => 'enable',
							'_wpnonce' => wp_create_nonce( 'enable-theme_' . $theme->slug ),
							'theme'    => $theme->slug,
						),
						WP_Link_Template_Functions::network_admin_url( 'themes.php' )
					);
				} else {
					$theme->activate_url = WP_Functions_Functions::add_query_arg(
						array(
							'action'     => 'activate',
							'_wpnonce'   => wp_create_nonce( 'switch-theme_' . $theme->slug ),
							'stylesheet' => $theme->slug,
						),
						WP_Link_Template_Functions::admin_url( 'themes.php' )
					);
				}
			}

			$is_theme_installed = array_key_exists( $theme->slug, $installed_themes );

			// We only care about installed themes.
			$theme->block_theme = $is_theme_installed && WP_Theme_Functions::wp_get_theme( $theme->slug )->is_block_theme();

			if ( ! WP_Load_Functions::is_multisite() && WP_Capabilities_Functions::current_user_can( 'edit_theme_options' ) && WP_Capabilities_Functions::current_user_can( 'customize' ) ) {
				$customize_url = $theme->block_theme ? WP_Link_Template_Functions::admin_url( 'site-editor.php' ) : WP_Theme_Functions::wp_customize_url( $theme->slug );

				$theme->customize_url = WP_Functions_Functions::add_query_arg(
					array(
						'return' => urlencode( WP_Link_Template_Functions::network_admin_url( 'theme-install.php', 'relative' ) ),
					),
					$customize_url
				);
			}

			$theme->name        = \wp_kses( $theme->name, $themes_allowedtags );
			$theme->author      = \wp_kses( $theme->author['display_name'], $themes_allowedtags );
			$theme->version     = \wp_kses( $theme->version, $themes_allowedtags );
			$theme->description = \wp_kses( $theme->description, $themes_allowedtags );

			$theme->stars = WP_Admin_Template_Functions::wp_star_rating(
				array(
					'rating' => $theme->rating,
					'type'   => 'percent',
					'number' => $theme->num_ratings,
					'echo'   => false,
				)
			);

			$theme->num_ratings    = WP_Functions_Functions::number_format_i18n( $theme->num_ratings );
			$theme->preview_url    = WP_Link_Template_Functions::set_url_scheme( $theme->preview_url );
			$theme->compatible_wp  = WP_Functions_Functions::is_wp_version_compatible( $theme->requires );
			$theme->compatible_php = WP_Functions_Functions::is_php_version_compatible( $theme->requires_php );
		}

		WP_Functions_Functions::wp_send_json_success( $api );
	}

	/** @see wp_ajax_parse_embed() */
	public static function wp_ajax_parse_embed( &$post, &$wp_embed, &$content_width, &$wp_dependency_wp_scripts, &$wp_request_post ) {
		if ( empty( $wp_request_post['shortcode'] ) ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		$post_id = isset( $wp_request_post['post_ID'] ) ? (int) $wp_request_post['post_ID'] : 0;

		if ( $post_id > 0 ) {
			$post = \get_post( $post_id );

			if ( ! $post || ! WP_Capabilities_Functions::current_user_can( 'edit_post', $post->ID ) ) {
				WP_Functions_Functions::wp_send_json_error();
			}
			\setup_postdata( $post );
		} elseif ( ! WP_Capabilities_Functions::current_user_can( 'edit_posts' ) ) { // See WP_oEmbed_Controller::get_proxy_item_permissions_check().
			WP_Functions_Functions::wp_send_json_error();
		}

		$shortcode = WP_Formatting_Functions::wp_unslash( $wp_request_post['shortcode'] );

		preg_match( '/' . \get_shortcode_regex() . '/s', $shortcode, $matches );
		$atts = WP_Shortcodes_Functions::shortcode_parse_atts( $matches[3] );

		if ( ! empty( $matches[5] ) ) {
			$url = $matches[5];
		} elseif ( ! empty( $atts['src'] ) ) {
			$url = $atts['src'];
		} else {
			$url = '';
		}

		$parsed                         = false;
		$wp_embed->return_false_on_fail = true;

		if ( 0 === $post_id ) {
			/*
			 * Refresh oEmbeds cached outside of posts that are past their TTL.
			 * Posts are excluded because they have separate logic for refreshing
			 * their post meta caches. See WP_Embed::cache_oembed().
			 */
			$wp_embed->usecache = false;
		}

		if ( WP_Load_Functions::is_ssl() && str_starts_with( $url, 'http://' ) ) {
			/*
			 * Admin is ssl and the user pasted non-ssl URL.
			 * Check if the provider supports ssl embeds and use that for the preview.
			 */
			$ssl_shortcode = preg_replace( '%^(\\[embed[^\\]]*\\])http://%i', '$1https://', $shortcode );
			$parsed        = $wp_embed->run_shortcode( $ssl_shortcode );

			if ( ! $parsed ) {
				$no_ssl_support = true;
			}
		}

		// Set $content_width so any embeds fit in the destination iframe.
		if ( isset( $wp_request_post['maxwidth'] ) && is_numeric( $wp_request_post['maxwidth'] ) && $wp_request_post['maxwidth'] > 0 ) {
			if ( ! isset( $content_width ) ) {
				$content_width = (int) $wp_request_post['maxwidth'];
			} else {
				$content_width = min( $content_width, (int) $wp_request_post['maxwidth'] );
			}
		}

		if ( $url && ! $parsed ) {
			$parsed = $wp_embed->run_shortcode( $shortcode );
		}

		if ( ! $parsed ) {
			WP_Functions_Functions::wp_send_json_error(
				array(
					'type'    => 'not-embeddable',
					/* translators: %s: URL that could not be embedded. */
					'message' => sprintf( __( '%s failed to embed.' ), '<code>' . WP_Formatting_Functions::esc_html( $url ) . '</code>' ),
				)
			);
		}

		if ( has_shortcode( $parsed, 'audio' ) || has_shortcode( $parsed, 'video' ) ) {
			$styles     = '';
			$mce_styles = WP_Media_Functions::wpview_media_sandbox_styles();

			foreach ( $mce_styles as $style ) {
				$styles .= sprintf( '<link rel="stylesheet" href="%s" />', $style );
			}

			$html = \do_shortcode( $parsed );

			$wp_scripts =& $wp_dependency_wp_scripts;

			if ( ! empty( $wp_scripts ) ) {
				$wp_scripts->done = array();
			}

			ob_start();
			\wp_print_scripts( array( 'mediaelement-vimeo', 'wp-mediaelement' ) );
			$scripts = ob_get_clean();

			$parsed = $styles . $html . $scripts;
		}

		if ( ! empty( $no_ssl_support ) || ( WP_Load_Functions::is_ssl() && ( preg_match( '%<(iframe|script|embed) [^>]*src="http://%', $parsed ) ||
			preg_match( '%<link [^>]*href="http://%', $parsed ) ) ) ) {
			// Admin is ssl and the embed is not. Iframes, scripts, and other "active content" will be blocked.
			WP_Functions_Functions::wp_send_json_error(
				array(
					'type'    => 'not-ssl',
					'message' => __( 'This preview is unavailable in the editor.' ),
				)
			);
		}

		$return = array(
			'body' => $parsed,
			'attr' => $wp_embed->last_attr,
		);

		if ( str_contains( $parsed, 'class="wp-embedded-content' ) ) {
			if ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) {
				$script_src = WP_Link_Template_Functions::includes_url( 'js/wp-embed.js' );
			} else {
				$script_src = WP_Link_Template_Functions::includes_url( 'js/wp-embed.min.js' );
			}

			$return['head']    = '<script src="' . $script_src . '"></script>';
			$return['sandbox'] = true;
		}

		WP_Functions_Functions::wp_send_json_success( $return );
	}

	/** @see wp_ajax_parse_media_shortcode() */
	public static function wp_ajax_parse_media_shortcode( &$post, &$wp_scripts, &$wp_request_post, &$request_parameters ) {
		if ( empty( $wp_request_post['shortcode'] ) ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		$shortcode = WP_Formatting_Functions::wp_unslash( $wp_request_post['shortcode'] );

		// Only process previews for media related shortcodes:
		$found_shortcodes = get_shortcode_tags_in_content( $shortcode );
		$media_shortcodes = array(
			'audio',
			'embed',
			'playlist',
			'video',
			'gallery',
		);

		$other_shortcodes = array_diff( $found_shortcodes, $media_shortcodes );

		if ( ! empty( $other_shortcodes ) ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		if ( ! empty( $wp_request_post['post_ID'] ) ) {
			$post = \get_post( (int) $wp_request_post['post_ID'] );
		}

		// The embed shortcode requires a post.
		if ( ! $post || ! WP_Capabilities_Functions::current_user_can( 'edit_post', $post->ID ) ) {
			if ( in_array( 'embed', $found_shortcodes, true ) ) {
				WP_Functions_Functions::wp_send_json_error();
			}
		} else {
			\setup_postdata( $post );
		}

		$parsed = \do_shortcode( $shortcode );

		if ( empty( $parsed ) ) {
			WP_Functions_Functions::wp_send_json_error(
				array(
					'type'    => 'no-items',
					'message' => __( 'No items found.' ),
				)
			);
		}

		$head   = '';
		$styles = WP_Media_Functions::wpview_media_sandbox_styles();

		foreach ( $styles as $style ) {
			$head .= '<link rel="stylesheet" href="' . $style . '">';
		}

		if ( ! empty( $wp_scripts ) ) {
			$wp_scripts->done = array();
		}

		ob_start();

		echo $parsed;

		if ( 'playlist' === $request_parameters['type'] ) {
			WP_Media_Functions::wp_underscore_playlist_templates();

			\wp_print_scripts( 'wp-playlist' );
		} else {
			\wp_print_scripts( array( 'mediaelement-vimeo', 'wp-mediaelement' ) );
		}

		WP_Functions_Functions::wp_send_json_success(
			array(
				'head' => $head,
				'body' => ob_get_clean(),
			)
		);
	}

	/** @see wp_ajax_destroy_sessions() */
	public static function wp_ajax_destroy_sessions( &$wp_request_post ) {
		$user = get_userdata( (int) $wp_request_post['user_id'] );

		if ( $user ) {
			if ( ! WP_Capabilities_Functions::current_user_can( 'edit_user', $user->ID ) ) {
				$user = false;
			} elseif ( ! wp_verify_nonce( $wp_request_post['nonce'], 'update-user_' . $user->ID ) ) {
				$user = false;
			}
		}

		if ( ! $user ) {
			WP_Functions_Functions::wp_send_json_error(
				array(
					'message' => __( 'Could not log out user sessions. Please try again.' ),
				)
			);
		}

		$sessions = WP_Session_Tokens::get_instance( $user->ID );

		if ( WP_User_Functions::get_current_user_id() === $user->ID ) {
			$sessions->destroy_others( WP_User_Functions::wp_get_session_token() );
			$message = __( 'You are now logged out everywhere else.' );
		} else {
			$sessions->destroy_all();
			/* translators: %s: User's display name. */
			$message = sprintf( __( '%s has been logged out.' ), $user->display_name );
		}

		WP_Functions_Functions::wp_send_json_success( array( 'message' => $message ) );
	}

	/** @see wp_ajax_crop_image() */
	public static function wp_ajax_crop_image( &$wp_request_post ) {
		$attachment_id = WP_Load_Functions::absint( $wp_request_post['id'] );

		check_ajax_referer( 'image_editor-' . $attachment_id, 'nonce' );

		if ( empty( $attachment_id ) || ! WP_Capabilities_Functions::current_user_can( 'edit_post', $attachment_id ) ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		$context = str_replace( '_', '-', $wp_request_post['context'] );
		$data    = array_map( 'absint', $wp_request_post['cropDetails'] );
		$cropped = WP_Admin_Image_Functions::wp_crop_image( $attachment_id, $data['x1'], $data['y1'], $data['width'], $data['height'], $data['dst_width'], $data['dst_height'] );

		if ( ! $cropped || WP_Load_Functions::is_wp_error( $cropped ) ) {
			WP_Functions_Functions::wp_send_json_error( array( 'message' => __( 'Image could not be processed.' ) ) );
		}

		switch ( $context ) {
			case 'site-icon':
				class_exists( 'WP_Site_Icon' );
				$wp_site_icon = new WP_Site_Icon();

				// Skip creating a new attachment if the attachment is a Site Icon.
				if ( WP_Post_Functions::get_post_meta( $attachment_id, '_wp_attachment_context', true ) === $context ) {

					// Delete the temporary cropped file, we don't need it.
					WP_Functions_Functions::wp_delete_file( $cropped );

					// Additional sizes in wp_prepare_attachment_for_js().
					WP_Plugin_Functions::add_filter( 'image_size_names_choose', array( $wp_site_icon, 'additional_sizes' ) );
					break;
				}

				/** This filter is documented in wp-admin/includes/class-custom-image-header.php */
				$cropped = apply_filters( 'wp_create_file_in_uploads', $cropped, $attachment_id ); // For replication.

				// Copy attachment properties.
				$attachment = WP_Admin_Image_Functions::wp_copy_parent_attachment_properties( $cropped, $attachment_id, $context );

				// Update the attachment.
				WP_Plugin_Functions::add_filter( 'intermediate_image_sizes_advanced', array( $wp_site_icon, 'additional_sizes' ) );
				$attachment_id = $wp_site_icon->insert_attachment( $attachment, $cropped );
				WP_Plugin_Functions::remove_filter( 'intermediate_image_sizes_advanced', array( $wp_site_icon, 'additional_sizes' ) );

				// Additional sizes in wp_prepare_attachment_for_js().
				WP_Plugin_Functions::add_filter( 'image_size_names_choose', array( $wp_site_icon, 'additional_sizes' ) );
				break;

			default:
				/**
				 * Fires before a cropped image is saved.
				 *
				 * Allows to add filters to modify the way a cropped image is saved.
				 *
				 * @since 4.3.0
				 *
				 * @param string $context       The Customizer control requesting the cropped image.
				 * @param int    $attachment_id The attachment ID of the original image.
				 * @param string $cropped       Path to the cropped image file.
				 */
				do_action( 'wp_ajax_crop_image_pre_save', $context, $attachment_id, $cropped );

				/** This filter is documented in wp-admin/includes/class-custom-image-header.php */
				$cropped = apply_filters( 'wp_create_file_in_uploads', $cropped, $attachment_id ); // For replication.

				// Copy attachment properties.
				$attachment = WP_Admin_Image_Functions::wp_copy_parent_attachment_properties( $cropped, $attachment_id, $context );

				$attachment_id = WP_Post_Functions::wp_insert_attachment( $attachment, $cropped );
				$metadata      = WP_Admin_Image_Functions::wp_generate_attachment_metadata( $attachment_id, $cropped );

				/**
				 * Filters the cropped image attachment metadata.
				 *
				 * @since 4.3.0
				 *
				 * @see wp_generate_attachment_metadata()
				 *
				 * @param array $metadata Attachment metadata.
				 */
				$metadata = apply_filters( 'wp_ajax_cropped_attachment_metadata', $metadata );
				WP_Post_Functions::wp_update_attachment_metadata( $attachment_id, $metadata );

				/**
				 * Filters the attachment ID for a cropped image.
				 *
				 * @since 4.3.0
				 *
				 * @param int    $attachment_id The attachment ID of the cropped image.
				 * @param string $context       The Customizer control requesting the cropped image.
				 */
				$attachment_id = apply_filters( 'wp_ajax_cropped_attachment_id', $attachment_id, $context );
		}

		WP_Functions_Functions::wp_send_json_success( WP_Media_Functions::wp_prepare_attachment_for_js( $attachment_id ) );
	}

	/** @see wp_ajax_generate_password() */
	public static function wp_ajax_generate_password() {
		WP_Functions_Functions::wp_send_json_success( wp_generate_password( 24 ) );
	}

	/** @see wp_ajax_nopriv_generate_password() */
	public static function wp_ajax_nopriv_generate_password() {
		WP_Functions_Functions::wp_send_json_success( wp_generate_password( 24 ) );
	}

	/** @see wp_ajax_save_wporg_username() */
	public static function wp_ajax_save_wporg_username( &$request_parameters ) {
		if ( ! WP_Capabilities_Functions::current_user_can( 'install_themes' ) && ! WP_Capabilities_Functions::current_user_can( 'install_plugins' ) ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		check_ajax_referer( 'save_wporg_username_' . WP_User_Functions::get_current_user_id() );

		$username = isset( $request_parameters['username'] ) ? WP_Formatting_Functions::wp_unslash( $request_parameters['username'] ) : false;

		if ( ! $username ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		WP_Functions_Functions::wp_send_json_success( WP_User_Functions::update_user_meta( WP_User_Functions::get_current_user_id(), 'wporg_favorites', $username ) );
	}

	/** @see wp_ajax_activate_plugin() */
	public static function wp_ajax_activate_plugin( &$wp_request_post ) {
		check_ajax_referer( 'updates' );

		if ( empty( $wp_request_post['name'] ) || empty( $wp_request_post['slug'] ) || empty( $wp_request_post['plugin'] ) ) {
			WP_Functions_Functions::wp_send_json_error(
				array(
					'slug'         => '',
					'pluginName'   => '',
					'plugin'       => '',
					'errorCode'    => 'no_plugin_specified',
					'errorMessage' => __( 'No plugin specified.' ),
				)
			);
		}

		$status = array(
			'activate'   => 'plugin',
			'slug'       => WP_Formatting_Functions::wp_unslash( $wp_request_post['slug'] ),
			'pluginName' => WP_Formatting_Functions::wp_unslash( $wp_request_post['name'] ),
			'plugin'     => WP_Formatting_Functions::wp_unslash( $wp_request_post['plugin'] ),
		);

		if ( ! WP_Capabilities_Functions::current_user_can( 'activate_plugin', $status['plugin'] ) ) {
			$status['errorMessage'] = __( 'Sorry, you are not allowed to activate plugins on this site.' );
			WP_Functions_Functions::wp_send_json_error( $status );
		}

		// A network-only plugin is activated for the entire network.
		if ( WP_Load_Functions::is_multisite() && WP_Admin_Plugin_Functions::is_network_only_plugin( $status['plugin'] ) && ! WP_Capabilities_Functions::current_user_can( 'manage_network_plugins' ) ) {
			$status['errorMessage'] = __( 'Sorry, you are not allowed to activate this plugin.' );
			WP_Functions_Functions::wp_send_json_error( $status );
		}

		if ( WP_Admin_Plugin_Functions::is_plugin_active( $status['plugin'] ) ) {
			$status['errorMessage'] = sprintf(
				/* translators: %s: Plugin name. */
				__( '%s is already active.' ),
				$status['pluginName']
			);
		}

		$activated = WP_Admin_Plugin_Functions::activate_plugin( $status['plugin'] );

		if ( WP_Load_Functions::is_wp_error( $activated ) ) {
			$status['errorMessage'] = $activated->get_error_message();
			WP_Functions_Functions::wp_send_json_error( $status );
		}

		WP_Functions_Functions::wp_send_json_success( $status );
	}

	/** @see wp_ajax_delete_plugin() */
	public static function wp_ajax_delete_plugin( &$wp_dependency_wp_filesystem, &$wp_request_post ) {
		check_ajax_referer( 'updates' );

		if ( empty( $wp_request_post['slug'] ) || empty( $wp_request_post['plugin'] ) ) {
			WP_Functions_Functions::wp_send_json_error(
				array(
					'slug'         => '',
					'errorCode'    => 'no_plugin_specified',
					'errorMessage' => __( 'No plugin specified.' ),
				)
			);
		}

		$plugin = WP_Plugin_Functions::plugin_basename( WP_Formatting_Functions::sanitize_text_field( WP_Formatting_Functions::wp_unslash( $wp_request_post['plugin'] ) ) );

		$status = array(
			'delete' => 'plugin',
			'slug'   => WP_Formatting_Functions::sanitize_key( WP_Formatting_Functions::wp_unslash( $wp_request_post['slug'] ) ),
		);

		if ( ! WP_Capabilities_Functions::current_user_can( 'delete_plugins' ) || 0 !== WP_Functions_Functions::validate_file( $plugin ) ) {
			$status['errorMessage'] = __( 'Sorry, you are not allowed to delete plugins for this site.' );
			WP_Functions_Functions::wp_send_json_error( $status );
		}

		$plugin_data          = WP_Admin_Plugin_Functions::get_plugin_data( WP_PLUGIN_DIR . '/' . $plugin );
		$status['plugin']     = $plugin;
		$status['pluginName'] = $plugin_data['Name'];

		if ( WP_Admin_Plugin_Functions::is_plugin_active( $plugin ) ) {
			$status['errorMessage'] = __( 'You cannot delete a plugin while it is active on the main site.' );
			WP_Functions_Functions::wp_send_json_error( $status );
		}

		// Check filesystem credentials. `delete_plugins()` will bail otherwise.
		$url = WP_Functions_Functions::wp_nonce_url( 'plugins.php?action=delete-selected&verify-delete=1&checked[]=' . $plugin, 'bulk-plugins' );

		ob_start();
		$credentials = WP_Admin_File_Functions::request_filesystem_credentials( $url );
		ob_end_clean();

		if ( false === $credentials || ! WP_Admin_File_Functions::WP_Filesystem( $credentials ) ) {
			$wp_filesystem =& $wp_dependency_wp_filesystem;

			$status['errorCode']    = 'unable_to_connect_to_filesystem';
			$status['errorMessage'] = __( 'Unable to connect to the filesystem. Please confirm your credentials.' );

			// Pass through the error from WP_Filesystem if one was raised.
			if ( $wp_filesystem instanceof WP_Filesystem_Base && WP_Load_Functions::is_wp_error( $wp_filesystem->errors ) && $wp_filesystem->errors->has_errors() ) {
				$status['errorMessage'] = WP_Formatting_Functions::esc_html( $wp_filesystem->errors->get_error_message() );
			}

			WP_Functions_Functions::wp_send_json_error( $status );
		}

		$result = WP_Admin_Plugin_Functions::delete_plugins( array( $plugin ) );

		if ( WP_Load_Functions::is_wp_error( $result ) ) {
			$status['errorMessage'] = $result->get_error_message();
			WP_Functions_Functions::wp_send_json_error( $status );
		} elseif ( false === $result ) {
			$status['errorMessage'] = __( 'Plugin could not be deleted.' );
			WP_Functions_Functions::wp_send_json_error( $status );
		}

		WP_Functions_Functions::wp_send_json_success( $status );
	}

	/** @see wp_ajax_search_plugins() */
	public static function wp_ajax_search_plugins( &$wp_request_post, &$request_server, &$wp_dependency_s ) {
		check_ajax_referer( 'updates' );

		// Ensure after_plugin_row_{$plugin_file} gets hooked.
		WP_Admin_Update_Functions::wp_plugin_update_rows();

		WP_Plugin_Dependencies::initialize();

		$pagenow = isset( $wp_request_post['pagenow'] ) ? WP_Formatting_Functions::sanitize_key( $wp_request_post['pagenow'] ) : '';
		if ( 'plugins-network' === $pagenow || 'plugins' === $pagenow ) {
			WP_Admin_Screen_Functions::set_current_screen( $pagenow );
		}

		/** @var WP_Plugins_List_Table $wp_list_table */
		$wp_list_table = WP_Admin_List_Table_Functions::_get_list_table(
			'WP_Plugins_List_Table',
			array(
				'screen' => \get_current_screen(),
			)
		);

		$status = array();

		if ( ! $wp_list_table->ajax_user_can() ) {
			$status['errorMessage'] = __( 'Sorry, you are not allowed to manage plugins for this site.' );
			WP_Functions_Functions::wp_send_json_error( $status );
		}

		// Set the correct requester, so pagination works.
		$request_server['REQUEST_URI'] = WP_Functions_Functions::add_query_arg(
			array_diff_key(
				$wp_request_post,
				array(
					'_ajax_nonce' => null,
					'action'      => null,
				)
			),
			WP_Link_Template_Functions::network_admin_url( 'plugins.php', 'relative' )
		);

		$wp_dependency_s = WP_Formatting_Functions::wp_unslash( $wp_request_post['s'] );

		$wp_list_table->prepare_items();

		ob_start();
		$wp_list_table->display();
		$status['count'] = count( $wp_list_table->items );
		$status['items'] = ob_get_clean();

		WP_Functions_Functions::wp_send_json_success( $status );
	}

	/** @see wp_ajax_search_install_plugins() */
	public static function wp_ajax_search_install_plugins( &$wp_request_post, &$request_server ) {
		check_ajax_referer( 'updates' );

		$pagenow = isset( $wp_request_post['pagenow'] ) ? WP_Formatting_Functions::sanitize_key( $wp_request_post['pagenow'] ) : '';
		if ( 'plugin-install-network' === $pagenow || 'plugin-install' === $pagenow ) {
			WP_Admin_Screen_Functions::set_current_screen( $pagenow );
		}

		/** @var WP_Plugin_Install_List_Table $wp_list_table */
		$wp_list_table = WP_Admin_List_Table_Functions::_get_list_table(
			'WP_Plugin_Install_List_Table',
			array(
				'screen' => \get_current_screen(),
			)
		);

		$status = array();

		if ( ! $wp_list_table->ajax_user_can() ) {
			$status['errorMessage'] = __( 'Sorry, you are not allowed to manage plugins for this site.' );
			WP_Functions_Functions::wp_send_json_error( $status );
		}

		// Set the correct requester, so pagination works.
		$request_server['REQUEST_URI'] = WP_Functions_Functions::add_query_arg(
			array_diff_key(
				$wp_request_post,
				array(
					'_ajax_nonce' => null,
					'action'      => null,
				)
			),
			WP_Link_Template_Functions::network_admin_url( 'plugin-install.php', 'relative' )
		);

		$wp_list_table->prepare_items();

		ob_start();
		$wp_list_table->display();
		$status['count'] = (int) $wp_list_table->get_pagination_arg( 'total_items' );
		$status['items'] = ob_get_clean();

		WP_Functions_Functions::wp_send_json_success( $status );
	}

	/** @see wp_ajax_edit_theme_plugin_file() */
	public static function wp_ajax_edit_theme_plugin_file( &$wp_request_post ) {
		$edit_result = WP_Admin_File_Functions::wp_edit_theme_plugin_file( WP_Formatting_Functions::wp_unslash( $wp_request_post ) ); // Validation of args is done in wp_edit_theme_plugin_file().

		if ( WP_Load_Functions::is_wp_error( $edit_result ) ) {
			WP_Functions_Functions::wp_send_json_error(
				array_merge(
					array(
						'code'    => $edit_result->get_error_code(),
						'message' => $edit_result->get_error_message(),
					),
					(array) $edit_result->get_error_data()
				)
			);
		} else {
			WP_Functions_Functions::wp_send_json_success(
				array(
					'message' => __( 'File edited successfully.' ),
				)
			);
		}
	}

	/** @see wp_ajax_wp_privacy_export_personal_data() */
	public static function wp_ajax_wp_privacy_export_personal_data( &$wp_request_post ) {

		if ( empty( $wp_request_post['id'] ) ) {
			WP_Functions_Functions::wp_send_json_error( __( 'Missing request ID.' ) );
		}

		$request_id = (int) $wp_request_post['id'];

		if ( $request_id < 1 ) {
			WP_Functions_Functions::wp_send_json_error( __( 'Invalid request ID.' ) );
		}

		if ( ! WP_Capabilities_Functions::current_user_can( 'export_others_personal_data' ) ) {
			WP_Functions_Functions::wp_send_json_error( __( 'Sorry, you are not allowed to perform this action.' ) );
		}

		check_ajax_referer( 'wp-privacy-export-personal-data-' . $request_id, 'security' );

		// Get the request.
		$request = WP_User_Functions::wp_get_user_request( $request_id );

		if ( ! $request || 'export_personal_data' !== $request->action_name ) {
			WP_Functions_Functions::wp_send_json_error( __( 'Invalid request type.' ) );
		}

		$email_address = $request->email;
		if ( ! WP_Formatting_Functions::is_email( $email_address ) ) {
			WP_Functions_Functions::wp_send_json_error( __( 'A valid email address must be given.' ) );
		}

		if ( ! isset( $wp_request_post['exporter'] ) ) {
			WP_Functions_Functions::wp_send_json_error( __( 'Missing exporter index.' ) );
		}

		$exporter_index = (int) $wp_request_post['exporter'];

		if ( ! isset( $wp_request_post['page'] ) ) {
			WP_Functions_Functions::wp_send_json_error( __( 'Missing page index.' ) );
		}

		$page = (int) $wp_request_post['page'];

		$send_as_email = isset( $wp_request_post['sendAsEmail'] ) ? ( 'true' === $wp_request_post['sendAsEmail'] ) : false;

		/**
		 * Filters the array of exporter callbacks.
		 *
		 * @since 4.9.6
		 *
		 * @param array $args {
		 *     An array of callable exporters of personal data. Default empty array.
		 *
		 *     @type array ...$0 {
		 *         Array of personal data exporters.
		 *
		 *         @type callable $callback               Callable exporter function that accepts an
		 *                                                email address and a page number and returns an
		 *                                                array of name => value pairs of personal data.
		 *         @type string   $exporter_friendly_name Translated user facing friendly name for the
		 *                                                exporter.
		 *     }
		 * }
		 */
		$exporters = apply_filters( 'wp_privacy_personal_data_exporters', array() );

		if ( ! is_array( $exporters ) ) {
			WP_Functions_Functions::wp_send_json_error( __( 'An exporter has improperly used the registration filter.' ) );
		}

		// Do we have any registered exporters?
		if ( 0 < count( $exporters ) ) {
			if ( $exporter_index < 1 ) {
				WP_Functions_Functions::wp_send_json_error( __( 'Exporter index cannot be negative.' ) );
			}

			if ( $exporter_index > count( $exporters ) ) {
				WP_Functions_Functions::wp_send_json_error( __( 'Exporter index is out of range.' ) );
			}

			if ( $page < 1 ) {
				WP_Functions_Functions::wp_send_json_error( __( 'Page index cannot be less than one.' ) );
			}

			$exporter_keys = array_keys( $exporters );
			$exporter_key  = $exporter_keys[ $exporter_index - 1 ];
			$exporter      = $exporters[ $exporter_key ];

			if ( ! is_array( $exporter ) ) {
				WP_Functions_Functions::wp_send_json_error(
					/* translators: %s: Exporter array index. */
					sprintf( __( 'Expected an array describing the exporter at index %s.' ), $exporter_key )
				);
			}

			if ( ! array_key_exists( 'exporter_friendly_name', $exporter ) ) {
				WP_Functions_Functions::wp_send_json_error(
					/* translators: %s: Exporter array index. */
					sprintf( __( 'Exporter array at index %s does not include a friendly name.' ), $exporter_key )
				);
			}

			$exporter_friendly_name = $exporter['exporter_friendly_name'];

			if ( ! array_key_exists( 'callback', $exporter ) ) {
				WP_Functions_Functions::wp_send_json_error(
					/* translators: %s: Exporter friendly name. */
					sprintf( __( 'Exporter does not include a callback: %s.' ), WP_Formatting_Functions::esc_html( $exporter_friendly_name ) )
				);
			}

			if ( ! is_callable( $exporter['callback'] ) ) {
				WP_Functions_Functions::wp_send_json_error(
					/* translators: %s: Exporter friendly name. */
					sprintf( __( 'Exporter callback is not a valid callback: %s.' ), WP_Formatting_Functions::esc_html( $exporter_friendly_name ) )
				);
			}

			$callback = $exporter['callback'];
			$response = call_user_func( $callback, $email_address, $page );

			if ( WP_Load_Functions::is_wp_error( $response ) ) {
				WP_Functions_Functions::wp_send_json_error( $response );
			}

			if ( ! is_array( $response ) ) {
				WP_Functions_Functions::wp_send_json_error(
					/* translators: %s: Exporter friendly name. */
					sprintf( __( 'Expected response as an array from exporter: %s.' ), WP_Formatting_Functions::esc_html( $exporter_friendly_name ) )
				);
			}

			if ( ! array_key_exists( 'data', $response ) ) {
				WP_Functions_Functions::wp_send_json_error(
					/* translators: %s: Exporter friendly name. */
					sprintf( __( 'Expected data in response array from exporter: %s.' ), WP_Formatting_Functions::esc_html( $exporter_friendly_name ) )
				);
			}

			if ( ! is_array( $response['data'] ) ) {
				WP_Functions_Functions::wp_send_json_error(
					/* translators: %s: Exporter friendly name. */
					sprintf( __( 'Expected data array in response array from exporter: %s.' ), WP_Formatting_Functions::esc_html( $exporter_friendly_name ) )
				);
			}

			if ( ! array_key_exists( 'done', $response ) ) {
				WP_Functions_Functions::wp_send_json_error(
					/* translators: %s: Exporter friendly name. */
					sprintf( __( 'Expected done (boolean) in response array from exporter: %s.' ), WP_Formatting_Functions::esc_html( $exporter_friendly_name ) )
				);
			}
		} else {
			// No exporters, so we're done.
			$exporter_key = '';

			$response = array(
				'data' => array(),
				'done' => true,
			);
		}

		/**
		 * Filters a page of personal data exporter data. Used to build the export report.
		 *
		 * Allows the export response to be consumed by destinations in addition to Ajax.
		 *
		 * @since 4.9.6
		 *
		 * @param array  $response        The personal data for the given exporter and page number.
		 * @param int    $exporter_index  The index of the exporter that provided this data.
		 * @param string $email_address   The email address associated with this personal data.
		 * @param int    $page            The page number for this response.
		 * @param int    $request_id      The privacy request post ID associated with this request.
		 * @param bool   $send_as_email   Whether the final results of the export should be emailed to the user.
		 * @param string $exporter_key    The key (slug) of the exporter that provided this data.
		 */
		$response = apply_filters( 'wp_privacy_personal_data_export_page', $response, $exporter_index, $email_address, $page, $request_id, $send_as_email, $exporter_key );

		if ( WP_Load_Functions::is_wp_error( $response ) ) {
			WP_Functions_Functions::wp_send_json_error( $response );
		}

		WP_Functions_Functions::wp_send_json_success( $response );
	}

	/** @see wp_ajax_wp_privacy_erase_personal_data() */
	public static function wp_ajax_wp_privacy_erase_personal_data( &$wp_request_post ) {

		if ( empty( $wp_request_post['id'] ) ) {
			WP_Functions_Functions::wp_send_json_error( __( 'Missing request ID.' ) );
		}

		$request_id = (int) $wp_request_post['id'];

		if ( $request_id < 1 ) {
			WP_Functions_Functions::wp_send_json_error( __( 'Invalid request ID.' ) );
		}

		// Both capabilities are required to avoid confusion, see `_wp_personal_data_removal_page()`.
		if ( ! WP_Capabilities_Functions::current_user_can( 'erase_others_personal_data' ) || ! WP_Capabilities_Functions::current_user_can( 'delete_users' ) ) {
			WP_Functions_Functions::wp_send_json_error( __( 'Sorry, you are not allowed to perform this action.' ) );
		}

		check_ajax_referer( 'wp-privacy-erase-personal-data-' . $request_id, 'security' );

		// Get the request.
		$request = WP_User_Functions::wp_get_user_request( $request_id );

		if ( ! $request || 'remove_personal_data' !== $request->action_name ) {
			WP_Functions_Functions::wp_send_json_error( __( 'Invalid request type.' ) );
		}

		$email_address = $request->email;

		if ( ! WP_Formatting_Functions::is_email( $email_address ) ) {
			WP_Functions_Functions::wp_send_json_error( __( 'Invalid email address in request.' ) );
		}

		if ( ! isset( $wp_request_post['eraser'] ) ) {
			WP_Functions_Functions::wp_send_json_error( __( 'Missing eraser index.' ) );
		}

		$eraser_index = (int) $wp_request_post['eraser'];

		if ( ! isset( $wp_request_post['page'] ) ) {
			WP_Functions_Functions::wp_send_json_error( __( 'Missing page index.' ) );
		}

		$page = (int) $wp_request_post['page'];

		/**
		 * Filters the array of personal data eraser callbacks.
		 *
		 * @since 4.9.6
		 *
		 * @param array $args {
		 *     An array of callable erasers of personal data. Default empty array.
		 *
		 *     @type array ...$0 {
		 *         Array of personal data exporters.
		 *
		 *         @type callable $callback               Callable eraser that accepts an email address and a page
		 *                                                number, and returns an array with boolean values for
		 *                                                whether items were removed or retained and any messages
		 *                                                from the eraser, as well as if additional pages are
		 *                                                available.
		 *         @type string   $exporter_friendly_name Translated user facing friendly name for the eraser.
		 *     }
		 * }
		 */
		$erasers = apply_filters( 'wp_privacy_personal_data_erasers', array() );

		// Do we have any registered erasers?
		if ( 0 < count( $erasers ) ) {

			if ( $eraser_index < 1 ) {
				WP_Functions_Functions::wp_send_json_error( __( 'Eraser index cannot be less than one.' ) );
			}

			if ( $eraser_index > count( $erasers ) ) {
				WP_Functions_Functions::wp_send_json_error( __( 'Eraser index is out of range.' ) );
			}

			if ( $page < 1 ) {
				WP_Functions_Functions::wp_send_json_error( __( 'Page index cannot be less than one.' ) );
			}

			$eraser_keys = array_keys( $erasers );
			$eraser_key  = $eraser_keys[ $eraser_index - 1 ];
			$eraser      = $erasers[ $eraser_key ];

			if ( ! is_array( $eraser ) ) {
				/* translators: %d: Eraser array index. */
				WP_Functions_Functions::wp_send_json_error( sprintf( __( 'Expected an array describing the eraser at index %d.' ), $eraser_index ) );
			}

			if ( ! array_key_exists( 'eraser_friendly_name', $eraser ) ) {
				/* translators: %d: Eraser array index. */
				WP_Functions_Functions::wp_send_json_error( sprintf( __( 'Eraser array at index %d does not include a friendly name.' ), $eraser_index ) );
			}

			$eraser_friendly_name = $eraser['eraser_friendly_name'];

			if ( ! array_key_exists( 'callback', $eraser ) ) {
				WP_Functions_Functions::wp_send_json_error(
					sprintf(
						/* translators: %s: Eraser friendly name. */
						__( 'Eraser does not include a callback: %s.' ),
						WP_Formatting_Functions::esc_html( $eraser_friendly_name )
					)
				);
			}

			if ( ! is_callable( $eraser['callback'] ) ) {
				WP_Functions_Functions::wp_send_json_error(
					sprintf(
						/* translators: %s: Eraser friendly name. */
						__( 'Eraser callback is not valid: %s.' ),
						WP_Formatting_Functions::esc_html( $eraser_friendly_name )
					)
				);
			}

			$callback = $eraser['callback'];
			$response = call_user_func( $callback, $email_address, $page );

			if ( WP_Load_Functions::is_wp_error( $response ) ) {
				WP_Functions_Functions::wp_send_json_error( $response );
			}

			if ( ! is_array( $response ) ) {
				WP_Functions_Functions::wp_send_json_error(
					sprintf(
						/* translators: 1: Eraser friendly name, 2: Eraser array index. */
						__( 'Did not receive array from %1$s eraser (index %2$d).' ),
						WP_Formatting_Functions::esc_html( $eraser_friendly_name ),
						$eraser_index
					)
				);
			}

			if ( ! array_key_exists( 'items_removed', $response ) ) {
				WP_Functions_Functions::wp_send_json_error(
					sprintf(
						/* translators: 1: Eraser friendly name, 2: Eraser array index. */
						__( 'Expected items_removed key in response array from %1$s eraser (index %2$d).' ),
						WP_Formatting_Functions::esc_html( $eraser_friendly_name ),
						$eraser_index
					)
				);
			}

			if ( ! array_key_exists( 'items_retained', $response ) ) {
				WP_Functions_Functions::wp_send_json_error(
					sprintf(
						/* translators: 1: Eraser friendly name, 2: Eraser array index. */
						__( 'Expected items_retained key in response array from %1$s eraser (index %2$d).' ),
						WP_Formatting_Functions::esc_html( $eraser_friendly_name ),
						$eraser_index
					)
				);
			}

			if ( ! array_key_exists( 'messages', $response ) ) {
				WP_Functions_Functions::wp_send_json_error(
					sprintf(
						/* translators: 1: Eraser friendly name, 2: Eraser array index. */
						__( 'Expected messages key in response array from %1$s eraser (index %2$d).' ),
						WP_Formatting_Functions::esc_html( $eraser_friendly_name ),
						$eraser_index
					)
				);
			}

			if ( ! is_array( $response['messages'] ) ) {
				WP_Functions_Functions::wp_send_json_error(
					sprintf(
						/* translators: 1: Eraser friendly name, 2: Eraser array index. */
						__( 'Expected messages key to reference an array in response array from %1$s eraser (index %2$d).' ),
						WP_Formatting_Functions::esc_html( $eraser_friendly_name ),
						$eraser_index
					)
				);
			}

			if ( ! array_key_exists( 'done', $response ) ) {
				WP_Functions_Functions::wp_send_json_error(
					sprintf(
						/* translators: 1: Eraser friendly name, 2: Eraser array index. */
						__( 'Expected done flag in response array from %1$s eraser (index %2$d).' ),
						WP_Formatting_Functions::esc_html( $eraser_friendly_name ),
						$eraser_index
					)
				);
			}
		} else {
			// No erasers, so we're done.
			$eraser_key = '';

			$response = array(
				'items_removed'  => false,
				'items_retained' => false,
				'messages'       => array(),
				'done'           => true,
			);
		}

		/**
		 * Filters a page of personal data eraser data.
		 *
		 * Allows the erasure response to be consumed by destinations in addition to Ajax.
		 *
		 * @since 4.9.6
		 *
		 * @param array  $response        {
		 *     The personal data for the given exporter and page number.
		 *
		 *     @type bool     $items_removed  Whether items were actually removed or not.
		 *     @type bool     $items_retained Whether items were retained or not.
		 *     @type string[] $messages       An array of messages to add to the personal data export file.
		 *     @type bool     $done           Whether the eraser is finished or not.
		 * }
		 * @param int    $eraser_index    The index of the eraser that provided this data.
		 * @param string $email_address   The email address associated with this personal data.
		 * @param int    $page            The page number for this response.
		 * @param int    $request_id      The privacy request post ID associated with this request.
		 * @param string $eraser_key      The key (slug) of the eraser that provided this data.
		 */
		$response = apply_filters( 'wp_privacy_personal_data_erasure_page', $response, $eraser_index, $email_address, $page, $request_id, $eraser_key );

		if ( WP_Load_Functions::is_wp_error( $response ) ) {
			WP_Functions_Functions::wp_send_json_error( $response );
		}

		WP_Functions_Functions::wp_send_json_success( $response );
	}

	/** @see wp_ajax_health_check_dotorg_communication() */
	public static function wp_ajax_health_check_dotorg_communication() {
		WP_Functions_Functions::_doing_it_wrong(
			'wp_ajax_health_check_dotorg_communication',
			sprintf(
				/* translators: 1: The Site Health action that is no longer used by core. 2: The new function that replaces it. */
				__( 'The Site Health check for %1$s has been replaced with %2$s.' ),
				'wp_ajax_health_check_dotorg_communication',
				'WP_REST_Site_Health_Controller::test_dotorg_communication'
			),
			'5.6.0'
		);

		check_ajax_referer( 'health-check-site-status' );

		if ( ! WP_Capabilities_Functions::current_user_can( 'view_site_health_checks' ) ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		if ( ! class_exists( 'WP_Site_Health' ) ) {
			class_exists( 'WP_Site_Health' );
		}

		$site_health = WP_Site_Health::get_instance();
		WP_Functions_Functions::wp_send_json_success( $site_health->get_test_dotorg_communication() );
	}

	/** @see wp_ajax_health_check_background_updates() */
	public static function wp_ajax_health_check_background_updates() {
		WP_Functions_Functions::_doing_it_wrong(
			'wp_ajax_health_check_background_updates',
			sprintf(
				/* translators: 1: The Site Health action that is no longer used by core. 2: The new function that replaces it. */
				__( 'The Site Health check for %1$s has been replaced with %2$s.' ),
				'wp_ajax_health_check_background_updates',
				'WP_REST_Site_Health_Controller::test_background_updates'
			),
			'5.6.0'
		);

		check_ajax_referer( 'health-check-site-status' );

		if ( ! WP_Capabilities_Functions::current_user_can( 'view_site_health_checks' ) ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		if ( ! class_exists( 'WP_Site_Health' ) ) {
			class_exists( 'WP_Site_Health' );
		}

		$site_health = WP_Site_Health::get_instance();
		WP_Functions_Functions::wp_send_json_success( $site_health->get_test_background_updates() );
	}

	/** @see wp_ajax_health_check_loopback_requests() */
	public static function wp_ajax_health_check_loopback_requests() {
		WP_Functions_Functions::_doing_it_wrong(
			'wp_ajax_health_check_loopback_requests',
			sprintf(
				/* translators: 1: The Site Health action that is no longer used by core. 2: The new function that replaces it. */
				__( 'The Site Health check for %1$s has been replaced with %2$s.' ),
				'wp_ajax_health_check_loopback_requests',
				'WP_REST_Site_Health_Controller::test_loopback_requests'
			),
			'5.6.0'
		);

		check_ajax_referer( 'health-check-site-status' );

		if ( ! WP_Capabilities_Functions::current_user_can( 'view_site_health_checks' ) ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		if ( ! class_exists( 'WP_Site_Health' ) ) {
			class_exists( 'WP_Site_Health' );
		}

		$site_health = WP_Site_Health::get_instance();
		WP_Functions_Functions::wp_send_json_success( $site_health->get_test_loopback_requests() );
	}

	/** @see wp_ajax_health_check_site_status_result() */
	public static function wp_ajax_health_check_site_status_result( &$wp_request_post ) {
		check_ajax_referer( 'health-check-site-status-result' );

		if ( ! WP_Capabilities_Functions::current_user_can( 'view_site_health_checks' ) ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		WP_Option_Functions::set_transient( 'health-check-site-status-result', WP_Functions_Functions::wp_json_encode( $wp_request_post['counts'] ) );

		WP_Functions_Functions::wp_send_json_success();
	}

	/** @see wp_ajax_health_check_get_sizes() */
	public static function wp_ajax_health_check_get_sizes() {
		WP_Functions_Functions::_doing_it_wrong(
			'wp_ajax_health_check_get_sizes',
			sprintf(
				/* translators: 1: The Site Health action that is no longer used by core. 2: The new function that replaces it. */
				__( 'The Site Health check for %1$s has been replaced with %2$s.' ),
				'wp_ajax_health_check_get_sizes',
				'WP_REST_Site_Health_Controller::get_directory_sizes'
			),
			'5.6.0'
		);

		check_ajax_referer( 'health-check-site-status-result' );

		if ( ! WP_Capabilities_Functions::current_user_can( 'view_site_health_checks' ) || WP_Load_Functions::is_multisite() ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		if ( ! class_exists( 'WP_Debug_Data' ) ) {
			class_exists( 'WP_Debug_Data' );
		}

		$sizes_data = WP_Debug_Data::get_sizes();
		$all_sizes  = array( 'raw' => 0 );

		foreach ( $sizes_data as $name => $value ) {
			$name = WP_Formatting_Functions::sanitize_text_field( $name );
			$data = array();

			if ( isset( $value['size'] ) ) {
				if ( is_string( $value['size'] ) ) {
					$data['size'] = WP_Formatting_Functions::sanitize_text_field( $value['size'] );
				} else {
					$data['size'] = (int) $value['size'];
				}
			}

			if ( isset( $value['debug'] ) ) {
				if ( is_string( $value['debug'] ) ) {
					$data['debug'] = WP_Formatting_Functions::sanitize_text_field( $value['debug'] );
				} else {
					$data['debug'] = (int) $value['debug'];
				}
			}

			if ( ! empty( $value['raw'] ) ) {
				$data['raw'] = (int) $value['raw'];
			}

			$all_sizes[ $name ] = $data;
		}

		if ( isset( $all_sizes['total_size']['debug'] ) && 'not available' === $all_sizes['total_size']['debug'] ) {
			WP_Functions_Functions::wp_send_json_error( $all_sizes );
		}

		WP_Functions_Functions::wp_send_json_success( $all_sizes );
	}

	/** @see wp_ajax_rest_nonce() */
	public static function wp_ajax_rest_nonce() {
		exit( wp_create_nonce( 'wp_rest' ) );
	}

	/** @see wp_ajax_toggle_auto_updates() */
	public static function wp_ajax_toggle_auto_updates( &$wp_request_post ) {
		check_ajax_referer( 'updates' );

		if ( empty( $wp_request_post['type'] ) || empty( $wp_request_post['asset'] ) || empty( $wp_request_post['state'] ) ) {
			WP_Functions_Functions::wp_send_json_error( array( 'error' => __( 'Invalid data. No selected item.' ) ) );
		}

		$asset = WP_Formatting_Functions::sanitize_text_field( urldecode( $wp_request_post['asset'] ) );

		if ( 'enable' !== $wp_request_post['state'] && 'disable' !== $wp_request_post['state'] ) {
			WP_Functions_Functions::wp_send_json_error( array( 'error' => __( 'Invalid data. Unknown state.' ) ) );
		}
		$state = $wp_request_post['state'];

		if ( 'plugin' !== $wp_request_post['type'] && 'theme' !== $wp_request_post['type'] ) {
			WP_Functions_Functions::wp_send_json_error( array( 'error' => __( 'Invalid data. Unknown type.' ) ) );
		}
		$type = $wp_request_post['type'];

		switch ( $type ) {
			case 'plugin':
				if ( ! WP_Capabilities_Functions::current_user_can( 'update_plugins' ) ) {
					$error_message = __( 'Sorry, you are not allowed to modify plugins.' );
					WP_Functions_Functions::wp_send_json_error( array( 'error' => $error_message ) );
				}

				$option = 'auto_update_plugins';
				/** This filter is documented in wp-admin/includes/class-wp-plugins-list-table.php */
				$all_items = apply_filters( 'all_plugins', WP_Admin_Plugin_Functions::get_plugins() );
				break;
			case 'theme':
				if ( ! WP_Capabilities_Functions::current_user_can( 'update_themes' ) ) {
					$error_message = __( 'Sorry, you are not allowed to modify themes.' );
					WP_Functions_Functions::wp_send_json_error( array( 'error' => $error_message ) );
				}

				$option    = 'auto_update_themes';
				$all_items = WP_Theme_Functions::wp_get_themes();
				break;
			default:
				WP_Functions_Functions::wp_send_json_error( array( 'error' => __( 'Invalid data. Unknown type.' ) ) );
		}

		if ( ! array_key_exists( $asset, $all_items ) ) {
			$error_message = __( 'Invalid data. The item does not exist.' );
			WP_Functions_Functions::wp_send_json_error( array( 'error' => $error_message ) );
		}

		$auto_updates = (array) WP_Option_Functions::get_site_option( $option, array() );

		if ( 'disable' === $state ) {
			$auto_updates = array_diff( $auto_updates, array( $asset ) );
		} else {
			$auto_updates[] = $asset;
			$auto_updates   = array_unique( $auto_updates );
		}

		// Remove items that have been deleted since the site option was last updated.
		$auto_updates = array_intersect( $auto_updates, array_keys( $all_items ) );

		WP_Option_Functions::update_site_option( $option, $auto_updates );

		WP_Functions_Functions::wp_send_json_success();
	}

	/** @see wp_ajax_send_password_reset() */
	public static function wp_ajax_send_password_reset( &$wp_request_post ) {

		// Validate the nonce for this action.
		$user_id = isset( $wp_request_post['user_id'] ) ? (int) $wp_request_post['user_id'] : 0;
		check_ajax_referer( 'reset-password-for-' . $user_id, 'nonce' );

		// Verify user capabilities.
		if ( ! WP_Capabilities_Functions::current_user_can( 'edit_user', $user_id ) ) {
			WP_Functions_Functions::wp_send_json_error( __( 'Cannot send password reset, permission denied.' ) );
		}

		// Send the password reset link.
		$user    = get_userdata( $user_id );
		$results = WP_User_Functions::retrieve_password( $user->user_login );

		if ( true === $results ) {
			WP_Functions_Functions::wp_send_json_success(
				/* translators: %s: User's display name. */
				sprintf( __( 'A password reset link was emailed to %s.' ), $user->display_name )
			);
		} else {
			WP_Functions_Functions::wp_send_json_error( $results->get_error_message() );
		}
	}

	/** @see wp_ajax_imgedit_preview() */
	public static function wp_ajax_imgedit_preview( &$request_get ) {
		$post_id = (int) $request_get['postid'];
		if ( empty( $post_id ) || ! WP_Capabilities_Functions::current_user_can( 'edit_post', $post_id ) ) {
			WP_Functions_Functions::wp_die( -1 );
		}

		check_ajax_referer( "image_editor-$post_id" );

		WP_Admin_Image_Edit_Functions::register_legacy_functions();

		if ( ! WP_Admin_Image_Edit_Functions::stream_preview_image( $post_id ) ) {
			WP_Functions_Functions::wp_die( -1 );
		}

		WP_Functions_Functions::wp_die();
	}

	/** @see wp_ajax_dashboard_widgets() */
	public static function wp_ajax_dashboard_widgets( &$request_get ) {
		WP_Admin_Dashboard_Functions::register_legacy_functions();

		$pagenow = $request_get['pagenow'];
		if ( 'dashboard-user' === $pagenow || 'dashboard-network' === $pagenow || 'dashboard' === $pagenow ) {
			WP_Admin_Screen_Functions::set_current_screen( $pagenow );
		}

		switch ( $request_get['widget'] ) {
			case 'dashboard_primary':
				WP_Admin_Dashboard_Functions::wp_dashboard_primary();
				break;
		}
		WP_Functions_Functions::wp_die();
	}

	/** @see wp_ajax_add_tag() */
	public static function wp_ajax_add_tag( &$wp_request_post ) {
		check_ajax_referer( 'add-tag', '_wpnonce_add-tag' );

		$taxonomy        = ! empty( $wp_request_post['taxonomy'] ) ? $wp_request_post['taxonomy'] : 'post_tag';
		$taxonomy_object = WP_Taxonomy_Functions::get_taxonomy( $taxonomy );

		if ( ! WP_Capabilities_Functions::current_user_can( $taxonomy_object->cap->edit_terms ) ) {
			WP_Functions_Functions::wp_die( -1 );
		}

		$response = new WP_Ajax_Response();

		$tag = WP_Taxonomy_Functions::wp_insert_term( $wp_request_post['tag-name'], $taxonomy, $wp_request_post );

		if ( $tag && ! WP_Load_Functions::is_wp_error( $tag ) ) {
			$tag = WP_Taxonomy_Functions::get_term( $tag['term_id'], $taxonomy );
		}

		if ( ! $tag || WP_Load_Functions::is_wp_error( $tag ) ) {
			$message    = __( 'An error has occurred. Please reload the page and try again.' );
			$error_code = 'error';

			if ( WP_Load_Functions::is_wp_error( $tag ) && $tag->get_error_message() ) {
				$message = $tag->get_error_message();
			}

			if ( WP_Load_Functions::is_wp_error( $tag ) && $tag->get_error_code() ) {
				$error_code = $tag->get_error_code();
			}

			$response->add(
				array(
					'what' => 'taxonomy',
					'data' => new WP_Error( $error_code, $message ),
				)
			);
			$response->send();
		}

		$wp_list_table = WP_Admin_List_Table_Functions::_get_list_table( 'WP_Terms_List_Table', array( 'screen' => $wp_request_post['screen'] ) );

		$level      = 0;
		$no_parents = '';

		if ( WP_Taxonomy_Functions::is_taxonomy_hierarchical( $taxonomy ) ) {
			$level = count( WP_Taxonomy_Functions::get_ancestors( $tag->term_id, $taxonomy, 'taxonomy' ) );
			ob_start();
			$wp_list_table->single_row( $tag, $level );
			$no_parents = ob_get_clean();
		}

		ob_start();
		$wp_list_table->single_row( $tag );
		$parents = ob_get_clean();

		require ABSPATH . 'wp-admin/includes/edit-tag-messages.php';

		$message = '';
		if ( isset( $messages[ $taxonomy_object->name ][1] ) ) {
			$message = $messages[ $taxonomy_object->name ][1];
		} elseif ( isset( $messages['_item'][1] ) ) {
			$message = $messages['_item'][1];
		}

		$response->add(
			array(
				'what'         => 'taxonomy',
				'data'         => $message,
				'supplemental' => array(
					'parents'   => $parents,
					'noparents' => $no_parents,
					'notice'    => $message,
				),
			)
		);

		$response->add(
			array(
				'what'         => 'term',
				'position'     => $level,
				'supplemental' => (array) $tag,
			)
		);

		$response->send();
	}

	/** @see wp_ajax_replyto_comment() */
	public static function wp_ajax_replyto_comment( &$wp_request_post, &$request_parameters, $action ) {
		if ( empty( $action ) ) {
			$action = 'replyto-comment';
		}

		check_ajax_referer( $action, '_ajax_nonce-replyto-comment' );

		$comment_post_id = (int) $wp_request_post['comment_post_ID'];
		$post            = \get_post( $comment_post_id );

		if ( ! $post ) {
			WP_Functions_Functions::wp_die( -1 );
		}

		if ( ! WP_Capabilities_Functions::current_user_can( 'edit_post', $comment_post_id ) ) {
			WP_Functions_Functions::wp_die( -1 );
		}

		if ( empty( $post->post_status ) ) {
			WP_Functions_Functions::wp_die( 1 );
		} elseif ( in_array( $post->post_status, array( 'draft', 'pending', 'trash' ), true ) ) {
			WP_Functions_Functions::wp_die( __( 'You cannot reply to a comment on a draft post.' ) );
		}

		$user = wp_get_current_user();

		if ( $user->exists() ) {
			$comment_author       = WP_Formatting_Functions::wp_slash( $user->display_name );
			$comment_author_email = WP_Formatting_Functions::wp_slash( $user->user_email );
			$comment_author_url   = WP_Formatting_Functions::wp_slash( $user->user_url );
			$user_id              = $user->ID;

			if ( WP_Capabilities_Functions::current_user_can( 'unfiltered_html' ) ) {
				if ( ! isset( $wp_request_post['_wp_unfiltered_html_comment'] ) ) {
					$wp_request_post['_wp_unfiltered_html_comment'] = '';
				}

				if ( wp_create_nonce( 'unfiltered-html-comment' ) !== $wp_request_post['_wp_unfiltered_html_comment'] ) {
					WP_Kses_Functions::kses_remove_filters(); // Start with a clean slate.
					WP_Kses_Functions::kses_init_filters();   // Set up the filters.
					WP_Plugin_Functions::remove_filter( 'pre_comment_content', 'wp_filter_post_kses' );
					WP_Plugin_Functions::add_filter( 'pre_comment_content', 'wp_filter_kses' );
				}
			}
		} else {
			WP_Functions_Functions::wp_die( __( 'Sorry, you must be logged in to reply to a comment.' ) );
		}

		$comment_content = trim( $wp_request_post['content'] );

		if ( '' === $comment_content ) {
			WP_Functions_Functions::wp_die( __( 'Please type your comment text.' ) );
		}

		$comment_type = isset( $wp_request_post['comment_type'] ) ? trim( $wp_request_post['comment_type'] ) : 'comment';

		/*
		 * Notes and reactions are only created through the REST API. The lowercase
		 * ASCII limit also catches spellings the case- and accent-insensitive
		 * collation would match.
		 */
		if (
			! preg_match( '/^[a-z0-9_-]+\z/', $comment_type ) ||
			in_array( $comment_type, array( 'note', 'reaction' ), true )
		) {
			WP_Functions_Functions::wp_die( -1 );
		}

		$comment_parent = 0;

		if ( isset( $wp_request_post['comment_ID'] ) ) {
			$comment_parent = WP_Load_Functions::absint( $wp_request_post['comment_ID'] );
		}

		// A comment on another post cannot be the parent.
		if ( $comment_parent ) {
			$parent = WP_Comment_Functions::get_comment( $comment_parent );

			if ( $parent && (int) $parent->comment_post_ID !== $comment_post_id ) {
				$comment_parent = 0;
			}
		}

		$comment_auto_approved = false;

		$commentdata = array(
			'comment_post_ID' => $comment_post_id,
		);

		$commentdata += compact(
			'comment_author',
			'comment_author_email',
			'comment_author_url',
			'comment_content',
			'comment_type',
			'comment_parent',
			'user_id'
		);

		// Automatically approve parent comment.
		if ( ! empty( $wp_request_post['approve_parent'] ) ) {
			$parent = WP_Comment_Functions::get_comment( $comment_parent );

			if ( $parent && '0' === $parent->comment_approved && (int) $parent->comment_post_ID === $comment_post_id ) {
				if ( ! WP_Capabilities_Functions::current_user_can( 'edit_comment', $parent->comment_ID ) ) {
					WP_Functions_Functions::wp_die( -1 );
				}

				if ( WP_Comment_Functions::wp_set_comment_status( $parent, 'approve' ) ) {
					$comment_auto_approved = true;
				}
			}
		}

		$comment_id = WP_Comment_Functions::wp_new_comment( $commentdata );

		if ( WP_Load_Functions::is_wp_error( $comment_id ) ) {
			WP_Functions_Functions::wp_die( $comment_id->get_error_message() );
		}

		$comment = WP_Comment_Functions::get_comment( $comment_id );

		if ( ! $comment ) {
			WP_Functions_Functions::wp_die( 1 );
		}

		$position = ( isset( $wp_request_post['position'] ) && (int) $wp_request_post['position'] ) ? (int) $wp_request_post['position'] : '-1';

		ob_start();
		if ( isset( $request_parameters['mode'] ) && 'dashboard' === $request_parameters['mode'] ) {
			WP_Admin_Dashboard_Functions::register_legacy_functions();
			\_wp_dashboard_recent_comments_row( $comment );
		} else {
			if ( isset( $request_parameters['mode'] ) && 'single' === $request_parameters['mode'] ) {
				$wp_list_table = WP_Admin_List_Table_Functions::_get_list_table( 'WP_Post_Comments_List_Table', array( 'screen' => 'edit-comments' ) );
			} else {
				$wp_list_table = WP_Admin_List_Table_Functions::_get_list_table( 'WP_Comments_List_Table', array( 'screen' => 'edit-comments' ) );
			}
			$wp_list_table->single_row( $comment );
		}
		$comment_list_item = ob_get_clean();

		$response_data = array(
			'what'     => 'comment',
			'id'       => $comment->comment_ID,
			'data'     => $comment_list_item,
			'position' => $position,
		);

		$counts = WP_Comment_Functions::wp_count_comments();

		$response_data['supplemental'] = array(
			'in_moderation'        => $counts->moderated,
			'i18n_comments_text'   => sprintf(
				/* translators: %s: Number of comments. */
				_n( '%s Comment', '%s Comments', $counts->approved ),
				WP_Functions_Functions::number_format_i18n( $counts->approved )
			),
			'i18n_moderation_text' => sprintf(
				/* translators: %s: Number of comments. */
				_n( '%s Comment in moderation', '%s Comments in moderation', $counts->moderated ),
				WP_Functions_Functions::number_format_i18n( $counts->moderated )
			),
		);

		if ( $comment_auto_approved ) {
			$response_data['supplemental']['parent_approved'] = $parent->comment_ID;
			$response_data['supplemental']['parent_post_id']  = $parent->comment_post_ID;
		}

		$response = new WP_Ajax_Response();
		$response->add( $response_data );
		$response->send();
	}

	/** @see wp_ajax_add_menu_item() */
	public static function wp_ajax_add_menu_item( &$wp_request_post ) {
		check_ajax_referer( 'add-menu_item', 'menu-settings-column-nonce' );

		if ( ! WP_Capabilities_Functions::current_user_can( 'edit_theme_options' ) ) {
			WP_Functions_Functions::wp_die( -1 );
		}

		require_once ABSPATH . 'wp-admin/includes/nav-menu.php';

		/*
		 * For performance reasons, we omit some object properties from the checklist.
		 * The following is a hacky way to restore them when adding non-custom items.
		 */
		$menu_items_data = array();

		foreach ( (array) $wp_request_post['menu-item'] as $menu_item_data ) {
			if (
				! empty( $menu_item_data['menu-item-type'] ) &&
				'custom' !== $menu_item_data['menu-item-type'] &&
				! empty( $menu_item_data['menu-item-object-id'] )
			) {
				switch ( $menu_item_data['menu-item-type'] ) {
					case 'post_type':
						$_object = \get_post( $menu_item_data['menu-item-object-id'] );
						break;

					case 'post_type_archive':
						$_object = \get_post_type_object( $menu_item_data['menu-item-object'] );
						break;

					case 'taxonomy':
						$_object = WP_Taxonomy_Functions::get_term( $menu_item_data['menu-item-object-id'], $menu_item_data['menu-item-object'] );
						break;
				}

				$_menu_items = array_map( 'wp_setup_nav_menu_item', array( $_object ) );
				$_menu_item  = reset( $_menu_items );

				// Restore the missing menu item properties.
				$menu_item_data['menu-item-description'] = $_menu_item->description;
			}

			$menu_items_data[] = $menu_item_data;
		}

		$item_ids = WP_Admin_Nav_Menu_Functions::wp_save_nav_menu_items( 0, $menu_items_data );
		if ( WP_Load_Functions::is_wp_error( $item_ids ) ) {
			WP_Functions_Functions::wp_die( 0 );
		}

		$menu_items = array();

		foreach ( (array) $item_ids as $menu_item_id ) {
			$menu_object = \get_post( $menu_item_id );

			if ( ! empty( $menu_object->ID ) ) {
				$menu_object        = WP_Nav_Menu_Functions::wp_setup_nav_menu_item( $menu_object );
				$menu_object->title = empty( $menu_object->title ) ? __( 'Menu Item' ) : $menu_object->title;
				$menu_object->label = $menu_object->title; // Don't show "(pending)" in ajax-added items.
				$menu_items[]       = $menu_object;
			}
		}

		/** This filter is documented in wp-admin/includes/nav-menu.php */
		$walker_class_name = apply_filters( 'wp_edit_nav_menu_walker', 'Walker_Nav_Menu_Edit', $wp_request_post['menu'] );

		if ( ! class_exists( $walker_class_name ) ) {
			WP_Functions_Functions::wp_die( 0 );
		}

		if ( ! empty( $menu_items ) ) {
			$args = array(
				'after'       => '',
				'before'      => '',
				'link_after'  => '',
				'link_before' => '',
				'walker'      => new $walker_class_name(),
			);

			echo WP_Nav_Menu_Template_Functions::walk_nav_menu_tree( $menu_items, 0, (object) $args );
		}

		WP_Functions_Functions::wp_die();
	}

	/** @see wp_ajax_menu_get_metabox() */
	public static function wp_ajax_menu_get_metabox( &$wp_request_post ) {
		if ( ! WP_Capabilities_Functions::current_user_can( 'edit_theme_options' ) ) {
			WP_Functions_Functions::wp_die( -1 );
		}

		require_once ABSPATH . 'wp-admin/includes/nav-menu.php';

		if ( isset( $wp_request_post['item-type'] ) && 'post_type' === $wp_request_post['item-type'] ) {
			$type     = 'posttype';
			$callback = 'wp_nav_menu_item_post_type_meta_box';
			$items    = (array) \get_post_types( array( 'show_in_nav_menus' => true ), 'object' );
		} elseif ( isset( $wp_request_post['item-type'] ) && 'taxonomy' === $wp_request_post['item-type'] ) {
			$type     = 'taxonomy';
			$callback = 'wp_nav_menu_item_taxonomy_meta_box';
			$items    = (array) WP_Taxonomy_Functions::get_taxonomies( array( 'show_ui' => true ), 'object' );
		}

		if ( ! empty( $wp_request_post['item-object'] ) && isset( $items[ $wp_request_post['item-object'] ] ) ) {
			$menus_meta_box_object = $items[ $wp_request_post['item-object'] ];

			/** This filter is documented in wp-admin/includes/nav-menu.php */
			$item = apply_filters( 'nav_menu_meta_box_object', $menus_meta_box_object );

			$box_args = array(
				'id'       => 'add-' . $item->name,
				'title'    => $item->labels->name,
				'callback' => $callback,
				'args'     => $item,
			);

			ob_start();
			$callback( null, $box_args );

			$markup = ob_get_clean();

			echo WP_Functions_Functions::wp_json_encode(
				array(
					'replace-id' => $type . '-' . $item->name,
					'markup'     => $markup,
				)
			);
		}

		WP_Functions_Functions::wp_die();
	}

	/** @see wp_ajax_menu_quick_search() */
	public static function wp_ajax_menu_quick_search( &$wp_request_post ) {
		if ( ! WP_Capabilities_Functions::current_user_can( 'edit_theme_options' ) ) {
			WP_Functions_Functions::wp_die( -1 );
		}

		require_once ABSPATH . 'wp-admin/includes/nav-menu.php';

		WP_Admin_Nav_Menu_Functions::_wp_ajax_menu_quick_search( $wp_request_post );

		WP_Functions_Functions::wp_die();
	}

	/** @see wp_ajax_image_editor() */
	public static function wp_ajax_image_editor( &$wp_request_post ) {
		$attachment_id = (int) $wp_request_post['postid'];

		if ( empty( $attachment_id ) || ! WP_Capabilities_Functions::current_user_can( 'edit_post', $attachment_id ) ) {
			WP_Functions_Functions::wp_die( -1 );
		}

		check_ajax_referer( "image_editor-$attachment_id" );
		WP_Admin_Image_Edit_Functions::register_legacy_functions();

		$message = false;

		switch ( $wp_request_post['do'] ) {
			case 'save':
				$message = WP_Admin_Image_Edit_Functions::wp_save_image( $attachment_id );
				if ( ! empty( $message->error ) ) {
					WP_Functions_Functions::wp_send_json_error( $message );
				}

				WP_Functions_Functions::wp_send_json_success( $message );
				break;
			case 'scale':
				$message = WP_Admin_Image_Edit_Functions::wp_save_image( $attachment_id );
				break;
			case 'restore':
				$message = WP_Admin_Image_Edit_Functions::wp_restore_image( $attachment_id );
				break;
		}

		ob_start();
		WP_Admin_Image_Edit_Functions::wp_image_editor( $attachment_id, $message );
		$html = ob_get_clean();

		if ( ! empty( $message->error ) ) {
			WP_Functions_Functions::wp_send_json_error(
				array(
					'message' => $message,
					'html'    => $html,
				)
			);
		}

		WP_Functions_Functions::wp_send_json_success(
			array(
				'message' => $message,
				'html'    => $html,
			)
		);
	}

	/** @see wp_ajax_get_revision_diffs() */
	public static function wp_ajax_get_revision_diffs( &$request_parameters ) {
		WP_Admin_Revision_Functions::register_legacy_functions();

		$post = \get_post( (int) $request_parameters['post_id'] );
		if ( ! $post ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		if ( ! WP_Capabilities_Functions::current_user_can( 'edit_post', $post->ID ) ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		// Really just pre-loading the cache here.
		$revisions = WP_Revision_Functions::wp_get_post_revisions( $post->ID, array( 'check_enabled' => false ) );
		if ( ! $revisions ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		$return = array();

		// Increase the script timeout limit to allow ample time for diff UI setup.
		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 5 * MINUTE_IN_SECONDS );
		}

		foreach ( $request_parameters['compare'] as $compare_key ) {
			list( $compare_from, $compare_to ) = explode( ':', $compare_key ); // from:to

			$return[] = array(
				'id'     => $compare_key,
				'fields' => WP_Admin_Revision_Functions::wp_get_revision_ui_diff( $post, $compare_from, $compare_to ),
			);
		}
		WP_Functions_Functions::wp_send_json_success( $return );
	}

	/** @see wp_ajax_install_theme() */
	public static function wp_ajax_install_theme( &$wp_dependency_wp_filesystem, &$wp_request_post ) {
		check_ajax_referer( 'updates' );

		if ( empty( $wp_request_post['slug'] ) ) {
			WP_Functions_Functions::wp_send_json_error(
				array(
					'slug'         => '',
					'errorCode'    => 'no_theme_specified',
					'errorMessage' => __( 'No theme specified.' ),
				)
			);
		}

		$slug = WP_Formatting_Functions::sanitize_key( WP_Formatting_Functions::wp_unslash( $wp_request_post['slug'] ) );

		$status = array(
			'install' => 'theme',
			'slug'    => $slug,
		);

		if ( ! WP_Capabilities_Functions::current_user_can( 'install_themes' ) ) {
			$status['errorMessage'] = __( 'Sorry, you are not allowed to install themes on this site.' );
			WP_Functions_Functions::wp_send_json_error( $status );
		}

		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		WP_Admin_Theme_Functions::register_legacy_functions();

		$api = WP_Admin_Theme_Functions::themes_api(
			'theme_information',
			array(
				'slug'   => $slug,
				'fields' => array( 'sections' => false ),
			)
		);

		if ( WP_Load_Functions::is_wp_error( $api ) ) {
			$status['errorMessage'] = $api->get_error_message();
			WP_Functions_Functions::wp_send_json_error( $status );
		}

		$skin     = new WP_Ajax_Upgrader_Skin();
		$upgrader = new Theme_Upgrader( $skin );
		$result   = $upgrader->install( $api->download_link );

		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			$status['debug'] = $skin->get_upgrade_messages();
		}

		if ( WP_Load_Functions::is_wp_error( $result ) ) {
			$status['errorCode']    = $result->get_error_code();
			$status['errorMessage'] = $result->get_error_message();
			WP_Functions_Functions::wp_send_json_error( $status );
		} elseif ( WP_Load_Functions::is_wp_error( $skin->result ) ) {
			$status['errorCode']    = $skin->result->get_error_code();
			$status['errorMessage'] = $skin->result->get_error_message();
			WP_Functions_Functions::wp_send_json_error( $status );
		} elseif ( $skin->get_errors()->has_errors() ) {
			$status['errorMessage'] = $skin->get_error_messages();
			WP_Functions_Functions::wp_send_json_error( $status );
		} elseif ( is_null( $result ) ) {
			$wp_filesystem =& $wp_dependency_wp_filesystem;

			$status['errorCode']    = 'unable_to_connect_to_filesystem';
			$status['errorMessage'] = __( 'Unable to connect to the filesystem. Please confirm your credentials.' );

			// Pass through the error from WP_Filesystem if one was raised.
			if ( $wp_filesystem instanceof WP_Filesystem_Base && WP_Load_Functions::is_wp_error( $wp_filesystem->errors ) && $wp_filesystem->errors->has_errors() ) {
				$status['errorMessage'] = WP_Formatting_Functions::esc_html( $wp_filesystem->errors->get_error_message() );
			}

			WP_Functions_Functions::wp_send_json_error( $status );
		}

		$status['themeName'] = WP_Theme_Functions::wp_get_theme( $slug )->get( 'Name' );

		if ( WP_Capabilities_Functions::current_user_can( 'switch_themes' ) ) {
			if ( WP_Load_Functions::is_multisite() ) {
				$status['activateUrl'] = WP_Functions_Functions::add_query_arg(
					array(
						'action'   => 'enable',
						'_wpnonce' => wp_create_nonce( 'enable-theme_' . $slug ),
						'theme'    => $slug,
					),
					WP_Link_Template_Functions::network_admin_url( 'themes.php' )
				);
			} else {
				$status['activateUrl'] = WP_Functions_Functions::add_query_arg(
					array(
						'action'     => 'activate',
						'_wpnonce'   => wp_create_nonce( 'switch-theme_' . $slug ),
						'stylesheet' => $slug,
					),
					WP_Link_Template_Functions::admin_url( 'themes.php' )
				);
			}
		}

		$theme                = WP_Theme_Functions::wp_get_theme( $slug );
		$status['blockTheme'] = $theme->is_block_theme();

		if ( ! WP_Load_Functions::is_multisite() && WP_Capabilities_Functions::current_user_can( 'edit_theme_options' ) && WP_Capabilities_Functions::current_user_can( 'customize' ) ) {
			$status['customizeUrl'] = WP_Functions_Functions::add_query_arg(
				array(
					'return' => urlencode( WP_Link_Template_Functions::network_admin_url( 'theme-install.php', 'relative' ) ),
				),
				WP_Theme_Functions::wp_customize_url( $slug )
			);
		}

		/*
		 * See WP_Theme_Install_List_Table::_get_theme_status() if we wanted to check
		 * on post-installation status.
		 */
		WP_Functions_Functions::wp_send_json_success( $status );
	}

	/** @see wp_ajax_update_theme() */
	public static function wp_ajax_update_theme( &$wp_dependency_wp_filesystem, &$wp_request_post ) {
		check_ajax_referer( 'updates' );

		if ( empty( $wp_request_post['slug'] ) ) {
			WP_Functions_Functions::wp_send_json_error(
				array(
					'slug'         => '',
					'errorCode'    => 'no_theme_specified',
					'errorMessage' => __( 'No theme specified.' ),
				)
			);
		}

		$stylesheet = preg_replace( '/[^A-z0-9_\-]/', '', WP_Formatting_Functions::wp_unslash( $wp_request_post['slug'] ) );
		$status     = array(
			'update'     => 'theme',
			'slug'       => $stylesheet,
			'oldVersion' => '',
			'newVersion' => '',
		);

		if ( ! WP_Capabilities_Functions::current_user_can( 'update_themes' ) ) {
			$status['errorMessage'] = __( 'Sorry, you are not allowed to update themes for this site.' );
			WP_Functions_Functions::wp_send_json_error( $status );
		}

		$theme = WP_Theme_Functions::wp_get_theme( $stylesheet );
		if ( $theme->exists() ) {
			$status['oldVersion'] = $theme->get( 'Version' );
		}

		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

		$current = WP_Option_Functions::get_site_transient( 'update_themes' );
		if ( empty( $current ) ) {
			WP_Update_Functions::wp_update_themes();
		}

		$skin     = new WP_Ajax_Upgrader_Skin();
		$upgrader = new Theme_Upgrader( $skin );
		$result   = $upgrader->bulk_upgrade( array( $stylesheet ) );

		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			$status['debug'] = $skin->get_upgrade_messages();
		}

		if ( WP_Load_Functions::is_wp_error( $skin->result ) ) {
			$status['errorCode']    = $skin->result->get_error_code();
			$status['errorMessage'] = $skin->result->get_error_message();
			WP_Functions_Functions::wp_send_json_error( $status );
		} elseif ( $skin->get_errors()->has_errors() ) {
			$status['errorMessage'] = $skin->get_error_messages();
			WP_Functions_Functions::wp_send_json_error( $status );
		} elseif ( is_array( $result ) && ! empty( $result[ $stylesheet ] ) ) {

			// Theme is already at the latest version.
			if ( true === $result[ $stylesheet ] ) {
				$status['errorMessage'] = $upgrader->strings['up_to_date'];
				WP_Functions_Functions::wp_send_json_error( $status );
			}

			$theme = WP_Theme_Functions::wp_get_theme( $stylesheet );
			if ( $theme->exists() ) {
				$status['newVersion'] = $theme->get( 'Version' );
			}

			WP_Functions_Functions::wp_send_json_success( $status );
		} elseif ( false === $result ) {
			$wp_filesystem =& $wp_dependency_wp_filesystem;

			$status['errorCode']    = 'unable_to_connect_to_filesystem';
			$status['errorMessage'] = __( 'Unable to connect to the filesystem. Please confirm your credentials.' );

			// Pass through the error from WP_Filesystem if one was raised.
			if ( $wp_filesystem instanceof WP_Filesystem_Base && WP_Load_Functions::is_wp_error( $wp_filesystem->errors ) && $wp_filesystem->errors->has_errors() ) {
				$status['errorMessage'] = WP_Formatting_Functions::esc_html( $wp_filesystem->errors->get_error_message() );
			}

			WP_Functions_Functions::wp_send_json_error( $status );
		}

		// An unhandled error occurred.
		$status['errorMessage'] = __( 'Theme update failed.' );
		WP_Functions_Functions::wp_send_json_error( $status );
	}

	/** @see wp_ajax_delete_theme() */
	public static function wp_ajax_delete_theme( &$wp_dependency_wp_filesystem, &$wp_request_post ) {
		check_ajax_referer( 'updates' );

		if ( empty( $wp_request_post['slug'] ) ) {
			WP_Functions_Functions::wp_send_json_error(
				array(
					'slug'         => '',
					'errorCode'    => 'no_theme_specified',
					'errorMessage' => __( 'No theme specified.' ),
				)
			);
		}

		$stylesheet = preg_replace( '/[^A-z0-9_\-]/', '', WP_Formatting_Functions::wp_unslash( $wp_request_post['slug'] ) );
		$status     = array(
			'delete' => 'theme',
			'slug'   => $stylesheet,
		);

		if ( ! WP_Capabilities_Functions::current_user_can( 'delete_themes' ) ) {
			$status['errorMessage'] = __( 'Sorry, you are not allowed to delete themes on this site.' );
			WP_Functions_Functions::wp_send_json_error( $status );
		}

		if ( ! WP_Theme_Functions::wp_get_theme( $stylesheet )->exists() ) {
			$status['errorMessage'] = __( 'The requested theme does not exist.' );
			WP_Functions_Functions::wp_send_json_error( $status );
		}

		// Check filesystem credentials. `delete_theme()` will bail otherwise.
		$url = WP_Functions_Functions::wp_nonce_url( 'themes.php?action=delete&stylesheet=' . urlencode( $stylesheet ), 'delete-theme_' . $stylesheet );

		ob_start();
		$credentials = WP_Admin_File_Functions::request_filesystem_credentials( $url );
		ob_end_clean();

		if ( false === $credentials || ! WP_Admin_File_Functions::WP_Filesystem( $credentials ) ) {
			$wp_filesystem =& $wp_dependency_wp_filesystem;

			$status['errorCode']    = 'unable_to_connect_to_filesystem';
			$status['errorMessage'] = __( 'Unable to connect to the filesystem. Please confirm your credentials.' );

			// Pass through the error from WP_Filesystem if one was raised.
			if ( $wp_filesystem instanceof WP_Filesystem_Base && WP_Load_Functions::is_wp_error( $wp_filesystem->errors ) && $wp_filesystem->errors->has_errors() ) {
				$status['errorMessage'] = WP_Formatting_Functions::esc_html( $wp_filesystem->errors->get_error_message() );
			}

			WP_Functions_Functions::wp_send_json_error( $status );
		}

		WP_Admin_Theme_Functions::register_legacy_functions();

		$result = \delete_theme( $stylesheet );

		if ( WP_Load_Functions::is_wp_error( $result ) ) {
			$status['errorMessage'] = $result->get_error_message();
			WP_Functions_Functions::wp_send_json_error( $status );
		} elseif ( false === $result ) {
			$status['errorMessage'] = __( 'Theme could not be deleted.' );
			WP_Functions_Functions::wp_send_json_error( $status );
		}

		WP_Functions_Functions::wp_send_json_success( $status );
	}

	/** @see wp_ajax_install_plugin() */
	public static function wp_ajax_install_plugin( &$wp_dependency_wp_filesystem, &$wp_request_post ) {
		check_ajax_referer( 'updates' );

		if ( empty( $wp_request_post['slug'] ) ) {
			WP_Functions_Functions::wp_send_json_error(
				array(
					'slug'         => '',
					'errorCode'    => 'no_plugin_specified',
					'errorMessage' => __( 'No plugin specified.' ),
				)
			);
		}

		$status = array(
			'install' => 'plugin',
			'slug'    => WP_Formatting_Functions::sanitize_key( WP_Formatting_Functions::wp_unslash( $wp_request_post['slug'] ) ),
		);

		if ( ! WP_Capabilities_Functions::current_user_can( 'install_plugins' ) ) {
			$status['errorMessage'] = __( 'Sorry, you are not allowed to install plugins on this site.' );
			WP_Functions_Functions::wp_send_json_error( $status );
		}

		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		WP_Admin_Plugin_Install_Functions::register_legacy_functions();

		$api = WP_Admin_Plugin_Install_Functions::plugins_api(
			'plugin_information',
			array(
				'slug'   => WP_Formatting_Functions::sanitize_key( WP_Formatting_Functions::wp_unslash( $wp_request_post['slug'] ) ),
				'fields' => array(
					'sections' => false,
				),
			)
		);

		if ( WP_Load_Functions::is_wp_error( $api ) ) {
			$status['errorMessage'] = $api->get_error_message();
			WP_Functions_Functions::wp_send_json_error( $status );
		}

		$status['pluginName'] = $api->name;

		$skin     = new WP_Ajax_Upgrader_Skin();
		$upgrader = new Plugin_Upgrader( $skin );
		$result   = $upgrader->install( $api->download_link );

		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			$status['debug'] = $skin->get_upgrade_messages();
		}

		if ( WP_Load_Functions::is_wp_error( $result ) ) {
			$status['errorCode']    = $result->get_error_code();
			$status['errorMessage'] = $result->get_error_message();
			WP_Functions_Functions::wp_send_json_error( $status );
		} elseif ( WP_Load_Functions::is_wp_error( $skin->result ) ) {
			$status['errorCode']    = $skin->result->get_error_code();
			$status['errorMessage'] = $skin->result->get_error_message();
			WP_Functions_Functions::wp_send_json_error( $status );
		} elseif ( $skin->get_errors()->has_errors() ) {
			$status['errorMessage'] = $skin->get_error_messages();
			WP_Functions_Functions::wp_send_json_error( $status );
		} elseif ( is_null( $result ) ) {
			$wp_filesystem =& $wp_dependency_wp_filesystem;

			$status['errorCode']    = 'unable_to_connect_to_filesystem';
			$status['errorMessage'] = __( 'Unable to connect to the filesystem. Please confirm your credentials.' );

			// Pass through the error from WP_Filesystem if one was raised.
			if ( $wp_filesystem instanceof WP_Filesystem_Base && WP_Load_Functions::is_wp_error( $wp_filesystem->errors ) && $wp_filesystem->errors->has_errors() ) {
				$status['errorMessage'] = WP_Formatting_Functions::esc_html( $wp_filesystem->errors->get_error_message() );
			}

			WP_Functions_Functions::wp_send_json_error( $status );
		}

		$install_status = \install_plugin_install_status( $api );
		$pagenow        = isset( $wp_request_post['pagenow'] ) ? WP_Formatting_Functions::sanitize_key( $wp_request_post['pagenow'] ) : '';

		// If installation request is coming from import page, do not return network activation link.
		$plugins_url = ( 'import' === $pagenow ) ? WP_Link_Template_Functions::admin_url( 'plugins.php' ) : WP_Link_Template_Functions::network_admin_url( 'plugins.php' );

		if ( WP_Capabilities_Functions::current_user_can( 'activate_plugin', $install_status['file'] ) && WP_Admin_Plugin_Functions::is_plugin_inactive( $install_status['file'] ) ) {
			$status['activateUrl'] = WP_Functions_Functions::add_query_arg(
				array(
					'_wpnonce' => wp_create_nonce( 'activate-plugin_' . $install_status['file'] ),
					'action'   => 'activate',
					'plugin'   => $install_status['file'],
				),
				$plugins_url
			);
		}

		if ( WP_Load_Functions::is_multisite() && WP_Capabilities_Functions::current_user_can( 'manage_network_plugins' ) && 'import' !== $pagenow ) {
			$status['activateUrl'] = WP_Functions_Functions::add_query_arg( array( 'networkwide' => 1 ), $status['activateUrl'] );
		}

		WP_Functions_Functions::wp_send_json_success( $status );
	}

	/** @see wp_ajax_update_plugin() */
	public static function wp_ajax_update_plugin( &$wp_dependency_wp_filesystem, &$wp_request_post ) {
		check_ajax_referer( 'updates' );

		if ( empty( $wp_request_post['plugin'] ) || empty( $wp_request_post['slug'] ) ) {
			WP_Functions_Functions::wp_send_json_error(
				array(
					'slug'         => '',
					'errorCode'    => 'no_plugin_specified',
					'errorMessage' => __( 'No plugin specified.' ),
				)
			);
		}

		$plugin = WP_Plugin_Functions::plugin_basename( WP_Formatting_Functions::sanitize_text_field( WP_Formatting_Functions::wp_unslash( $wp_request_post['plugin'] ) ) );

		$status = array(
			'update'     => 'plugin',
			'slug'       => WP_Formatting_Functions::sanitize_key( WP_Formatting_Functions::wp_unslash( $wp_request_post['slug'] ) ),
			'oldVersion' => '',
			'newVersion' => '',
		);

		if ( ! WP_Capabilities_Functions::current_user_can( 'update_plugins' ) || 0 !== WP_Functions_Functions::validate_file( $plugin ) ) {
			$status['errorMessage'] = __( 'Sorry, you are not allowed to update plugins for this site.' );
			WP_Functions_Functions::wp_send_json_error( $status );
		}

		$plugin_data          = WP_Admin_Plugin_Functions::get_plugin_data( WP_PLUGIN_DIR . '/' . $plugin );
		$status['plugin']     = $plugin;
		$status['pluginName'] = $plugin_data['Name'];

		if ( $plugin_data['Version'] ) {
			/* translators: %s: Plugin version. */
			$status['oldVersion'] = sprintf( __( 'Version %s' ), $plugin_data['Version'] );
		}

		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

		WP_Update_Functions::wp_update_plugins();

		$skin     = new WP_Ajax_Upgrader_Skin();
		$upgrader = new Plugin_Upgrader( $skin );
		$result   = $upgrader->bulk_upgrade( array( $plugin ) );

		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			$status['debug'] = $skin->get_upgrade_messages();
		}

		if ( WP_Load_Functions::is_wp_error( $skin->result ) ) {
			$status['errorCode']    = $skin->result->get_error_code();
			$status['errorMessage'] = $skin->result->get_error_message();
			WP_Functions_Functions::wp_send_json_error( $status );
		} elseif ( $skin->get_errors()->has_errors() ) {
			$status['errorMessage'] = $skin->get_error_messages();
			WP_Functions_Functions::wp_send_json_error( $status );
		} elseif ( is_array( $result ) && ! empty( $result[ $plugin ] ) ) {

			/*
			 * Plugin is already at the latest version.
			 *
			 * This may also be the return value if the `update_plugins` site transient is empty,
			 * e.g. when you update two plugins in quick succession before the transient repopulates.
			 *
			 * Preferably something can be done to ensure `update_plugins` isn't empty.
			 * For now, surface some sort of error here.
			 */
			if ( true === $result[ $plugin ] ) {
				$status['errorMessage'] = $upgrader->strings['up_to_date'];
				WP_Functions_Functions::wp_send_json_error( $status );
			}

			$plugin_data = WP_Admin_Plugin_Functions::get_plugins( '/' . $result[ $plugin ]['destination_name'] );
			$plugin_data = reset( $plugin_data );

			if ( $plugin_data['Version'] ) {
				/* translators: %s: Plugin version. */
				$status['newVersion'] = sprintf( __( 'Version %s' ), $plugin_data['Version'] );
			}

			WP_Functions_Functions::wp_send_json_success( $status );
		} elseif ( false === $result ) {
			$wp_filesystem =& $wp_dependency_wp_filesystem;

			$status['errorCode']    = 'unable_to_connect_to_filesystem';
			$status['errorMessage'] = __( 'Unable to connect to the filesystem. Please confirm your credentials.' );

			// Pass through the error from WP_Filesystem if one was raised.
			if ( $wp_filesystem instanceof WP_Filesystem_Base && WP_Load_Functions::is_wp_error( $wp_filesystem->errors ) && $wp_filesystem->errors->has_errors() ) {
				$status['errorMessage'] = WP_Formatting_Functions::esc_html( $wp_filesystem->errors->get_error_message() );
			}

			WP_Functions_Functions::wp_send_json_error( $status );
		}

		// An unhandled error occurred.
		$status['errorMessage'] = __( 'Plugin update failed.' );
		WP_Functions_Functions::wp_send_json_error( $status );
	}

	/** Registers the public functions declared by ajax-actions.php. */
	public static function register_legacy_functions(): void {
		static $registered = false;

		if ( $registered ) {
			return;
		}

		$registered = true;

		/**
		 * Handles the Heartbeat API in the no-privilege context via AJAX.
		 *
		 * Runs when the user is not logged in.
		 *
		 * @since 3.6.0
		 */
		function wp_ajax_nopriv_heartbeat() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_nopriv_heartbeat( $_POST );
		}

		/**
		 * Handles fetching a list table via AJAX.
		 *
		 * @since 3.1.0
		 */
		function wp_ajax_fetch_list() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_fetch_list( $_GET );
		}

		/**
		 * Handles tag search via AJAX.
		 *
		 * @since 3.1.0
		 */
		function wp_ajax_ajax_tag_search() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_ajax_tag_search( $_GET );
		}

		/**
		 * Handles image editor previews via AJAX.
		 *
		 * @since 3.1.0
		 */
		function wp_ajax_imgedit_preview() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_imgedit_preview( $_GET );
		}

		/**
		 * Handles oEmbed caching via AJAX.
		 *
		 * @since 3.1.0
		 *
		 * @global WP_Embed $wp_embed WordPress Embed object.
		 */
		function wp_ajax_oembed_cache() {
			global $wp_embed;

			return WP_Admin_Ajax_Actions_Functions::wp_ajax_oembed_cache( $wp_embed, $_GET );
		}

		/**
		 * Handles user autocomplete via AJAX.
		 *
		 * @since 3.4.0
		 * @since 7.1.0 The search term is now sanitized, and a missing, non-string,
		 *              or empty term results in a `0` response instead of an empty array.
		 *
		 * @return never
		 */
		function wp_ajax_autocomplete_user() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_autocomplete_user( $_REQUEST );
		}

		/**
		 * Handles Ajax requests for community events
		 *
		 * @since 4.8.0
		 */
		function wp_ajax_get_community_events() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_get_community_events( $_POST );
		}

		/**
		 * Handles dashboard widgets via AJAX.
		 *
		 * @since 3.4.0
		 */
		function wp_ajax_dashboard_widgets() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_dashboard_widgets( $_GET );
		}

		/**
		 * Handles Customizer preview logged-in status via AJAX.
		 *
		 * @since 3.4.0
		 */
		function wp_ajax_logged_in() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_logged_in();
		}

		/**
		 * Sends back current comment total and new page links if they need to be updated.
		 *
		 * Contrary to normal success Ajax response ("1"), die with time() on success.
		 *
		 * @since 2.7.0
		 * @access private
		 *
		 * @param int $comment_id Comment ID.
		 * @param int $delta      Optional. Change in the number of total comments. Default -1.
		 */
		function _wp_ajax_delete_comment_response( $comment_id, $delta = -1 ) {
			return WP_Admin_Ajax_Actions_Functions::_wp_ajax_delete_comment_response( $_POST, $comment_id, $delta );
		}

		/**
		 * Handles adding a hierarchical term via AJAX.
		 *
		 * @since 3.1.0
		 * @access private
		 */
		function _wp_ajax_add_hierarchical_term() {
			return WP_Admin_Ajax_Actions_Functions::_wp_ajax_add_hierarchical_term( $_POST );
		}

		/**
		 * Handles deleting a comment via AJAX.
		 *
		 * @since 3.1.0
		 */
		function wp_ajax_delete_comment() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_delete_comment( $_POST );
		}

		/**
		 * Handles deleting a tag via AJAX.
		 *
		 * @since 3.1.0
		 */
		function wp_ajax_delete_tag() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_delete_tag( $_POST );
		}

		/**
		 * Handles deleting a link via AJAX.
		 *
		 * @since 3.1.0
		 */
		function wp_ajax_delete_link() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_delete_link( $_POST );
		}

		/**
		 * Handles deleting meta via AJAX.
		 *
		 * @since 3.1.0
		 */
		function wp_ajax_delete_meta() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_delete_meta( $_POST );
		}

		/**
		 * Handles deleting a post via AJAX.
		 *
		 * @since 3.1.0
		 *
		 * @param string $action Action to perform.
		 */
		function wp_ajax_delete_post( $action ) {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_delete_post( $_POST, $action );
		}

		/**
		 * Handles sending a post to the Trash via AJAX.
		 *
		 * @since 3.1.0
		 *
		 * @param string $action Action to perform.
		 */
		function wp_ajax_trash_post( $action ) {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_trash_post( $_POST, $action );
		}

		/**
		 * Handles restoring a post from the Trash via AJAX.
		 *
		 * @since 3.1.0
		 *
		 * @param string $action Action to perform.
		 */
		function wp_ajax_untrash_post( $action ) {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_untrash_post( $action );
		}

		/**
		 * Handles deleting a page via AJAX.
		 *
		 * @since 3.1.0
		 *
		 * @param string $action Action to perform.
		 */
		function wp_ajax_delete_page( $action ) {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_delete_page( $_POST, $action );
		}

		/**
		 * Handles dimming a comment via AJAX.
		 *
		 * @since 3.1.0
		 */
		function wp_ajax_dim_comment() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_dim_comment( $_POST );
		}

		/**
		 * Handles adding a link category via AJAX.
		 *
		 * @since 3.1.0
		 *
		 * @param string $action Action to perform.
		 */
		function wp_ajax_add_link_category( $action ) {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_add_link_category( $_POST, $action );
		}

		/**
		 * Handles adding a tag via AJAX.
		 *
		 * @since 3.1.0
		 */
		function wp_ajax_add_tag() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_add_tag( $_POST );
		}

		/**
		 * Handles getting a tagcloud via AJAX.
		 *
		 * @since 3.1.0
		 */
		function wp_ajax_get_tagcloud() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_get_tagcloud( $_POST );
		}

		/**
		 * Handles getting comments via AJAX.
		 *
		 * @since 3.1.0
		 *
		 * @global int $post_id Post ID.
		 *
		 * @param string $action Action to perform.
		 */
		function wp_ajax_get_comments( $action ) {
			global $post_id;

			return WP_Admin_Ajax_Actions_Functions::wp_ajax_get_comments( $post_id, $_REQUEST, $action );
		}

		/**
		 * Handles replying to a comment via AJAX.
		 *
		 * @since 3.1.0
		 *
		 * @param string $action Action to perform.
		 */
		function wp_ajax_replyto_comment( $action ) {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_replyto_comment( $_POST, $_REQUEST, $action );
		}

		/**
		 * Handles editing a comment via AJAX.
		 *
		 * @since 3.1.0
		 */
		function wp_ajax_edit_comment() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_edit_comment( $_POST );
		}

		/**
		 * Handles adding a menu item via AJAX.
		 *
		 * @since 3.1.0
		 */
		function wp_ajax_add_menu_item() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_add_menu_item( $_POST );
		}

		/**
		 * Handles adding meta via AJAX.
		 *
		 * @since 3.1.0
		 */
		function wp_ajax_add_meta() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_add_meta( $_POST );
		}

		/**
		 * Handles adding a user via AJAX.
		 *
		 * @since 3.1.0
		 *
		 * @param string $action Action to perform.
		 */
		function wp_ajax_add_user( $action ) {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_add_user( $action );
		}

		/**
		 * Handles closed post boxes via AJAX.
		 *
		 * @since 3.1.0
		 */
		function wp_ajax_closed_postboxes() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_closed_postboxes( $_POST );
		}

		/**
		 * Handles hidden columns via AJAX.
		 *
		 * @since 3.1.0
		 */
		function wp_ajax_hidden_columns() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_hidden_columns( $_POST );
		}

		/**
		 * Handles the meta box reordering setting via Ajax.
		 *
		 * @since 7.2.0
		 */
		function wp_ajax_meta_box_reordering() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_meta_box_reordering( $_POST );
		}

		/**
		 * Handles updating whether to display the welcome panel via AJAX.
		 *
		 * @since 3.1.0
		 */
		function wp_ajax_update_welcome_panel() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_update_welcome_panel( $_POST );
		}

		/**
		 * Handles for retrieving menu meta boxes via AJAX.
		 *
		 * @since 3.1.0
		 */
		function wp_ajax_menu_get_metabox() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_menu_get_metabox( $_POST );
		}

		/**
		 * Handles internal linking via AJAX.
		 *
		 * @since 3.1.0
		 */
		function wp_ajax_wp_link_ajax() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_wp_link_ajax( $_POST );
		}

		/**
		 * Handles saving menu locations via AJAX.
		 *
		 * @since 3.1.0
		 */
		function wp_ajax_menu_locations_save() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_menu_locations_save( $_POST );
		}

		/**
		 * Handles saving the meta box order via AJAX.
		 *
		 * @since 3.1.0
		 */
		function wp_ajax_meta_box_order() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_meta_box_order( $_POST );
		}

		/**
		 * Handles menu quick searching via AJAX.
		 *
		 * @since 3.1.0
		 */
		function wp_ajax_menu_quick_search() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_menu_quick_search( $_POST );
		}

		/**
		 * Handles retrieving a permalink via AJAX.
		 *
		 * @since 3.1.0
		 */
		function wp_ajax_get_permalink() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_get_permalink( $_POST );
		}

		/**
		 * Handles retrieving a sample permalink via AJAX.
		 *
		 * @since 3.1.0
		 */
		function wp_ajax_sample_permalink() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_sample_permalink( $_POST );
		}

		/**
		 * Handles Quick Edit saving a post from a list table via AJAX.
		 *
		 * @since 3.1.0
		 *
		 * @global string $mode List table view mode.
		 */
		function wp_ajax_inline_save() {
			global $mode;

			return WP_Admin_Ajax_Actions_Functions::wp_ajax_inline_save( $mode, $_POST );
		}

		/**
		 * Handles Quick Edit saving for a term via AJAX.
		 *
		 * @since 3.1.0
		 */
		function wp_ajax_inline_save_tax() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_inline_save_tax( $_POST );
		}

		/**
		 * Handles querying posts for the Find Posts modal via AJAX.
		 *
		 * @see window.findPosts
		 *
		 * @since 3.1.0
		 */
		function wp_ajax_find_posts() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_find_posts( $_POST );
		}

		/**
		 * Handles saving the widgets order via AJAX.
		 *
		 * @since 3.1.0
		 */
		function wp_ajax_widgets_order() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_widgets_order( $_POST );
		}

		/**
		 * Handles saving a widget via AJAX.
		 *
		 * @since 3.1.0
		 *
		 * @global array $wp_registered_widgets         Registered widgets.
		 * @global array $wp_registered_widget_controls Registered widget controls.
		 * @global array $wp_registered_widget_updates  Registered widget updates.
		 */
		function wp_ajax_save_widget() {
			global $wp_registered_widgets, $wp_registered_widget_controls, $wp_registered_widget_updates;

			return WP_Admin_Ajax_Actions_Functions::wp_ajax_save_widget( $wp_registered_widgets, $wp_registered_widget_controls, $wp_registered_widget_updates, $_POST );
		}

		/**
		 * Handles updating a widget via AJAX.
		 *
		 * @since 3.9.0
		 *
		 * @global WP_Customize_Manager $wp_customize Customizer manager object.
		 */
		function wp_ajax_update_widget() {
			global $wp_customize;

			return WP_Admin_Ajax_Actions_Functions::wp_ajax_update_widget( $wp_customize );
		}

		/**
		 * Handles removing inactive widgets via AJAX.
		 *
		 * @since 4.4.0
		 */
		function wp_ajax_delete_inactive_widgets() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_delete_inactive_widgets( $_POST );
		}

		/**
		 * Handles creating missing image sub-sizes for just uploaded images via AJAX.
		 *
		 * @since 5.3.0
		 */
		function wp_ajax_media_create_image_subsizes() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_media_create_image_subsizes( $_POST );
		}

		/**
		 * Handles uploading attachments via AJAX.
		 *
		 * @since 3.3.0
		 */
		function wp_ajax_upload_attachment() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_upload_attachment( $_FILES, $_REQUEST );
		}

		/**
		 * Handles image editing via AJAX.
		 *
		 * @since 3.1.0
		 */
		function wp_ajax_image_editor() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_image_editor( $_POST );
		}

		/**
		 * Handles setting the featured image via AJAX.
		 *
		 * @since 3.1.0
		 */
		function wp_ajax_set_post_thumbnail() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_set_post_thumbnail( $_REQUEST, $_POST );
		}

		/**
		 * Handles retrieving HTML for the featured image via AJAX.
		 *
		 * @since 4.6.0
		 */
		function wp_ajax_get_post_thumbnail_html() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_get_post_thumbnail_html( $_POST );
		}

		/**
		 * Handles setting the featured image for an attachment via AJAX.
		 *
		 * @since 4.0.0
		 *
		 * @see set_post_thumbnail()
		 */
		function wp_ajax_set_attachment_thumbnail() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_set_attachment_thumbnail( $_POST );
		}

		/**
		 * Handles formatting a date via AJAX.
		 *
		 * @since 3.1.0
		 */
		function wp_ajax_date_format() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_date_format( $_POST );
		}

		/**
		 * Handles formatting a time via AJAX.
		 *
		 * @since 3.1.0
		 */
		function wp_ajax_time_format() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_time_format( $_POST );
		}

		/**
		 * Handles saving posts from the fullscreen editor via AJAX.
		 *
		 * @since 3.1.0
		 * @deprecated 4.3.0
		 */
		function wp_ajax_wp_fullscreen_save_post() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_wp_fullscreen_save_post( $_POST );
		}

		/**
		 * Handles removing a post lock via AJAX.
		 *
		 * @since 3.1.0
		 */
		function wp_ajax_wp_remove_post_lock() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_wp_remove_post_lock( $_POST );
		}

		/**
		 * Handles dismissing a WordPress pointer via AJAX.
		 *
		 * @since 3.1.0
		 */
		function wp_ajax_dismiss_wp_pointer() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_dismiss_wp_pointer( $_POST );
		}

		/**
		 * Handles getting an attachment via AJAX.
		 *
		 * @since 3.5.0
		 */
		function wp_ajax_get_attachment() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_get_attachment( $_REQUEST );
		}

		/**
		 * Handles querying attachments via AJAX.
		 *
		 * @since 3.5.0
		 */
		function wp_ajax_query_attachments() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_query_attachments( $_REQUEST );
		}

		/**
		 * Handles updating attachment attributes via AJAX.
		 *
		 * @since 3.5.0
		 */
		function wp_ajax_save_attachment() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_save_attachment( $_REQUEST );
		}

		/**
		 * Handles saving backward compatible attachment attributes via AJAX.
		 *
		 * @since 3.5.0
		 */
		function wp_ajax_save_attachment_compat() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_save_attachment_compat( $_REQUEST );
		}

		/**
		 * Handles saving the attachment order via AJAX.
		 *
		 * @since 3.5.0
		 */
		function wp_ajax_save_attachment_order() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_save_attachment_order( $_REQUEST );
		}

		/**
		 * Handles sending an attachment to the editor via AJAX.
		 *
		 * Generates the HTML to send an attachment to the editor.
		 * Backward compatible with the {@see 'media_send_to_editor'} filter
		 * and the chain of filters that follow.
		 *
		 * @since 3.5.0
		 */
		function wp_ajax_send_attachment_to_editor() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_send_attachment_to_editor( $_POST );
		}

		/**
		 * Handles sending a link to the editor via AJAX.
		 *
		 * Generates the HTML to send a non-image embed link to the editor.
		 *
		 * Backward compatible with the following filters:
		 * - file_send_to_editor_url
		 * - audio_send_to_editor_url
		 * - video_send_to_editor_url
		 *
		 * @since 3.5.0
		 *
		 * @global WP_Post  $post     Global post object.
		 * @global WP_Embed $wp_embed WordPress Embed object.
		 */
		function wp_ajax_send_link_to_editor() {
			global $post, $wp_embed;

			return WP_Admin_Ajax_Actions_Functions::wp_ajax_send_link_to_editor( $post, $wp_embed, $_POST );
		}

		/**
		 * Handles the Heartbeat API via AJAX.
		 *
		 * Runs when the user is logged in.
		 *
		 * @since 3.6.0
		 */
		function wp_ajax_heartbeat() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_heartbeat( $_POST );
		}

		/**
		 * Handles getting revision diffs via AJAX.
		 *
		 * @since 3.6.0
		 */
		function wp_ajax_get_revision_diffs() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_get_revision_diffs( $_REQUEST );
		}

		/**
		 * Handles auto-saving the selected color scheme for
		 * a user's own profile via AJAX.
		 *
		 * @since 3.8.0
		 *
		 * @global array $_wp_admin_css_colors Registered admin CSS color schemes.
		 */
		function wp_ajax_save_user_color_scheme() {
			global $_wp_admin_css_colors;

			return WP_Admin_Ajax_Actions_Functions::wp_ajax_save_user_color_scheme( $_wp_admin_css_colors, $_POST );
		}

		/**
		 * Handles getting themes from themes_api() via AJAX.
		 *
		 * @since 3.9.0
		 *
		 * @global array $themes_allowedtags   Allowed HTML tags for theme descriptions.
		 * @global array $theme_field_defaults Default theme fields.
		 */
		function wp_ajax_query_themes() {
			global $themes_allowedtags, $theme_field_defaults;

			return WP_Admin_Ajax_Actions_Functions::wp_ajax_query_themes( $themes_allowedtags, $theme_field_defaults, $_REQUEST );
		}

		/**
		 * Applies [embed] Ajax handlers to a string.
		 *
		 * @since 4.0.0
		 *
		 * @global WP_Post    $post          Global post object.
		 * @global WP_Embed   $wp_embed      WordPress Embed object.
		 * @global WP_Scripts $wp_scripts    Script dependencies object.
		 * @global int        $content_width Shared post content width.
		 */
		function wp_ajax_parse_embed() {
			global $post, $wp_embed, $content_width, $wp_scripts;

			return WP_Admin_Ajax_Actions_Functions::wp_ajax_parse_embed( $post, $wp_embed, $content_width, $wp_scripts, $_POST );
		}

		/**
		 * @since 4.0.0
		 *
		 * @global WP_Post    $post       Global post object.
		 * @global WP_Scripts $wp_scripts Script dependencies object.
		 */
		function wp_ajax_parse_media_shortcode() {
			global $post, $wp_scripts;

			return WP_Admin_Ajax_Actions_Functions::wp_ajax_parse_media_shortcode( $post, $wp_scripts, $_POST, $_REQUEST );
		}

		/**
		 * Handles destroying multiple open sessions for a user via AJAX.
		 *
		 * @since 4.1.0
		 */
		function wp_ajax_destroy_sessions() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_destroy_sessions( $_POST );
		}

		/**
		 * Handles cropping an image via AJAX.
		 *
		 * @since 4.3.0
		 */
		function wp_ajax_crop_image() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_crop_image( $_POST );
		}

		/**
		 * Handles generating a password via AJAX.
		 *
		 * @since 4.4.0
		 */
		function wp_ajax_generate_password() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_generate_password();
		}

		/**
		 * Handles generating a password in the no-privilege context via AJAX.
		 *
		 * @since 5.7.0
		 */
		function wp_ajax_nopriv_generate_password() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_nopriv_generate_password();
		}

		/**
		 * Handles saving the user's WordPress.org username via AJAX.
		 *
		 * @since 4.4.0
		 */
		function wp_ajax_save_wporg_username() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_save_wporg_username( $_REQUEST );
		}

		/**
		 * Handles installing a theme via AJAX.
		 *
		 * @since 4.6.0
		 *
		 * @see Theme_Upgrader
		 *
		 * @global WP_Filesystem_Base $wp_filesystem WordPress filesystem subclass.
		 */
		function wp_ajax_install_theme() {
			global $wp_filesystem;

			return WP_Admin_Ajax_Actions_Functions::wp_ajax_install_theme( $wp_filesystem, $_POST );
		}

		/**
		 * Handles updating a theme via AJAX.
		 *
		 * @since 4.6.0
		 *
		 * @see Theme_Upgrader
		 *
		 * @global WP_Filesystem_Base $wp_filesystem WordPress filesystem subclass.
		 */
		function wp_ajax_update_theme() {
			global $wp_filesystem;

			return WP_Admin_Ajax_Actions_Functions::wp_ajax_update_theme( $wp_filesystem, $_POST );
		}

		/**
		 * Handles deleting a theme via AJAX.
		 *
		 * @since 4.6.0
		 *
		 * @see delete_theme()
		 *
		 * @global WP_Filesystem_Base $wp_filesystem WordPress filesystem subclass.
		 */
		function wp_ajax_delete_theme() {
			global $wp_filesystem;

			return WP_Admin_Ajax_Actions_Functions::wp_ajax_delete_theme( $wp_filesystem, $_POST );
		}

		/**
		 * Handles installing a plugin via AJAX.
		 *
		 * @since 4.6.0
		 *
		 * @see Plugin_Upgrader
		 *
		 * @global WP_Filesystem_Base $wp_filesystem WordPress filesystem subclass.
		 */
		function wp_ajax_install_plugin() {
			global $wp_filesystem;

			return WP_Admin_Ajax_Actions_Functions::wp_ajax_install_plugin( $wp_filesystem, $_POST );
		}

		/**
		 * Handles activating a plugin via AJAX.
		 *
		 * @since 6.5.0
		 */
		function wp_ajax_activate_plugin() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_activate_plugin( $_POST );
		}

		/**
		 * Handles updating a plugin via AJAX.
		 *
		 * @since 4.2.0
		 *
		 * @see Plugin_Upgrader
		 *
		 * @global WP_Filesystem_Base $wp_filesystem WordPress filesystem subclass.
		 */
		function wp_ajax_update_plugin() {
			global $wp_filesystem;

			return WP_Admin_Ajax_Actions_Functions::wp_ajax_update_plugin( $wp_filesystem, $_POST );
		}

		/**
		 * Handles deleting a plugin via AJAX.
		 *
		 * @since 4.6.0
		 *
		 * @see delete_plugins()
		 *
		 * @global WP_Filesystem_Base $wp_filesystem WordPress filesystem subclass.
		 */
		function wp_ajax_delete_plugin() {
			global $wp_filesystem;

			return WP_Admin_Ajax_Actions_Functions::wp_ajax_delete_plugin( $wp_filesystem, $_POST );
		}

		/**
		 * Handles searching plugins via AJAX.
		 *
		 * @since 4.6.0
		 *
		 * @global string $s Search term.
		 */
		function wp_ajax_search_plugins() {
			global $s;

			return WP_Admin_Ajax_Actions_Functions::wp_ajax_search_plugins( $_POST, $_SERVER, $s );
		}

		/**
		 * Handles searching plugins to install via AJAX.
		 *
		 * @since 4.6.0
		 */
		function wp_ajax_search_install_plugins() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_search_install_plugins( $_POST, $_SERVER );
		}

		/**
		 * Handles editing a theme or plugin file via AJAX.
		 *
		 * @since 4.9.0
		 *
		 * @see wp_edit_theme_plugin_file()
		 */
		function wp_ajax_edit_theme_plugin_file() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_edit_theme_plugin_file( $_POST );
		}

		/**
		 * Handles exporting a user's personal data via AJAX.
		 *
		 * @since 4.9.6
		 */
		function wp_ajax_wp_privacy_export_personal_data() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_wp_privacy_export_personal_data( $_POST );
		}

		/**
		 * Handles erasing personal data via AJAX.
		 *
		 * @since 4.9.6
		 */
		function wp_ajax_wp_privacy_erase_personal_data() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_wp_privacy_erase_personal_data( $_POST );
		}

		/**
		 * Handles site health checks on server communication via AJAX.
		 *
		 * @since 5.2.0
		 * @deprecated 5.6.0 Use WP_REST_Site_Health_Controller::test_dotorg_communication()
		 * @see WP_REST_Site_Health_Controller::test_dotorg_communication()
		 */
		function wp_ajax_health_check_dotorg_communication() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_health_check_dotorg_communication();
		}

		/**
		 * Handles site health checks on background updates via AJAX.
		 *
		 * @since 5.2.0
		 * @deprecated 5.6.0 Use WP_REST_Site_Health_Controller::test_background_updates()
		 * @see WP_REST_Site_Health_Controller::test_background_updates()
		 */
		function wp_ajax_health_check_background_updates() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_health_check_background_updates();
		}

		/**
		 * Handles site health checks on loopback requests via AJAX.
		 *
		 * @since 5.2.0
		 * @deprecated 5.6.0 Use WP_REST_Site_Health_Controller::test_loopback_requests()
		 * @see WP_REST_Site_Health_Controller::test_loopback_requests()
		 */
		function wp_ajax_health_check_loopback_requests() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_health_check_loopback_requests();
		}

		/**
		 * Handles site health check to update the result status via AJAX.
		 *
		 * @since 5.2.0
		 */
		function wp_ajax_health_check_site_status_result() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_health_check_site_status_result( $_POST );
		}

		/**
		 * Handles site health check to get directories and database sizes via AJAX.
		 *
		 * @since 5.2.0
		 * @deprecated 5.6.0 Use WP_REST_Site_Health_Controller::get_directory_sizes()
		 * @see WP_REST_Site_Health_Controller::get_directory_sizes()
		 */
		function wp_ajax_health_check_get_sizes() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_health_check_get_sizes();
		}

		/**
		 * Handles renewing the REST API nonce via AJAX.
		 *
		 * @since 5.3.0
		 */
		function wp_ajax_rest_nonce() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_rest_nonce();
		}

		/**
		 * Handles enabling or disable plugin and theme auto-updates via AJAX.
		 *
		 * @since 5.5.0
		 */
		function wp_ajax_toggle_auto_updates() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_toggle_auto_updates( $_POST );
		}

		/**
		 * Handles sending a password reset link via AJAX.
		 *
		 * @since 5.7.0
		 */
		function wp_ajax_send_password_reset() {
			return WP_Admin_Ajax_Actions_Functions::wp_ajax_send_password_reset( $_POST );
		}
	}
}
