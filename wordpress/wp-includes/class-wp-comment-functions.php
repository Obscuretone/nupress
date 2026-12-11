<?php
/**
 * Implements functions declared in comment.php.
 *
 * @package WordPress
 */

class WP_Comment_Functions {
	/** @see check_comment() */
	public static function check_comment( $author, $email, $url, $comment, $user_ip, $user_agent, $comment_type ) {
		global $wpdb;

		// If manual moderation is enabled, skip all checks and return false.
		if ( '1' === get_option( 'comment_moderation' ) ) {
			return false;
		}

		/** This filter is documented in wp-includes/comment-template.php */
		$comment = apply_filters( 'comment_text', $comment, null, array() );

		// Check for the number of external links if a max allowed number is set.
		$max_links = get_option( 'comment_max_links' );
		if ( $max_links ) {
			$num_links = preg_match_all( '/<a [^>]*href/i', $comment, $out );

			/**
			 * Filters the number of links found in a comment.
			 *
			 * @since 3.0.0
			 * @since 4.7.0 Added the `$comment` parameter.
			 *
			 * @param int    $num_links The number of links found.
			 * @param string $url       Comment author's URL. Included in allowed links total.
			 * @param string $comment   Content of the comment.
			 */
			$num_links = apply_filters( 'comment_max_links_url', $num_links, $url, $comment );

			/*
			 * If the number of links in the comment exceeds the allowed amount,
			 * fail the check by returning false.
			 */
			if ( $num_links >= $max_links ) {
				return false;
			}
		}

		$mod_keys = trim( get_option( 'moderation_keys' ) );

		// If moderation 'keys' (keywords) are set, process them.
		if ( ! empty( $mod_keys ) ) {
			$words = explode( "\n", $mod_keys );

			foreach ( (array) $words as $word ) {
				$word = trim( $word );

				// Skip empty lines.
				if ( empty( $word ) ) {
					continue;
				}

				/*
				 * Do some escaping magic so that '#' (number of) characters in the spam
				 * words don't break things:
				 */
				$word = preg_quote( $word, '#' );

				/*
				 * Check the comment fields for moderation keywords. If any are found,
				 * fail the check for the given field by returning false.
				 */
				$pattern = "#$word#iu";
				if ( preg_match( $pattern, $author ) ) {
					return false;
				}
				if ( preg_match( $pattern, $email ) ) {
					return false;
				}
				if ( preg_match( $pattern, $url ) ) {
					return false;
				}
				if ( preg_match( $pattern, $comment ) ) {
					return false;
				}
				if ( preg_match( $pattern, $user_ip ) ) {
					return false;
				}
				if ( preg_match( $pattern, $user_agent ) ) {
					return false;
				}
			}
		}

		/*
		 * Check if the option to approve comments by previously-approved authors is enabled.
		 *
		 * If it is enabled, check whether the comment author has a previously-approved comment,
		 * as well as whether there are any moderation keywords (if set) present in the author
		 * email address. If both checks pass, return true. Otherwise, return false.
		 */
		if ( '1' === get_option( 'comment_previously_approved' ) ) {
			if ( 'trackback' !== $comment_type && 'pingback' !== $comment_type && '' !== $author && '' !== $email ) {
				$comment_user = get_user_by( 'email', wp_unslash( $email ) );
				if ( ! empty( $comment_user->ID ) ) {
					$ok_to_comment = $wpdb->get_var(
						$wpdb->prepare(
							"SELECT comment_approved
						FROM $wpdb->comments
						WHERE user_id = %d
						AND comment_approved = '1'
						LIMIT 1",
							$comment_user->ID
						)
					);
				} else {
					// expected_slashed ($author, $email)
					$ok_to_comment = $wpdb->get_var(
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

				if ( '1' === $ok_to_comment && ( empty( $mod_keys ) || ! str_contains( $email, $mod_keys ) ) ) {
					return true;
				} else {
					return false;
				}
			} elseif ( 'pingback' === $comment_type ) {
				/*
				 * Only pingbacks are considered. A pingback is verified before it reaches
				 * this point: the source page is fetched, it must link to the target, and
				 * the comment is built from that fetched page. A trackback carries no such
				 * proof. Its source URL, title, and excerpt are unverified request data, so
				 * a forged trackback naming a local post as its source would be approved.
				 */

				// url_to_postid() compares hostnames, so it returns 0 for any URL that only appears to be local.
				$source_id = WP_Rewrite_Functions::url_to_postid( wp_unslash( $url ) );

				// Approve pingbacks reporting a link that someone who can already publish here created.
				$approve_pingback = $source_id > 0 && 'publish' === WP_Post_Functions::get_post_status( $source_id );

				/**
				 * Filters whether a pingback is approved without being held for moderation.
				 *
				 * Defaults to true for pingbacks originating from a published post on the same
				 * site, and false for every other pingback. Trackbacks are never considered,
				 * as they cannot be verified.
				 *
				 * @since 7.1.0
				 *
				 * @param bool   $approve_pingback Whether to auto-approve the pingback.
				 * @param int    $source_id        ID of the post on this site the pingback
				 *                                 originated from, or 0 if it came from elsewhere.
				 * @param string $url              The URL the pingback was sent from.
				 */
				return (bool) apply_filters( 'wp_auto_approve_ping', $approve_pingback, $source_id, $url );
			} else {
				return false;
			}
		}
		return true;
	}

	/** @see get_approved_comments() */
	public static function get_approved_comments( $post_id, $args = array() ) {
		if ( ! $post_id ) {
			return array();
		}

		$defaults    = array(
			'status'  => 1,
			'post_id' => $post_id,
			'order'   => 'ASC',
		);
		$parsed_args = wp_parse_args( $args, $defaults );

		$query = new WP_Comment_Query();
		return $query->query( $parsed_args );
	}

	/** @see get_comment() */
	public static function get_comment( $comment = null, $output = OBJECT ) {
		if ( empty( $comment ) && isset( $GLOBALS['comment'] ) ) {
			$comment = $GLOBALS['comment'];
		}

		if ( $comment instanceof WP_Comment ) {
			$_comment = $comment;
		} elseif ( is_object( $comment ) ) {
			$_comment = new WP_Comment( $comment );
		} elseif ( is_numeric( $comment ) ) {
			$_comment = WP_Comment::get_instance( (int) $comment );
		} else {
			$_comment = null;
		}

		if ( ! $_comment ) {
			return null;
		}

		/**
		 * Fires after a comment is retrieved.
		 *
		 * @since 2.3.0
		 *
		 * @param WP_Comment|null $_comment Comment data.
		 */
		$_comment = apply_filters( 'get_comment', $_comment );
		if ( ! ( $_comment instanceof WP_Comment ) ) {
			return null;
		}

		if ( OBJECT === $output ) {
			return $_comment;
		} elseif ( ARRAY_A === $output ) {
			return $_comment->to_array();
		} elseif ( ARRAY_N === $output ) {
			return array_values( $_comment->to_array() );
		}
		return $_comment;
	}

	/** @see get_comments() */
	public static function get_comments( $args = '' ) {
		$query = new WP_Comment_Query();
		return $query->query( $args );
	}

	/** @see get_comment_statuses() */
	public static function get_comment_statuses() {
		$status = array(
			'hold'    => __( 'Unapproved' ),
			'approve' => _x( 'Approved', 'comment status' ),
			'spam'    => _x( 'Spam', 'comment status' ),
			'trash'   => _x( 'Trash', 'comment status' ),
		);

		return $status;
	}

	/** @see get_default_comment_status() */
	public static function get_default_comment_status( $post_type = 'post', $comment_type = 'comment' ) {
		switch ( $comment_type ) {
			case 'pingback':
			case 'trackback':
				$supports = 'trackbacks';
				$option   = 'ping';
				break;
			default:
				$supports = 'comments';
				$option   = 'comment';
				break;
		}

		// Set the status.
		if ( 'page' === $post_type ) {
			$status = 'closed';
		} elseif ( WP_Post_Functions::post_type_supports( $post_type, $supports ) ) {
			$status = get_option( "default_{$option}_status" );
		} else {
			$status = 'closed';
		}

		/**
		 * Filters the default comment status for the given post type.
		 *
		 * @since 4.3.0
		 *
		 * @param string $status       Default status for the given post type,
		 *                             either 'open' or 'closed'.
		 * @param string $post_type    Post type. Default is `post`.
		 * @param string $comment_type Type of comment. Default is `comment`.
		 */
		return apply_filters( 'get_default_comment_status', $status, $post_type, $comment_type );
	}

	/** @see get_lastcommentmodified() */
	public static function get_lastcommentmodified( $timezone = 'server' ) {
		global $wpdb;

		$timezone = strtolower( $timezone );
		$key      = "lastcommentmodified:$timezone";

		$comment_modified_date = wp_cache_get( $key, 'timeinfo' );
		if ( false !== $comment_modified_date ) {
			return $comment_modified_date;
		}

		switch ( $timezone ) {
			case 'gmt':
				$comment_modified_date = $wpdb->get_var( "SELECT comment_date_gmt FROM $wpdb->comments WHERE comment_approved = '1' AND comment_type NOT IN ( 'note', 'reaction' ) ORDER BY comment_date_gmt DESC LIMIT 1" );
				break;
			case 'blog':
				$comment_modified_date = $wpdb->get_var( "SELECT comment_date FROM $wpdb->comments WHERE comment_approved = '1' AND comment_type NOT IN ( 'note', 'reaction' ) ORDER BY comment_date_gmt DESC LIMIT 1" );
				break;
			case 'server':
				$add_seconds_server = gmdate( 'Z' );

				$comment_modified_date = $wpdb->get_var( $wpdb->prepare( "SELECT DATE_ADD(comment_date_gmt, INTERVAL %s SECOND) FROM $wpdb->comments WHERE comment_approved = '1' AND comment_type NOT IN ( 'note', 'reaction' ) ORDER BY comment_date_gmt DESC LIMIT 1", $add_seconds_server ) );
				break;
		}

		if ( $comment_modified_date ) {
			wp_cache_set( $key, $comment_modified_date, 'timeinfo' );

			return $comment_modified_date;
		}

		return false;
	}

	/** @see get_comment_count() */
	public static function get_comment_count( $post_id = 0 ) {
		$post_id = (int) $post_id;

		$comment_count = array(
			'approved'            => 0,
			'awaiting_moderation' => 0,
			'spam'                => 0,
			'trash'               => 0,
			'post-trashed'        => 0,
			'total_comments'      => 0,
			'all'                 => 0,
		);

		$args = array(
			'count'                     => true,
			'update_comment_meta_cache' => false,
			'orderby'                   => 'none',
		);
		if ( $post_id > 0 ) {
			$args['post_id'] = $post_id;
		}
		$mapping       = array(
			'approved'            => 'approve',
			'awaiting_moderation' => 'hold',
			'spam'                => 'spam',
			'trash'               => 'trash',
			'post-trashed'        => 'post-trashed',
		);
		$comment_count = array();
		foreach ( $mapping as $key => $value ) {
			$comment_count[ $key ] = WP_Comment_Functions::get_comments( array_merge( $args, array( 'status' => $value ) ) );
		}

		$comment_count['all']            = $comment_count['approved'] + $comment_count['awaiting_moderation'];
		$comment_count['total_comments'] = $comment_count['all'] + $comment_count['spam'];

		return array_map( 'intval', $comment_count );
	}

	/** @see add_comment_meta() */
	public static function add_comment_meta( $comment_id, $meta_key, $meta_value, $unique = false ) {
		return WP_Meta_Functions::add_metadata( 'comment', $comment_id, $meta_key, $meta_value, $unique );
	}

	/** @see delete_comment_meta() */
	public static function delete_comment_meta( $comment_id, $meta_key, $meta_value = '' ) {
		return WP_Meta_Functions::delete_metadata( 'comment', $comment_id, $meta_key, $meta_value );
	}

	/** @see get_comment_meta() */
	public static function get_comment_meta( $comment_id, $key = '', $single = false ) {
		return WP_Meta_Functions::get_metadata( 'comment', $comment_id, $key, $single );
	}

	/** @see wp_lazyload_comment_meta() */
	public static function wp_lazyload_comment_meta( array $comment_ids ) {
		if ( empty( $comment_ids ) ) {
			return;
		}
		$lazyloader = WP_Meta_Functions::wp_metadata_lazyloader();
		$lazyloader->queue_objects( 'comment', $comment_ids );
	}

	/** @see update_comment_meta() */
	public static function update_comment_meta( $comment_id, $meta_key, $meta_value, $prev_value = '' ) {
		return WP_Meta_Functions::update_metadata( 'comment', $comment_id, $meta_key, $meta_value, $prev_value );
	}

	/** @see wp_set_comment_cookies() */
	public static function wp_set_comment_cookies( $comment, $user, $cookies_consent = true ) {
		// If the user already exists, or the user opted out of cookies, don't set cookies.
		if ( $user->exists() ) {
			return;
		}

		if ( false === $cookies_consent ) {
			// Remove any existing cookies.
			$past = time() - YEAR_IN_SECONDS;
			setcookie( 'comment_author_' . COOKIEHASH, ' ', $past, COOKIEPATH, COOKIE_DOMAIN );
			setcookie( 'comment_author_email_' . COOKIEHASH, ' ', $past, COOKIEPATH, COOKIE_DOMAIN );
			setcookie( 'comment_author_url_' . COOKIEHASH, ' ', $past, COOKIEPATH, COOKIE_DOMAIN );

			return;
		}

		/**
		 * Filters the lifetime of the comment cookie in seconds.
		 *
		 * @since 2.8.0
		 * @since 6.6.0 The default `$seconds` value changed from 30000000 to YEAR_IN_SECONDS.
		 *
		 * @param int $seconds Comment cookie lifetime. Default YEAR_IN_SECONDS.
		 */
		$comment_cookie_lifetime = time() + apply_filters( 'comment_cookie_lifetime', YEAR_IN_SECONDS );

		$secure = ( 'https' === parse_url( WP_Link_Template_Functions::home_url(), PHP_URL_SCHEME ) );

		setcookie( 'comment_author_' . COOKIEHASH, $comment->comment_author, $comment_cookie_lifetime, COOKIEPATH, COOKIE_DOMAIN, $secure );
		setcookie( 'comment_author_email_' . COOKIEHASH, $comment->comment_author_email, $comment_cookie_lifetime, COOKIEPATH, COOKIE_DOMAIN, $secure );
		setcookie( 'comment_author_url_' . COOKIEHASH, esc_url( $comment->comment_author_url ), $comment_cookie_lifetime, COOKIEPATH, COOKIE_DOMAIN, $secure );
	}

	/** @see sanitize_comment_cookies() */
	public static function sanitize_comment_cookies() {
		if ( isset( $_COOKIE[ 'comment_author_' . COOKIEHASH ] ) ) {
			/**
			 * Filters the comment author's name cookie before it is set.
			 *
			 * When this filter hook is evaluated in wp_filter_comment(),
			 * the comment author's name string is passed.
			 *
			 * @since 1.5.0
			 *
			 * @param string $author_cookie The comment author name cookie.
			 */
			$comment_author = apply_filters( 'pre_comment_author_name', $_COOKIE[ 'comment_author_' . COOKIEHASH ] );
			$comment_author = wp_unslash( $comment_author );
			$comment_author = esc_attr( $comment_author );

			$_COOKIE[ 'comment_author_' . COOKIEHASH ] = $comment_author;
		}

		if ( isset( $_COOKIE[ 'comment_author_email_' . COOKIEHASH ] ) ) {
			/**
			 * Filters the comment author's email cookie before it is set.
			 *
			 * When this filter hook is evaluated in wp_filter_comment(),
			 * the comment author's email string is passed.
			 *
			 * @since 1.5.0
			 *
			 * @param string $author_email_cookie The comment author email cookie.
			 */
			$comment_author_email = apply_filters( 'pre_comment_author_email', $_COOKIE[ 'comment_author_email_' . COOKIEHASH ] );
			$comment_author_email = wp_unslash( $comment_author_email );
			$comment_author_email = esc_attr( $comment_author_email );

			$_COOKIE[ 'comment_author_email_' . COOKIEHASH ] = $comment_author_email;
		}

		if ( isset( $_COOKIE[ 'comment_author_url_' . COOKIEHASH ] ) ) {
			/**
			 * Filters the comment author's URL cookie before it is set.
			 *
			 * When this filter hook is evaluated in wp_filter_comment(),
			 * the comment author's URL string is passed.
			 *
			 * @since 1.5.0
			 *
			 * @param string $author_url_cookie The comment author URL cookie.
			 */
			$comment_author_url = apply_filters( 'pre_comment_author_url', $_COOKIE[ 'comment_author_url_' . COOKIEHASH ] );
			$comment_author_url = wp_unslash( $comment_author_url );

			$_COOKIE[ 'comment_author_url_' . COOKIEHASH ] = $comment_author_url;
		}
	}

	/** @see wp_allow_comment() */
	public static function wp_allow_comment( $commentdata, $wp_error = false ) {
		global $wpdb;

		/*
		 * Simple duplicate check.
		 * expected_slashed ($comment_post_ID, $comment_author, $comment_author_email, $comment_content)
		 */
		$dupe = $wpdb->prepare(
			"SELECT comment_ID FROM $wpdb->comments WHERE comment_post_ID = %d AND comment_parent = %s AND comment_approved != 'trash' AND ( comment_author = %s ",
			wp_unslash( $commentdata['comment_post_ID'] ),
			wp_unslash( $commentdata['comment_parent'] ),
			wp_unslash( $commentdata['comment_author'] )
		);
		if ( $commentdata['comment_author_email'] ) {
			$dupe .= $wpdb->prepare(
				'AND comment_author_email = %s ',
				wp_unslash( $commentdata['comment_author_email'] )
			);
		}
		$dupe .= $wpdb->prepare(
			') AND comment_content = %s LIMIT 1',
			wp_unslash( $commentdata['comment_content'] )
		);

		$dupe_id = $wpdb->get_var( $dupe );

		/**
		 * Filters the ID, if any, of the duplicate comment found when creating a new comment.
		 *
		 * Return an empty value from this filter to allow what WP considers a duplicate comment.
		 *
		 * @since 4.4.0
		 *
		 * @param int   $dupe_id     ID of the comment identified as a duplicate.
		 * @param array $commentdata Data for the comment being created.
		 */
		$dupe_id = apply_filters( 'duplicate_comment_id', $dupe_id, $commentdata );

		if ( $dupe_id ) {
			/**
			 * Fires immediately after a duplicate comment is detected.
			 *
			 * @since 3.0.0
			 *
			 * @param array $commentdata Comment data.
			 */
			do_action( 'comment_duplicate_trigger', $commentdata );

			/**
			 * Filters duplicate comment error message.
			 *
			 * @since 5.2.0
			 *
			 * @param string $comment_duplicate_message Duplicate comment error message.
			 */
			$comment_duplicate_message = apply_filters( 'comment_duplicate_message', __( 'Duplicate comment detected; it looks as though you&#8217;ve already said that!' ) );

			if ( $wp_error ) {
				return new WP_Error( 'comment_duplicate', $comment_duplicate_message, 409 );
			} else {
				if ( wp_doing_ajax() ) {
					die( $comment_duplicate_message );
				}

				wp_die( $comment_duplicate_message, 409 );
			}
		}

		/**
		 * Fires immediately before a comment is marked approved.
		 *
		 * Allows checking for comment flooding.
		 *
		 * @since 2.3.0
		 * @since 4.7.0 The `$avoid_die` parameter was added.
		 * @since 5.5.0 The `$avoid_die` parameter was renamed to `$wp_error`.
		 *
		 * @param string $comment_author_ip    Comment author's IP address.
		 * @param string $comment_author_email Comment author's email.
		 * @param string $comment_date_gmt     GMT date the comment was posted.
		 * @param bool   $wp_error             Whether to return a WP_Error object instead of executing
		 *                                     wp_die() or die() if a comment flood is occurring.
		 */
		do_action(
			'check_comment_flood',
			$commentdata['comment_author_IP'],
			$commentdata['comment_author_email'],
			$commentdata['comment_date_gmt'],
			$wp_error
		);

		/**
		 * Filters whether a comment is part of a comment flood.
		 *
		 * The default check is wp_check_comment_flood(). See check_comment_flood_db().
		 *
		 * @since 4.7.0
		 * @since 5.5.0 The `$avoid_die` parameter was renamed to `$wp_error`.
		 *
		 * @param bool   $is_flood             Is a comment flooding occurring? Default false.
		 * @param string $comment_author_ip    Comment author's IP address.
		 * @param string $comment_author_email Comment author's email.
		 * @param string $comment_date_gmt     GMT date the comment was posted.
		 * @param bool   $wp_error             Whether to return a WP_Error object instead of executing
		 *                                     wp_die() or die() if a comment flood is occurring.
		 */
		$is_flood = apply_filters(
			'wp_is_comment_flood',
			false,
			$commentdata['comment_author_IP'],
			$commentdata['comment_author_email'],
			$commentdata['comment_date_gmt'],
			$wp_error
		);

		if ( $is_flood ) {
			/** This filter is documented in wp-includes/comment.php */
			$comment_flood_message = apply_filters( 'comment_flood_message', __( 'You are posting comments too quickly. Slow down.' ) );

			return new WP_Error( 'comment_flood', $comment_flood_message, 429 );
		}

		return WP_Comment_Functions::wp_check_comment_data( $commentdata );
	}

	/** @see check_comment_flood_db() */
	public static function check_comment_flood_db() {
		add_filter( 'wp_is_comment_flood', 'wp_check_comment_flood', 10, 5 );
	}

	/** @see wp_check_comment_flood() */
	public static function wp_check_comment_flood( $is_flood, $ip, $email, $date, $avoid_die = false ) {
		global $wpdb;

		// Another callback has declared a flood. Trust it.
		if ( true === $is_flood ) {
			return $is_flood;
		}

		// Don't throttle admins or moderators.
		if ( current_user_can( 'manage_options' ) || current_user_can( 'moderate_comments' ) ) {
			return false;
		}

		$hour_ago = gmdate( 'Y-m-d H:i:s', time() - HOUR_IN_SECONDS );

		if ( is_user_logged_in() ) {
			$user         = WP_User_Functions::get_current_user_id();
			$check_column = '`user_id`';
		} else {
			$user         = $ip;
			$check_column = '`comment_author_IP`';
		}

		$sql = $wpdb->prepare(
			"SELECT `comment_date_gmt` FROM `$wpdb->comments` WHERE `comment_date_gmt` >= %s AND ( $check_column = %s OR `comment_author_email` = %s ) ORDER BY `comment_date_gmt` DESC LIMIT 1",
			$hour_ago,
			$user,
			$email
		);

		$lasttime = $wpdb->get_var( $sql );

		if ( $lasttime ) {
			$time_lastcomment = mysql2date( 'U', $lasttime, false );
			$time_newcomment  = mysql2date( 'U', $date, false );

			/**
			 * Filters the comment flood status.
			 *
			 * @since 2.1.0
			 *
			 * @param bool $bool             Whether a comment flood is occurring. Default false.
			 * @param int  $time_lastcomment Timestamp of when the last comment was posted.
			 * @param int  $time_newcomment  Timestamp of when the new comment was posted.
			 */
			$flood_die = apply_filters( 'comment_flood_filter', false, $time_lastcomment, $time_newcomment );

			if ( $flood_die ) {
				/**
				 * Fires before the comment flood message is triggered.
				 *
				 * @since 1.5.0
				 *
				 * @param int $time_lastcomment Timestamp of when the last comment was posted.
				 * @param int $time_newcomment  Timestamp of when the new comment was posted.
				 */
				do_action( 'comment_flood_trigger', $time_lastcomment, $time_newcomment );

				if ( $avoid_die ) {
					return true;
				} else {
					/**
					 * Filters the comment flood error message.
					 *
					 * @since 5.2.0
					 *
					 * @param string $comment_flood_message Comment flood error message.
					 */
					$comment_flood_message = apply_filters( 'comment_flood_message', __( 'You are posting comments too quickly. Slow down.' ) );

					if ( wp_doing_ajax() ) {
						die( $comment_flood_message );
					}

					wp_die( $comment_flood_message, 429 );
				}
			}
		}

		return false;
	}

	/** @see get_comment_pages_count() */
	public static function get_comment_pages_count( $comments = null, $per_page = null, $threaded = null ) {
		global $wp_query;

		if ( null === $comments && null === $per_page && null === $threaded && ! empty( $wp_query->max_num_comment_pages ) ) {
			return $wp_query->max_num_comment_pages;
		}

		if ( ( ! $comments || ! is_array( $comments ) ) && ! empty( $wp_query->comments ) ) {
			$comments = $wp_query->comments;
		}

		if ( empty( $comments ) ) {
			return 0;
		}

		if ( ! get_option( 'page_comments' ) ) {
			return 1;
		}

		$per_page ??= (int) WP_Query_Functions::get_query_var( 'comments_per_page' );

		if ( 0 === $per_page ) {
			$per_page = (int) get_option( 'comments_per_page' );
		}

		if ( 0 === $per_page ) {
			return 1;
		}

		$threaded ??= get_option( 'thread_comments' );

		if ( $threaded ) {
			$walker = new Walker_Comment();
			$count  = ceil( $walker->get_number_of_root_elements( $comments ) / $per_page );
		} else {
			$count = ceil( count( $comments ) / $per_page );
		}

		return (int) $count;
	}

	/** @see get_page_of_comment() */
	public static function get_page_of_comment( $comment_id, $args = array() ) {
		global $wpdb;

		$page = null;

		$comment = WP_Comment_Functions::get_comment( $comment_id );
		if ( ! $comment ) {
			return null;
		}

		$defaults      = array(
			'type'      => 'all',
			'page'      => '',
			'per_page'  => '',
			'max_depth' => '',
		);
		$args          = wp_parse_args( $args, $defaults );
		$original_args = $args;

		// Order of precedence: 1. `$args['per_page']`, 2. 'comments_per_page' query_var, 3. 'comments_per_page' option.
		if ( get_option( 'page_comments' ) ) {
			if ( '' === $args['per_page'] ) {
				$args['per_page'] = WP_Query_Functions::get_query_var( 'comments_per_page' );
			}

			if ( '' === $args['per_page'] ) {
				$args['per_page'] = get_option( 'comments_per_page' );
			}
		}

		if ( empty( $args['per_page'] ) ) {
			$args['per_page'] = 0;
			$args['page']     = 0;
		}

		if ( $args['per_page'] < 1 ) {
			$page = 1;
		}

		if ( null === $page ) {
			if ( '' === $args['max_depth'] ) {
				if ( get_option( 'thread_comments' ) ) {
					$args['max_depth'] = get_option( 'thread_comments_depth' );
				} else {
					$args['max_depth'] = -1;
				}
			}

			// Find this comment's top-level parent if threading is enabled.
			if ( $args['max_depth'] > 1 && '0' !== $comment->comment_parent ) {
				return WP_Comment_Functions::get_page_of_comment( $comment->comment_parent, $args );
			}

			$comment_args = array(
				'type'       => $args['type'],
				'post_id'    => $comment->comment_post_ID,
				'fields'     => 'ids',
				'count'      => true,
				'status'     => 'approve',
				'orderby'    => 'none',
				'parent'     => 0,
				'date_query' => array(
					array(
						'column' => "$wpdb->comments.comment_date_gmt",
						'before' => $comment->comment_date_gmt,
					),
				),
			);

			if ( is_user_logged_in() ) {
				$comment_args['include_unapproved'] = array( WP_User_Functions::get_current_user_id() );
			} else {
				$unapproved_email = WP_Comment_Functions::wp_get_unapproved_comment_author_email();

				if ( $unapproved_email ) {
					$comment_args['include_unapproved'] = array( $unapproved_email );
				}
			}

			/**
			 * Filters the arguments used to query comments in get_page_of_comment().
			 *
			 * @since 5.5.0
			 *
			 * @see WP_Comment_Query::__construct()
			 *
			 * @param array $comment_args {
			 *     Array of WP_Comment_Query arguments.
			 *
			 *     @type string $type               Limit paginated comments to those matching a given type.
			 *                                      Accepts 'comment', 'trackback', 'pingback', 'pings'
			 *                                      (trackbacks and pingbacks), or 'all'. Default 'all'.
			 *     @type int    $post_id            ID of the post.
			 *     @type string $fields             Comment fields to return.
			 *     @type bool   $count              Whether to return a comment count (true) or array
			 *                                      of comment objects (false).
			 *     @type string $status             Comment status.
			 *     @type int    $parent             Parent ID of comment to retrieve children of.
			 *     @type array  $date_query         Date query clauses to limit comments by. See WP_Date_Query.
			 *     @type array  $include_unapproved Array of IDs or email addresses whose unapproved comments
			 *                                      will be included in paginated comments.
			 * }
			 */
			$comment_args = apply_filters( 'get_page_of_comment_query_args', $comment_args );

			$comment_query       = new WP_Comment_Query();
			$older_comment_count = $comment_query->query( $comment_args );

			// No older comments? Then it's page #1.
			if ( 0 === $older_comment_count ) {
				$page = 1;

				// Divide comments older than this one by comments per page to get this comment's page number.
			} else {
				$page = (int) ceil( ( $older_comment_count + 1 ) / $args['per_page'] );
			}
		}

		/**
		 * Filters the calculated page on which a comment appears.
		 *
		 * @since 4.4.0
		 * @since 4.7.0 Introduced the `$comment_id` parameter.
		 *
		 * @param int   $page          Comment page.
		 * @param array $args {
		 *     Arguments used to calculate pagination. These include arguments auto-detected by the function,
		 *     based on query vars, system settings, etc. For pristine arguments passed to the function,
		 *     see `$original_args`.
		 *
		 *     @type string $type      Type of comments to count.
		 *     @type int    $page      Calculated current page.
		 *     @type int    $per_page  Calculated number of comments per page.
		 *     @type int    $max_depth Maximum comment threading depth allowed.
		 * }
		 * @param array $original_args {
		 *     Array of arguments passed to the function. Some or all of these may not be set.
		 *
		 *     @type string $type      Type of comments to count.
		 *     @type int    $page      Current comment page.
		 *     @type int    $per_page  Number of comments per page.
		 *     @type int    $max_depth Maximum comment threading depth allowed.
		 * }
		 * @param int   $comment_id    ID of the comment.
		 */
		return apply_filters( 'get_page_of_comment', (int) $page, $args, $original_args, $comment_id );
	}

	/** @see wp_get_comment_fields_max_lengths() */
	public static function wp_get_comment_fields_max_lengths() {
		global $wpdb;

		$lengths = array(
			'comment_author'       => 245,
			'comment_author_email' => 100,
			'comment_author_url'   => 200,
			'comment_content'      => 65525,
		);

		if ( $wpdb->is_mysql ) {
			foreach ( $lengths as $column => $length ) {
				$col_length = $wpdb->get_col_length( $wpdb->comments, $column );
				$max_length = 0;

				// No point if we can't get the DB column lengths.
				if ( is_wp_error( $col_length ) ) {
					break;
				}

				if ( ! is_array( $col_length ) && (int) $col_length > 0 ) {
					$max_length = (int) $col_length;
				} elseif ( is_array( $col_length ) && isset( $col_length['length'] ) && (int) $col_length['length'] > 0 ) {
					$max_length = (int) $col_length['length'];

					if ( ! empty( $col_length['type'] ) && 'byte' === $col_length['type'] ) {
						$max_length = $max_length - 10;
					}
				}

				if ( $max_length > 0 ) {
					$lengths[ $column ] = $max_length;
				}
			}
		}

		/**
		 * Filters the lengths for the comment form fields.
		 *
		 * @since 4.5.0
		 *
		 * @param int[] $lengths Array of maximum lengths keyed by field name.
		 */
		return apply_filters( 'wp_get_comment_fields_max_lengths', $lengths );
	}

	/** @see wp_check_comment_data_max_lengths() */
	public static function wp_check_comment_data_max_lengths( $comment_data ) {
		$max_lengths = WP_Comment_Functions::wp_get_comment_fields_max_lengths();

		if ( isset( $comment_data['comment_author'] ) && mb_strlen( $comment_data['comment_author'], '8bit' ) > $max_lengths['comment_author'] ) {
			return new WP_Error( 'comment_author_column_length', __( '<strong>Error:</strong> Your name is too long.' ), 200 );
		}

		if ( isset( $comment_data['comment_author_email'] ) && strlen( $comment_data['comment_author_email'] ) > $max_lengths['comment_author_email'] ) {
			return new WP_Error( 'comment_author_email_column_length', __( '<strong>Error:</strong> Your email address is too long.' ), 200 );
		}

		if ( isset( $comment_data['comment_author_url'] ) && strlen( $comment_data['comment_author_url'] ) > $max_lengths['comment_author_url'] ) {
			return new WP_Error( 'comment_author_url_column_length', __( '<strong>Error:</strong> Your URL is too long.' ), 200 );
		}

		if ( isset( $comment_data['comment_content'] ) && mb_strlen( $comment_data['comment_content'], '8bit' ) > $max_lengths['comment_content'] ) {
			return new WP_Error( 'comment_content_column_length', __( '<strong>Error:</strong> Your comment is too long.' ), 200 );
		}

		return true;
	}

	/** @see wp_check_comment_data() */
	public static function wp_check_comment_data( $comment_data ) {
		global $wpdb;

		if ( ! empty( $comment_data['user_id'] ) ) {
			$user        = get_userdata( $comment_data['user_id'] );
			$post_author = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT post_author FROM $wpdb->posts WHERE ID = %d LIMIT 1",
					$comment_data['comment_post_ID']
				)
			);
		}

		if ( isset( $user ) && ( $comment_data['user_id'] === $post_author || $user->has_cap( 'moderate_comments' ) ) ) {
			// The author and the admins get respect.
			$approved = 1;
		} else {
			// Everyone else's comments will be checked.
			if ( WP_Comment_Functions::check_comment(
				$comment_data['comment_author'],
				$comment_data['comment_author_email'],
				$comment_data['comment_author_url'],
				$comment_data['comment_content'],
				$comment_data['comment_author_IP'],
				$comment_data['comment_agent'],
				$comment_data['comment_type']
			) ) {
				$approved = 1;
			} else {
				$approved = 0;
			}

			if ( WP_Comment_Functions::wp_check_comment_disallowed_list(
				$comment_data['comment_author'],
				$comment_data['comment_author_email'],
				$comment_data['comment_author_url'],
				$comment_data['comment_content'],
				$comment_data['comment_author_IP'],
				$comment_data['comment_agent']
			) ) {
				$approved = EMPTY_TRASH_DAYS ? 'trash' : 'spam';
			}
		}

		/**
		 * Filters a comment's approval status before it is set.
		 *
		 * @since 2.1.0
		 * @since 4.9.0 Returning a WP_Error value from the filter will short-circuit comment insertion
		 *              and allow skipping further processing.
		 *
		 * @param int|string|WP_Error $approved    The approval status. Accepts 1, 0, 'spam', 'trash',
		 *                                         or WP_Error.
		 * @param array               $commentdata Comment data.
		 */
		return apply_filters( 'pre_comment_approved', $approved, $comment_data );
	}

	/** @see wp_check_comment_disallowed_list() */
	public static function wp_check_comment_disallowed_list( $author, $email, $url, $comment, $user_ip, $user_agent ) {
		/**
		 * Fires before the comment is tested for disallowed characters or words.
		 *
		 * @since 1.5.0
		 * @deprecated 5.5.0 Use {@see 'wp_check_comment_disallowed_list'} instead.
		 *
		 * @param string $author     Comment author.
		 * @param string $email      Comment author's email.
		 * @param string $url        Comment author's URL.
		 * @param string $comment    Comment content.
		 * @param string $user_ip    Comment author's IP address.
		 * @param string $user_agent Comment author's browser user agent.
		 */
		do_action_deprecated(
			'wp_blacklist_check',
			array( $author, $email, $url, $comment, $user_ip, $user_agent ),
			'5.5.0',
			'wp_check_comment_disallowed_list',
			__( 'Please consider writing more inclusive code.' )
		);

		/**
		 * Fires before the comment is tested for disallowed characters or words.
		 *
		 * @since 5.5.0
		 *
		 * @param string $author     Comment author.
		 * @param string $email      Comment author's email.
		 * @param string $url        Comment author's URL.
		 * @param string $comment    Comment content.
		 * @param string $user_ip    Comment author's IP address.
		 * @param string $user_agent Comment author's browser user agent.
		 */
		do_action( 'wp_check_comment_disallowed_list', $author, $email, $url, $comment, $user_ip, $user_agent );

		$mod_keys = trim( get_option( 'disallowed_keys' ) );
		if ( '' === $mod_keys ) {
			return false; // If moderation keys are empty.
		}

		// Ensure HTML tags are not being used to bypass the list of disallowed characters and words.
		$comment_without_html = wp_strip_all_tags( $comment );

		$words = explode( "\n", $mod_keys );

		foreach ( (array) $words as $word ) {
			$word = trim( $word );

			// Skip empty lines.
			if ( empty( $word ) ) {
				continue; }

			// Do some escaping magic so that '#' chars in the spam words don't break things:
			$word = preg_quote( $word, '#' );

			$pattern = "#$word#iu";
			if ( preg_match( $pattern, $author )
				|| preg_match( $pattern, $email )
				|| preg_match( $pattern, $url )
				|| preg_match( $pattern, $comment )
				|| preg_match( $pattern, $comment_without_html )
				|| preg_match( $pattern, $user_ip )
				|| preg_match( $pattern, $user_agent )
			) {
				return true;
			}
		}
		return false;
	}

	/** @see wp_count_comments() */
	public static function wp_count_comments( $post_id = 0 ) {
		$post_id = (int) $post_id;

		/**
		 * Filters the comments count for a given post or the whole site.
		 *
		 * @since 2.7.0
		 *
		 * @param array|stdClass $count   An empty array or an object containing comment counts.
		 * @param int            $post_id The post ID. Can be 0 to represent the whole site.
		 */
		$filtered = apply_filters( 'wp_count_comments', array(), $post_id );
		if ( ! empty( $filtered ) ) {
			return $filtered;
		}

		$count = wp_cache_get( "comments-{$post_id}", 'counts' );
		if ( false !== $count ) {
			return $count;
		}

		$stats              = WP_Comment_Functions::get_comment_count( $post_id );
		$stats['moderated'] = $stats['awaiting_moderation'];
		unset( $stats['awaiting_moderation'] );

		$stats_object = (object) $stats;
		wp_cache_set( "comments-{$post_id}", $stats_object, 'counts' );

		return $stats_object;
	}

	/** @see wp_delete_comment() */
	public static function wp_delete_comment( $comment_id, $force_delete = false ) {
		global $wpdb;

		$comment = WP_Comment_Functions::get_comment( $comment_id );
		if ( ! $comment ) {
			return false;
		}

		if ( ! $force_delete && EMPTY_TRASH_DAYS && ! in_array( WP_Comment_Functions::wp_get_comment_status( $comment ), array( 'trash', 'spam' ), true ) ) {
			return wp_trash_comment( $comment_id );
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
				WP_Comment_Functions::wp_delete_comment( $reaction_id, true );
			}
		}

		// Move children up a level.
		$children = $wpdb->get_col( $wpdb->prepare( "SELECT comment_ID FROM $wpdb->comments WHERE comment_parent = %d", $comment->comment_ID ) );
		if ( ! empty( $children ) ) {
			$wpdb->update( $wpdb->comments, array( 'comment_parent' => $comment->comment_parent ), array( 'comment_parent' => $comment->comment_ID ) );
			WP_Comment_Functions::clean_comment_cache( $children );
		}

		// Delete metadata.
		$meta_ids = $wpdb->get_col( $wpdb->prepare( "SELECT meta_id FROM $wpdb->commentmeta WHERE comment_id = %d", $comment->comment_ID ) );
		foreach ( $meta_ids as $mid ) {
			WP_Meta_Functions::delete_metadata_by_mid( 'comment', $mid );
		}

		if ( ! $wpdb->delete( $wpdb->comments, array( 'comment_ID' => $comment->comment_ID ) ) ) {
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

	/** @see wp_untrash_comment() */
	public static function wp_untrash_comment( $comment_id ) {
		$comment = WP_Comment_Functions::get_comment( $comment_id );
		if ( ! $comment ) {
			return false;
		}

		/**
		 * Fires immediately before a comment is restored from the Trash.
		 *
		 * @since 2.9.0
		 * @since 4.9.0 Added the `$comment` parameter.
		 *
		 * @param string     $comment_id The comment ID as a numeric string.
		 * @param WP_Comment $comment    The comment to be untrashed.
		 */
		do_action( 'untrash_comment', $comment->comment_ID, $comment );

		$status = (string) WP_Comment_Functions::get_comment_meta( $comment->comment_ID, '_wp_trash_meta_status', true );
		if ( empty( $status ) ) {
			$status = '0';
		}

		if ( WP_Comment_Functions::wp_set_comment_status( $comment, $status ) ) {
			WP_Comment_Functions::delete_comment_meta( $comment->comment_ID, '_wp_trash_meta_time' );
			WP_Comment_Functions::delete_comment_meta( $comment->comment_ID, '_wp_trash_meta_status' );

			/**
			 * Fires immediately after a comment is restored from the Trash.
			 *
			 * @since 2.9.0
			 * @since 4.9.0 Added the `$comment` parameter.
			 *
			 * @param string     $comment_id The comment ID as a numeric string.
			 * @param WP_Comment $comment    The untrashed comment.
			 */
			do_action( 'untrashed_comment', $comment->comment_ID, $comment );

			// For top level 'note' type comments, also restore the children trashed along with it.
			if ( 'note' === $comment->comment_type && 0 === (int) $comment->comment_parent ) {
				$children = WP_Comment_Functions::get_comment_meta( $comment->comment_ID, '_wp_trash_meta_children', true );
				WP_Comment_Functions::delete_comment_meta( $comment->comment_ID, '_wp_trash_meta_children' );

				if ( ! is_array( $children ) ) {
					return true;
				}

				$success = true;
				foreach ( $children as $child_id ) {
					$child = WP_Comment_Functions::get_comment( (int) $child_id );

					// Skip children that have been deleted, moved, or restored in the meantime.
					if (
						! $child ||
						'note' !== $child->comment_type ||
						(int) $child->comment_parent !== (int) $comment->comment_ID ||
						'trash' !== WP_Comment_Functions::wp_get_comment_status( $child )
					) {
						continue;
					}

					if ( ! WP_Comment_Functions::wp_untrash_comment( $child ) ) {
						$success = false;
					}
				}
				return $success;
			}

			return true;
		}

		return false;
	}

	/** @see wp_spam_comment() */
	public static function wp_spam_comment( $comment_id ) {
		$comment = WP_Comment_Functions::get_comment( $comment_id );
		if ( ! $comment ) {
			return false;
		}

		/**
		 * Fires immediately before a comment is marked as Spam.
		 *
		 * @since 2.9.0
		 * @since 4.9.0 Added the `$comment` parameter.
		 *
		 * @param int        $comment_id The comment ID.
		 * @param WP_Comment $comment    The comment to be marked as spam.
		 */
		do_action( 'spam_comment', $comment->comment_ID, $comment );

		if ( WP_Comment_Functions::wp_set_comment_status( $comment, 'spam' ) ) {
			WP_Comment_Functions::delete_comment_meta( $comment->comment_ID, '_wp_trash_meta_status' );
			WP_Comment_Functions::delete_comment_meta( $comment->comment_ID, '_wp_trash_meta_time' );
			WP_Comment_Functions::add_comment_meta( $comment->comment_ID, '_wp_trash_meta_status', $comment->comment_approved );
			WP_Comment_Functions::add_comment_meta( $comment->comment_ID, '_wp_trash_meta_time', time() );

			/**
			 * Fires immediately after a comment is marked as Spam.
			 *
			 * @since 2.9.0
			 * @since 4.9.0 Added the `$comment` parameter.
			 *
			 * @param int        $comment_id The comment ID.
			 * @param WP_Comment $comment    The comment marked as spam.
			 */
			do_action( 'spammed_comment', $comment->comment_ID, $comment );

			return true;
		}

		return false;
	}

	/** @see wp_unspam_comment() */
	public static function wp_unspam_comment( $comment_id ) {
		$comment = WP_Comment_Functions::get_comment( $comment_id );
		if ( ! $comment ) {
			return false;
		}

		/**
		 * Fires immediately before a comment is unmarked as Spam.
		 *
		 * @since 2.9.0
		 * @since 4.9.0 Added the `$comment` parameter.
		 *
		 * @param string     $comment_id The comment ID as a numeric string.
		 * @param WP_Comment $comment    The comment to be unmarked as spam.
		 */
		do_action( 'unspam_comment', $comment->comment_ID, $comment );

		$status = (string) WP_Comment_Functions::get_comment_meta( $comment->comment_ID, '_wp_trash_meta_status', true );
		if ( empty( $status ) ) {
			$status = '0';
		}

		if ( WP_Comment_Functions::wp_set_comment_status( $comment, $status ) ) {
			WP_Comment_Functions::delete_comment_meta( $comment->comment_ID, '_wp_trash_meta_status' );
			WP_Comment_Functions::delete_comment_meta( $comment->comment_ID, '_wp_trash_meta_time' );

			/**
			 * Fires immediately after a comment is unmarked as Spam.
			 *
			 * @since 2.9.0
			 * @since 4.9.0 Added the `$comment` parameter.
			 *
			 * @param string     $comment_id The comment ID as a numeric string.
			 * @param WP_Comment $comment    The comment unmarked as spam.
			 */
			do_action( 'unspammed_comment', $comment->comment_ID, $comment );

			return true;
		}

		return false;
	}

	/** @see wp_get_comment_status() */
	public static function wp_get_comment_status( $comment_id ) {
		$comment = WP_Comment_Functions::get_comment( $comment_id );
		if ( ! $comment ) {
			return false;
		}

		$approved = $comment->comment_approved;

		if ( null === $approved ) {
			return false;
		} elseif ( '1' === $approved ) {
			return 'approved';
		} elseif ( '0' === $approved ) {
			return 'unapproved';
		} elseif ( 'spam' === $approved ) {
			return 'spam';
		} elseif ( 'trash' === $approved ) {
			return 'trash';
		} else {
			return false;
		}
	}

	/** @see wp_transition_comment_status() */
	public static function wp_transition_comment_status( $new_status, $old_status, $comment ) {
		/*
		 * Translate raw statuses to human-readable formats for the hooks.
		 * This is not a complete list of comment status, it's only the ones
		 * that need to be renamed.
		 */
		$comment_statuses = array(
			0         => 'unapproved',
			'hold'    => 'unapproved', // wp_set_comment_status() uses "hold".
			1         => 'approved',
			'approve' => 'approved',   // wp_set_comment_status() uses "approve".
		);
		if ( isset( $comment_statuses[ $new_status ] ) ) {
			$new_status = $comment_statuses[ $new_status ];
		}
		if ( isset( $comment_statuses[ $old_status ] ) ) {
			$old_status = $comment_statuses[ $old_status ];
		}

		// Call the hooks.
		if ( $new_status !== $old_status ) {
			/**
			 * Fires when the comment status is in transition.
			 *
			 * @since 2.7.0
			 *
			 * @param string     $new_status The new comment status.
			 * @param string     $old_status The old comment status.
			 * @param WP_Comment $comment    Comment object.
			 */
			do_action( 'transition_comment_status', $new_status, $old_status, $comment );

			/**
			 * Fires when the comment status is in transition from one specific status to another.
			 *
			 * The dynamic portions of the hook name, `$old_status`, and `$new_status`,
			 * refer to the old and new comment statuses, respectively.
			 *
			 * Possible hook names include:
			 *
			 *  - `comment_unapproved_to_approved`
			 *  - `comment_spam_to_approved`
			 *  - `comment_approved_to_unapproved`
			 *  - `comment_spam_to_unapproved`
			 *  - `comment_unapproved_to_spam`
			 *  - `comment_approved_to_spam`
			 *
			 * @since 2.7.0
			 *
			 * @param WP_Comment $comment Comment object.
			 */
			do_action( "comment_{$old_status}_to_{$new_status}", $comment );
		}
		/**
		 * Fires when the status of a specific comment type is in transition.
		 *
		 * The dynamic portions of the hook name, `$new_status`, and `$comment->comment_type`,
		 * refer to the new comment status, and the type of comment, respectively.
		 *
		 * Typical comment types include 'comment', 'pingback', or 'trackback'.
		 *
		 * Possible hook names include:
		 *
		 *  - `comment_approved_comment`
		 *  - `comment_approved_pingback`
		 *  - `comment_approved_trackback`
		 *  - `comment_unapproved_comment`
		 *  - `comment_unapproved_pingback`
		 *  - `comment_unapproved_trackback`
		 *  - `comment_spam_comment`
		 *  - `comment_spam_pingback`
		 *  - `comment_spam_trackback`
		 *
		 * @since 2.7.0
		 *
		 * @param string     $comment_id The comment ID as a numeric string.
		 * @param WP_Comment $comment    Comment object.
		 */
		do_action( "comment_{$new_status}_{$comment->comment_type}", $comment->comment_ID, $comment );
	}

	/** @see _clear_modified_cache_on_transition_comment_status() */
	public static function _clear_modified_cache_on_transition_comment_status( $new_status, $old_status ) {
		if ( 'approved' === $new_status || 'approved' === $old_status ) {
			$data = array();
			foreach ( array( 'server', 'gmt', 'blog' ) as $timezone ) {
				$data[] = "lastcommentmodified:$timezone";
			}
			wp_cache_delete_multiple( $data, 'timeinfo' );
		}
	}

	/** @see wp_get_current_commenter() */
	public static function wp_get_current_commenter() {
		// Cookies should already be sanitized.

		$comment_author = '';
		if ( isset( $_COOKIE[ 'comment_author_' . COOKIEHASH ] ) ) {
			$comment_author = $_COOKIE[ 'comment_author_' . COOKIEHASH ];
		}

		$comment_author_email = '';
		if ( isset( $_COOKIE[ 'comment_author_email_' . COOKIEHASH ] ) ) {
			$comment_author_email = $_COOKIE[ 'comment_author_email_' . COOKIEHASH ];
		}

		$comment_author_url = '';
		if ( isset( $_COOKIE[ 'comment_author_url_' . COOKIEHASH ] ) ) {
			$comment_author_url = $_COOKIE[ 'comment_author_url_' . COOKIEHASH ];
		}

		/**
		 * Filters the current commenter's name, email, and URL.
		 *
		 * @since 3.1.0
		 *
		 * @param array $comment_author_data {
		 *     An array of current commenter variables.
		 *
		 *     @type string $comment_author       The name of the current commenter, or an empty string.
		 *     @type string $comment_author_email The email address of the current commenter, or an empty string.
		 *     @type string $comment_author_url   The URL address of the current commenter, or an empty string.
		 * }
		 */
		return apply_filters( 'wp_get_current_commenter', compact( 'comment_author', 'comment_author_email', 'comment_author_url' ) );
	}

	/** @see wp_get_unapproved_comment_author_email() */
	public static function wp_get_unapproved_comment_author_email() {
		$commenter_email = '';

		if ( ! empty( $_GET['unapproved'] ) && ! empty( $_GET['moderation-hash'] ) ) {
			$comment_id = (int) $_GET['unapproved'];
			$comment    = WP_Comment_Functions::get_comment( $comment_id );

			if ( $comment && hash_equals( $_GET['moderation-hash'], wp_hash( $comment->comment_date_gmt ) ) ) {
				// The comment will only be viewable by the comment author for 10 minutes.
				$comment_preview_expires = strtotime( $comment->comment_date_gmt . '+10 minutes' );

				if ( time() < $comment_preview_expires ) {
					$commenter_email = $comment->comment_author_email;
				}
			}
		}

		if ( ! $commenter_email ) {
			$commenter       = WP_Comment_Functions::wp_get_current_commenter();
			$commenter_email = $commenter['comment_author_email'];
		}

		return $commenter_email;
	}

	/** @see wp_insert_comment() */
	public static function wp_insert_comment( $commentdata ) {
		global $wpdb;

		$data = wp_unslash( $commentdata );

		$comment_author       = ! isset( $data['comment_author'] ) ? '' : $data['comment_author'];
		$comment_author_email = ! isset( $data['comment_author_email'] ) ? '' : $data['comment_author_email'];
		$comment_author_url   = ! isset( $data['comment_author_url'] ) ? '' : $data['comment_author_url'];
		$comment_author_ip    = ! isset( $data['comment_author_IP'] ) ? '' : $data['comment_author_IP'];

		$comment_date     = ! isset( $data['comment_date'] ) ? current_time( 'mysql' ) : $data['comment_date'];
		$comment_date_gmt = ! isset( $data['comment_date_gmt'] ) ? get_gmt_from_date( $comment_date ) : $data['comment_date_gmt'];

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

		if ( ! $wpdb->insert( $wpdb->comments, $compacted ) ) {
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

		$comment = WP_Comment_Functions::get_comment( $id );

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

	/** @see wp_filter_comment() */
	public static function wp_filter_comment( $commentdata ) {
		if ( isset( $commentdata['user_ID'] ) ) {
			/**
			 * Filters the comment author's user ID before it is set.
			 *
			 * The first time this filter is evaluated, `user_ID` is checked
			 * (for back-compat), followed by the standard `user_id` value.
			 *
			 * @since 1.5.0
			 *
			 * @param int $user_id The comment author's user ID.
			 */
			$commentdata['user_id'] = apply_filters( 'pre_user_id', $commentdata['user_ID'] );
		} elseif ( isset( $commentdata['user_id'] ) ) {
			/** This filter is documented in wp-includes/comment.php */
			$commentdata['user_id'] = apply_filters( 'pre_user_id', $commentdata['user_id'] );
		}

		/**
		 * Filters the comment author's browser user agent before it is set.
		 *
		 * @since 1.5.0
		 *
		 * @param string $comment_agent The comment author's browser user agent.
		 */
		$commentdata['comment_agent'] = apply_filters( 'pre_comment_user_agent', ( $commentdata['comment_agent'] ?? '' ) );
		/** This filter is documented in wp-includes/comment.php */
		$commentdata['comment_author'] = apply_filters( 'pre_comment_author_name', $commentdata['comment_author'] );
		/**
		 * Filters the comment content before it is set.
		 *
		 * @since 1.5.0
		 *
		 * @param string $comment_content The comment content.
		 */
		$commentdata['comment_content'] = apply_filters( 'pre_comment_content', $commentdata['comment_content'] );
		/**
		 * Filters the comment author's IP address before it is set.
		 *
		 * @since 1.5.0
		 *
		 * @param string $comment_author_ip The comment author's IP address.
		 */
		$commentdata['comment_author_IP'] = apply_filters( 'pre_comment_user_ip', $commentdata['comment_author_IP'] );
		/** This filter is documented in wp-includes/comment.php */
		$commentdata['comment_author_url'] = apply_filters( 'pre_comment_author_url', $commentdata['comment_author_url'] );
		/** This filter is documented in wp-includes/comment.php */
		$commentdata['comment_author_email'] = apply_filters( 'pre_comment_author_email', $commentdata['comment_author_email'] );

		$commentdata['filtered'] = true;

		return $commentdata;
	}

	/** @see wp_throttle_comment_flood() */
	public static function wp_throttle_comment_flood( $block, $time_lastcomment, $time_newcomment ) {
		if ( $block ) { // A plugin has already blocked... we'll let that decision stand.
			return $block;
		}
		if ( ( $time_newcomment - $time_lastcomment ) < 15 ) {
			return true;
		}
		return false;
	}

	/** @see wp_new_comment() */
	public static function wp_new_comment( $commentdata, $wp_error = false ) {
		global $wpdb;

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

		$commentdata['comment_author_IP'] ??= $_SERVER['REMOTE_ADDR'];
		$commentdata['comment_agent']     ??= $_SERVER['HTTP_USER_AGENT'] ?? '';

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

		$commentdata['comment_parent'] = isset( $commentdata['comment_parent'] ) ? absint( $commentdata['comment_parent'] ) : 0;

		$parent_status = ( $commentdata['comment_parent'] > 0 ) ? WP_Comment_Functions::wp_get_comment_status( $commentdata['comment_parent'] ) : '';

		$commentdata['comment_parent'] = ( 'approved' === $parent_status || 'unapproved' === $parent_status ) ? $commentdata['comment_parent'] : 0;

		$commentdata['comment_author_IP'] = preg_replace( '/[^0-9a-fA-F:., ]/', '', $commentdata['comment_author_IP'] );

		$commentdata['comment_agent'] = substr( $commentdata['comment_agent'], 0, 254 );

		if ( empty( $commentdata['comment_date'] ) ) {
			$commentdata['comment_date'] = current_time( 'mysql' );
		}

		if ( empty( $commentdata['comment_date_gmt'] ) ) {
			$commentdata['comment_date_gmt'] = current_time( 'mysql', true );
		}

		if ( empty( $commentdata['comment_type'] ) ) {
			$commentdata['comment_type'] = 'comment';
		}

		$commentdata['comment_approved'] = WP_Comment_Functions::wp_allow_comment( $commentdata, $wp_error );

		if ( is_wp_error( $commentdata['comment_approved'] ) ) {
			return $commentdata['comment_approved'];
		}

		$commentdata = WP_Comment_Functions::wp_filter_comment( $commentdata );

		if ( ! in_array( $commentdata['comment_approved'], array( 'trash', 'spam' ), true ) ) {
			// Validate the comment again after filters are applied to comment data.
			$commentdata['comment_approved'] = WP_Comment_Functions::wp_check_comment_data( $commentdata );
		}

		if ( is_wp_error( $commentdata['comment_approved'] ) ) {
			return $commentdata['comment_approved'];
		}

		$comment_id = WP_Comment_Functions::wp_insert_comment( $commentdata );

		if ( ! $comment_id ) {
			$fields = array( 'comment_author', 'comment_author_email', 'comment_author_url', 'comment_content' );

			foreach ( $fields as $field ) {
				if ( isset( $commentdata[ $field ] ) ) {
					$commentdata[ $field ] = $wpdb->strip_invalid_text_for_column( $wpdb->comments, $field, $commentdata[ $field ] );
				}
			}

			$commentdata = WP_Comment_Functions::wp_filter_comment( $commentdata );

			$commentdata['comment_approved'] = WP_Comment_Functions::wp_allow_comment( $commentdata, $wp_error );
			if ( is_wp_error( $commentdata['comment_approved'] ) ) {
				return $commentdata['comment_approved'];
			}

			$comment_id = WP_Comment_Functions::wp_insert_comment( $commentdata );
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

	/** @see wp_new_comment_notify_moderator() */
	public static function wp_new_comment_notify_moderator( $comment_id ) {
		$comment = WP_Comment_Functions::get_comment( $comment_id );

		// Only send notifications for pending comments.
		$maybe_notify = ( '0' === $comment->comment_approved );

		/** This filter is documented in wp-includes/pluggable.php */
		$maybe_notify = apply_filters( 'notify_moderator', $maybe_notify, $comment_id );

		if ( ! $maybe_notify ) {
			return false;
		}

		return wp_notify_moderator( $comment_id );
	}

	/** @see wp_new_comment_notify_postauthor() */
	public static function wp_new_comment_notify_postauthor( $comment_id ) {
		$comment = WP_Comment_Functions::get_comment( $comment_id );
		if ( ! ( $comment instanceof WP_Comment ) ) {
			return false;
		}
		$comment_id = (int) $comment->comment_ID;
		$is_note    = ( 'note' === $comment->comment_type );

		/*
		 * Determine the default notification behavior. Notes are eligible regardless
		 * of approval status, based on the 'wp_notes_notify' option. Other comments
		 * are only eligible once approved, based on the 'comments_notify' option.
		 */
		if ( $is_note ) {
			$maybe_notify = (bool) get_option( 'wp_notes_notify', 1 );
		} elseif ( '1' !== $comment->comment_approved ) {
			$maybe_notify = false;
		} else {
			$maybe_notify = (bool) get_option( 'comments_notify' );
		}

		/**
		 * Filters whether to send the post author new comment and note notification emails,
		 * overriding the site settings and defaults. By default, notifications are sent for
		 * all notes and for approved comments.
		 *
		 * @since 4.4.0
		 * @since 7.1.0 Comment approval status is checked before this filter,
		 *              and the filter no longer fires for invalid comment IDs.
		 *
		 * @param bool $maybe_notify Whether to notify the post author about the new comment.
		 * @param int  $comment_id   The ID of the comment for the notification.
		 */
		$maybe_notify = apply_filters( 'notify_post_author', $maybe_notify, $comment_id );

		/*
		 * wp_notify_postauthor() checks if notifying the author of their own comment.
		 * By default, it won't, but filters can override this.
		 */
		if ( ! $maybe_notify ) {
			return false;
		}

		return wp_notify_postauthor( $comment_id );
	}

	/** @see wp_new_comment_via_rest_notify_postauthor() */
	public static function wp_new_comment_via_rest_notify_postauthor( $comment ) {
		if ( $comment instanceof WP_Comment && 'note' === $comment->comment_type ) {
			WP_Comment_Functions::wp_new_comment_notify_postauthor( (int) $comment->comment_ID );
		}
	}

	/** @see wp_set_comment_status() */
	public static function wp_set_comment_status( $comment_id, $comment_status, $wp_error = false ) {
		global $wpdb;

		switch ( $comment_status ) {
			case 'hold':
			case '0':
				$status = '0';
				break;
			case 'approve':
			case '1':
				$status = '1';
				add_action( 'wp_set_comment_status', 'wp_new_comment_notify_postauthor' );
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

		$comment_old = clone WP_Comment_Functions::get_comment( $comment_id );

		if ( ! $wpdb->update( $wpdb->comments, array( 'comment_approved' => $status ), array( 'comment_ID' => $comment_old->comment_ID ) ) ) {
			if ( $wp_error ) {
				return new WP_Error( 'db_update_error', __( 'Could not update comment status.' ), $wpdb->last_error );
			} else {
				return false;
			}
		}

		WP_Comment_Functions::clean_comment_cache( $comment_old->comment_ID );

		$comment = WP_Comment_Functions::get_comment( $comment_old->comment_ID );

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

	/** @see wp_update_comment() */
	public static function wp_update_comment( $commentarr, $wp_error = false ) {
		global $wpdb;

		// First, get all of the original fields.
		$comment = WP_Comment_Functions::get_comment( $commentarr['comment_ID'], ARRAY_A );

		if ( empty( $comment ) ) {
			if ( $wp_error ) {
				return new WP_Error( 'invalid_comment_id', __( 'Invalid comment ID.' ) );
			} else {
				return false;
			}
		}

		// Make sure that the comment post ID is valid (if specified).
		if ( ! empty( $commentarr['comment_post_ID'] ) && ! WP_Post_Functions::get_post( $commentarr['comment_post_ID'] ) ) {
			if ( $wp_error ) {
				return new WP_Error( 'invalid_post_id', __( 'Invalid post ID.' ) );
			} else {
				return false;
			}
		}

		$filter_comment = false;
		if ( ! has_filter( 'pre_comment_content', 'wp_filter_kses' ) ) {
			$filter_comment = ! user_can( $comment['user_id'] ?? 0, 'unfiltered_html' );
		}

		if ( $filter_comment ) {
			add_filter( 'pre_comment_content', 'wp_filter_kses' );
		}

		// Escape data pulled from DB.
		$comment = wp_slash( $comment );

		$old_status = $comment['comment_approved'];

		// Merge old and new fields with new fields overwriting old ones.
		$commentarr = array_merge( $comment, $commentarr );

		$commentarr = WP_Comment_Functions::wp_filter_comment( $commentarr );

		if ( $filter_comment ) {
			remove_filter( 'pre_comment_content', 'wp_filter_kses' );
		}

		// Now extract the merged array.
		$data = wp_unslash( $commentarr );

		/**
		 * Filters the comment content before it is updated in the database.
		 *
		 * @since 1.5.0
		 *
		 * @param string $comment_content The comment data.
		 */
		$data['comment_content'] = apply_filters( 'comment_save_pre', $data['comment_content'] );

		$data['comment_date_gmt'] = get_gmt_from_date( $data['comment_date'] );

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
		if ( is_wp_error( $data ) ) {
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

		$data = wp_array_slice_assoc( $data, $keys );

		$result = $wpdb->update( $wpdb->comments, $data, array( 'comment_ID' => $comment_id ) );

		if ( false === $result ) {
			if ( $wp_error ) {
				return new WP_Error( 'db_update_error', __( 'Could not update comment in the database.' ), $wpdb->last_error );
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

		$comment = WP_Comment_Functions::get_comment( $comment_id );

		WP_Comment_Functions::wp_transition_comment_status( $comment->comment_approved, $old_status, $comment );

		return $result;
	}

	/** @see wp_defer_comment_counting() */
	public static function wp_defer_comment_counting( $defer = null ) {
		static $_defer = false;

		if ( is_bool( $defer ) ) {
			$_defer = $defer;
			// Flush any deferred counts.
			if ( ! $defer ) {
				WP_Comment_Functions::wp_update_comment_count( null, true );
			}
		}

		return $_defer;
	}

	/** @see wp_update_comment_count() */
	public static function wp_update_comment_count( $post_id, $do_deferred = false ) {
		static $_deferred = array();

		if ( empty( $post_id ) && ! $do_deferred ) {
			return false;
		}

		if ( $do_deferred ) {
			$_deferred = array_unique( $_deferred );
			foreach ( $_deferred as $i => $_post_id ) {
				WP_Comment_Functions::wp_update_comment_count_now( $_post_id );
				unset( $_deferred[ $i ] );
				/** @todo Move this outside of the foreach and reset $_deferred to an array instead */
			}
		}

		if ( WP_Comment_Functions::wp_defer_comment_counting() ) {
			$_deferred[] = $post_id;
			return true;
		} elseif ( $post_id ) {
			return WP_Comment_Functions::wp_update_comment_count_now( $post_id );
		}
		return null;
	}

	/** @see wp_update_comment_count_now() */
	public static function wp_update_comment_count_now( $post_id ) {
		global $wpdb;

		$post_id = (int) $post_id;

		if ( ! $post_id ) {
			return false;
		}

		wp_cache_delete( 'comments-0', 'counts' );
		wp_cache_delete( "comments-{$post_id}", 'counts' );

		$post = WP_Post_Functions::get_post( $post_id );

		if ( ! $post ) {
			return false;
		}

		$old = (int) $post->comment_count;

		/**
		 * Filters a post's comment count before it is updated in the database.
		 *
		 * @since 4.5.0
		 *
		 * @param int|null $new     The new comment count. Default null.
		 * @param int      $old     The old comment count.
		 * @param int      $post_id Post ID.
		 */
		$new = apply_filters( 'pre_wp_update_comment_count_now', null, $old, $post_id );

		if ( is_null( $new ) ) {
			$new = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $wpdb->comments WHERE comment_post_ID = %d AND comment_approved = '1' AND comment_type NOT IN ( 'note', 'reaction' )", $post_id ) );
		} else {
			$new = (int) $new;
		}

		$wpdb->update( $wpdb->posts, array( 'comment_count' => $new ), array( 'ID' => $post_id ) );

		WP_Post_Functions::clean_post_cache( $post );

		/**
		 * Fires immediately after a post's comment count is updated in the database.
		 *
		 * @since 2.3.0
		 *
		 * @param int $post_id Post ID.
		 * @param int $new     The new comment count.
		 * @param int $old     The old comment count.
		 */
		do_action( 'wp_update_comment_count', $post_id, $new, $old );

		/** This action is documented in wp-includes/post.php */
		do_action( "edit_post_{$post->post_type}", $post_id, $post );

		/** This action is documented in wp-includes/post.php */
		do_action( 'edit_post', $post_id, $post );

		return true;
	}

	/** @see do_all_pings() */
	public static function do_all_pings() {
		/**
		 * Fires immediately after the `do_pings` event to hook services individually.
		 *
		 * @since 5.6.0
		 */
		do_action( 'do_all_pings' );
	}

	/** @see do_all_pingbacks() */
	public static function do_all_pingbacks() {
		$pings = WP_Post_Functions::get_posts(
			array(
				'post_type'        => WP_Post_Functions::get_post_types(),
				'suppress_filters' => false,
				'nopaging'         => true,
				'meta_key'         => '_pingme',
				'fields'           => 'ids',
			)
		);

		foreach ( $pings as $ping ) {
			WP_Post_Functions::delete_post_meta( $ping, '_pingme' );
			pingback( null, $ping );
		}
	}

	/** @see do_all_enclosures() */
	public static function do_all_enclosures() {
		$enclosures = WP_Post_Functions::get_posts(
			array(
				'post_type'        => WP_Post_Functions::get_post_types(),
				'suppress_filters' => false,
				'nopaging'         => true,
				'meta_key'         => '_encloseme',
				'fields'           => 'ids',
			)
		);

		foreach ( $enclosures as $enclosure ) {
			WP_Post_Functions::delete_post_meta( $enclosure, '_encloseme' );
			do_enclose( null, $enclosure );
		}
	}

	/** @see do_all_trackbacks() */
	public static function do_all_trackbacks() {
		$trackbacks = WP_Post_Functions::get_posts(
			array(
				'post_type'        => WP_Post_Functions::get_post_types(),
				'suppress_filters' => false,
				'nopaging'         => true,
				'meta_key'         => '_trackbackme',
				'fields'           => 'ids',
			)
		);

		foreach ( $trackbacks as $trackback ) {
			WP_Post_Functions::delete_post_meta( $trackback, '_trackbackme' );
			WP_Comment_Functions::do_trackbacks( $trackback );
		}
	}

	/** @see do_trackbacks() */
	public static function do_trackbacks( $post ) {
		global $wpdb;

		$post = WP_Post_Functions::get_post( $post );

		if ( ! $post ) {
			return false;
		}

		$to_ping = WP_Post_Functions::get_to_ping( $post );
		$pinged  = WP_Post_Functions::get_pung( $post );

		if ( empty( $to_ping ) ) {
			$wpdb->update( $wpdb->posts, array( 'to_ping' => '' ), array( 'ID' => $post->ID ) );
			return;
		}

		if ( empty( $post->post_excerpt ) ) {
			/** This filter is documented in wp-includes/post-template.php */
			$excerpt = apply_filters( 'the_content', $post->post_content );
		} else {
			/** This filter is documented in wp-includes/post-template.php */
			$excerpt = apply_filters( 'the_excerpt', $post->post_excerpt );
		}

		$excerpt = str_replace( ']]>', ']]&gt;', $excerpt );
		$excerpt = wp_html_excerpt( $excerpt, 252, '&#8230;' );

		/** This filter is documented in wp-includes/post-template.php */
		$post_title = apply_filters( 'the_title', $post->post_title, $post->ID );
		$post_title = strip_tags( $post_title );

		foreach ( (array) $to_ping as $tb_ping ) {
			$tb_ping = trim( $tb_ping );
			if ( ! in_array( $tb_ping, $pinged, true ) ) {
				WP_Comment_Functions::trackback( $tb_ping, $post_title, $excerpt, $post->ID );
				$pinged[] = $tb_ping;
			} else {
				$wpdb->query(
					$wpdb->prepare(
						"UPDATE $wpdb->posts SET to_ping = TRIM(REPLACE(to_ping, %s, '')) WHERE ID = %d",
						$tb_ping,
						$post->ID
					)
				);
			}
		}
	}

	/** @see generic_ping() */
	public static function generic_ping( $post_id = 0 ) {
		$services = get_option( 'ping_sites' );

		$services = explode( "\n", $services );
		foreach ( (array) $services as $service ) {
			$service = trim( $service );
			if ( '' !== $service ) {
				weblog_ping( $service );
			}
		}

		return $post_id;
	}

	/** @see wp_should_disable_pings_for_environment() */
	public static function wp_should_disable_pings_for_environment() {
		$environment_type = wp_get_environment_type();
		$should_disable   = 'production' !== $environment_type;

		/**
		 * Filters whether pings should be disabled for the current environment.
		 *
		 * Returning false re-enables pings in non-production environments.
		 * Returning true disables pings even in production.
		 *
		 * @since 7.1.0
		 *
		 * @param bool   $should_disable   Whether pings should be disabled. Default true
		 *                                 for non-production environments, false for production.
		 * @param string $environment_type The current environment type as returned by
		 *                                 wp_get_environment_type().
		 */
		return apply_filters( 'wp_should_disable_pings_for_environment', $should_disable, $environment_type );
	}

	/** @see wp_maybe_disable_outgoing_pings_for_environment() */
	public static function wp_maybe_disable_outgoing_pings_for_environment() {
		if ( WP_Comment_Functions::wp_should_disable_pings_for_environment() ) {
			remove_action( 'do_all_pings', 'do_all_pingbacks' );
			remove_action( 'do_all_pings', 'do_all_trackbacks' );
			remove_action( 'do_all_pings', 'generic_ping' );
		}
	}

	/** @see wp_maybe_disable_trackback_for_environment() */
	public static function wp_maybe_disable_trackback_for_environment() {
		if ( WP_Comment_Functions::wp_should_disable_pings_for_environment() ) {
			trackback_response( 1, __( 'Trackbacks are disabled in non-production environments.' ) );
		}
	}

	/** @see wp_maybe_disable_xmlrpc_pingback_for_environment() */
	public static function wp_maybe_disable_xmlrpc_pingback_for_environment( $methods ) {
		if ( WP_Comment_Functions::wp_should_disable_pings_for_environment() ) {
			unset( $methods['pingback.ping'] );
		}

		return $methods;
	}

	/** @see privacy_ping_filter() */
	public static function privacy_ping_filter( $sites ) {
		if ( '0' !== get_option( 'blog_public' ) ) {
			return $sites;
		} else {
			return '';
		}
	}

	/** @see trackback() */
	public static function trackback( $trackback_url, $title, $excerpt, $post_id ) {
		global $wpdb;

		if ( empty( $trackback_url ) ) {
			return null;
		}

		$options            = array();
		$options['timeout'] = 10;
		$options['body']    = array(
			'title'     => $title,
			'url'       => WP_Link_Template_Functions::get_permalink( $post_id ),
			'blog_name' => get_option( 'blogname' ),
			'excerpt'   => $excerpt,
		);

		$response = WP_HTTP_Functions::wp_safe_remote_post( $trackback_url, $options );

		if ( is_wp_error( $response ) ) {
			return null;
		}

		$wpdb->query( $wpdb->prepare( "UPDATE $wpdb->posts SET pinged = CONCAT(pinged, '\n', %s) WHERE ID = %d", $trackback_url, $post_id ) );
		return $wpdb->query( $wpdb->prepare( "UPDATE $wpdb->posts SET to_ping = TRIM(REPLACE(to_ping, %s, '')) WHERE ID = %d", $trackback_url, $post_id ) );
	}

	/** @see pingback_ping_source_uri() */
	public static function pingback_ping_source_uri( $source_uri ) {
		return (string) WP_HTTP_Functions::wp_http_validate_url( $source_uri );
	}

	/** @see xmlrpc_pingback_error() */
	public static function xmlrpc_pingback_error( $ixr_error ) {
		if ( 48 === $ixr_error->code ) {
			return $ixr_error;
		}
		return new IXR_Error( 0, '' );
	}

	/** @see clean_comment_cache() */
	public static function clean_comment_cache( $ids ) {
		$comment_ids = (array) $ids;
		wp_cache_delete_multiple( $comment_ids, 'comment' );
		foreach ( $comment_ids as $id ) {
			/**
			 * Fires immediately after a comment has been removed from the object cache.
			 *
			 * @since 4.5.0
			 *
			 * @param int $id Comment ID.
			 */
			do_action( 'clean_comment_cache', $id );
		}

		WP_Comment_Functions::wp_cache_set_comments_last_changed();
	}

	/** @see update_comment_cache() */
	public static function update_comment_cache( $comments, $update_meta_cache = true ) {
		$data = array();
		foreach ( (array) $comments as $comment ) {
			$data[ $comment->comment_ID ] = $comment;
		}
		wp_cache_add_multiple( $data, 'comment' );

		if ( $update_meta_cache ) {
			// Avoid `wp_list_pluck()` in case `$comments` is passed by reference.
			$comment_ids = array();
			foreach ( $comments as $comment ) {
				$comment_ids[] = $comment->comment_ID;
			}
			WP_Meta_Functions::update_meta_cache( 'comment', $comment_ids );
		}
	}

	/** @see _prime_comment_caches() */
	public static function _prime_comment_caches( $comment_ids, $update_meta_cache = true ) {
		global $wpdb;

		$non_cached_ids = _get_non_cached_ids( $comment_ids, 'comment' );
		if ( ! empty( $non_cached_ids ) ) {
			$fresh_comments = $wpdb->get_results( sprintf( "SELECT $wpdb->comments.* FROM $wpdb->comments WHERE comment_ID IN (%s)", implode( ',', array_map( 'intval', $non_cached_ids ) ) ) );

			WP_Comment_Functions::update_comment_cache( $fresh_comments, false );
		}

		if ( $update_meta_cache ) {
			WP_Comment_Functions::wp_lazyload_comment_meta( $comment_ids );
		}
	}

	/** @see _close_comments_for_old_posts() */
	public static function _close_comments_for_old_posts( $posts, $query ) {
		if ( empty( $posts ) || ! $query->is_singular() || ! get_option( 'close_comments_for_old_posts' ) ) {
			return $posts;
		}

		/**
		 * Filters the list of post types to automatically close comments for.
		 *
		 * @since 3.2.0
		 *
		 * @param string[] $post_types An array of post type names.
		 */
		$post_types = apply_filters( 'close_comments_for_post_types', array( 'post' ) );
		if ( ! in_array( $posts[0]->post_type, $post_types, true ) ) {
			return $posts;
		}

		$days_old = (int) get_option( 'close_comments_days_old' );
		if ( ! $days_old ) {
			return $posts;
		}

		if ( time() - strtotime( $posts[0]->post_date_gmt ) > ( $days_old * DAY_IN_SECONDS ) ) {
			$posts[0]->comment_status = 'closed';
			$posts[0]->ping_status    = 'closed';
		}

		return $posts;
	}

	/** @see _close_comments_for_old_post() */
	public static function _close_comments_for_old_post( $open, $post_id ) {
		if ( ! $open ) {
			return $open;
		}

		if ( ! get_option( 'close_comments_for_old_posts' ) ) {
			return $open;
		}

		$days_old = (int) get_option( 'close_comments_days_old' );
		if ( ! $days_old ) {
			return $open;
		}

		$post = WP_Post_Functions::get_post( $post_id );

		/** This filter is documented in wp-includes/comment.php */
		$post_types = apply_filters( 'close_comments_for_post_types', array( 'post' ) );
		if ( ! in_array( $post->post_type, $post_types, true ) ) {
			return $open;
		}

		// Undated drafts should not show up as comments closed.
		if ( '0000-00-00 00:00:00' === $post->post_date_gmt ) {
			return $open;
		}

		if ( time() - strtotime( $post->post_date_gmt ) > ( $days_old * DAY_IN_SECONDS ) ) {
			return false;
		}

		return $open;
	}

	/** @see wp_handle_comment_submission() */
	public static function wp_handle_comment_submission( $comment_data ) {
		$comment_post_id      = 0;
		$comment_author       = '';
		$comment_author_email = '';
		$comment_author_url   = '';
		$comment_content      = '';
		$comment_parent       = 0;
		$user_id              = 0;

		if ( isset( $comment_data['comment_post_ID'] ) ) {
			$comment_post_id = (int) $comment_data['comment_post_ID'];
		}
		if ( isset( $comment_data['author'] ) && is_string( $comment_data['author'] ) ) {
			$comment_author = trim( strip_tags( $comment_data['author'] ) );
		}
		if ( isset( $comment_data['email'] ) && is_string( $comment_data['email'] ) ) {
			$comment_author_email = trim( $comment_data['email'] );
		}
		if ( isset( $comment_data['url'] ) && is_string( $comment_data['url'] ) ) {
			$comment_author_url = trim( $comment_data['url'] );
		}
		if ( isset( $comment_data['comment'] ) && is_string( $comment_data['comment'] ) ) {
			$comment_content = trim( $comment_data['comment'] );
		}
		if ( isset( $comment_data['comment_parent'] ) ) {
			$comment_parent        = absint( $comment_data['comment_parent'] );
			$comment_parent_object = WP_Comment_Functions::get_comment( $comment_parent );

			if (
				0 !== $comment_parent &&
				(
					! $comment_parent_object instanceof WP_Comment ||
					0 === (int) $comment_parent_object->comment_approved
				)
			) {
				/**
				 * Fires when a comment reply is attempted to an unapproved comment.
				 *
				 * @since 6.2.0
				 *
				 * @param int $comment_post_id Post ID.
				 * @param int $comment_parent  Parent comment ID.
				 */
				do_action( 'comment_reply_to_unapproved_comment', $comment_post_id, $comment_parent );

				return new WP_Error( 'comment_reply_to_unapproved_comment', __( 'Sorry, replies to unapproved comments are not allowed.' ), 403 );
			}
		}

		$post = WP_Post_Functions::get_post( $comment_post_id );

		if ( empty( $post->comment_status ) ) {

			/**
			 * Fires when a comment is attempted on a post that does not exist.
			 *
			 * @since 1.5.0
			 *
			 * @param int $comment_post_id Post ID.
			 */
			do_action( 'comment_id_not_found', $comment_post_id );

			return new WP_Error( 'comment_id_not_found' );

		}

		// get_post_status() will get the parent status for attachments.
		$status = WP_Post_Functions::get_post_status( $post );

		if ( ( 'private' === $status ) && ! current_user_can( 'read_post', $comment_post_id ) ) {
			return new WP_Error( 'comment_id_not_found' );
		}

		$status_obj = WP_Post_Functions::get_post_status_object( $status );

		if ( ! WP_Comment_Template_Functions::comments_open( $comment_post_id ) ) {

			/**
			 * Fires when a comment is attempted on a post that has comments closed.
			 *
			 * @since 1.5.0
			 *
			 * @param int $comment_post_id Post ID.
			 */
			do_action( 'comment_closed', $comment_post_id );

			return new WP_Error( 'comment_closed', __( 'Sorry, comments are closed for this item.' ), 403 );

		} elseif ( 'trash' === $status ) {

			/**
			 * Fires when a comment is attempted on a trashed post.
			 *
			 * @since 2.9.0
			 *
			 * @param int $comment_post_id Post ID.
			 */
			do_action( 'comment_on_trash', $comment_post_id );

			return new WP_Error( 'comment_on_trash' );

		} elseif ( ! $status_obj->public && ! $status_obj->private ) {

			/**
			 * Fires when a comment is attempted on a post in draft mode.
			 *
			 * @since 1.5.1
			 *
			 * @param int $comment_post_id Post ID.
			 */
			do_action( 'comment_on_draft', $comment_post_id );

			if ( current_user_can( 'read_post', $comment_post_id ) ) {
				return new WP_Error( 'comment_on_draft', __( 'Sorry, comments are not allowed for this item.' ), 403 );
			} else {
				return new WP_Error( 'comment_on_draft' );
			}
		} elseif ( post_password_required( $comment_post_id ) ) {

			/**
			 * Fires when a comment is attempted on a password-protected post.
			 *
			 * @since 2.9.0
			 *
			 * @param int $comment_post_id Post ID.
			 */
			do_action( 'comment_on_password_protected', $comment_post_id );

			return new WP_Error( 'comment_on_password_protected' );

		} else {
			/**
			 * Fires before a comment is posted.
			 *
			 * @since 2.8.0
			 *
			 * @param int $comment_post_id Post ID.
			 */
			do_action( 'pre_comment_on_post', $comment_post_id );
		}

		// If the user is logged in.
		$user = wp_get_current_user();
		if ( $user->exists() ) {
			if ( empty( $user->display_name ) ) {
				$user->display_name = $user->user_login;
			}

			$comment_author       = $user->display_name;
			$comment_author_email = $user->user_email;
			$comment_author_url   = $user->user_url;
			$user_id              = $user->ID;

			if ( current_user_can( 'unfiltered_html' ) ) {
				if ( ! isset( $comment_data['_wp_unfiltered_html_comment'] )
					|| ! wp_verify_nonce( $comment_data['_wp_unfiltered_html_comment'], 'unfiltered-html-comment_' . $comment_post_id )
				) {
					kses_remove_filters(); // Start with a clean slate.
					kses_init_filters();   // Set up the filters.
					remove_filter( 'pre_comment_content', 'wp_filter_post_kses' );
					add_filter( 'pre_comment_content', 'wp_filter_kses' );
				}
			}
		} else {
			if ( get_option( 'comment_registration' ) ) {
				return new WP_Error( 'not_logged_in', __( 'Sorry, you must be logged in to comment.' ), 403 );
			}
		}

		$comment_type = 'comment';

		if ( get_option( 'require_name_email' ) && ! $user->exists() ) {
			if ( '' === $comment_author_email || '' === $comment_author ) {
				return new WP_Error( 'require_name_email', __( '<strong>Error:</strong> Please fill the required fields.' ), 200 );
			} elseif ( ! is_email( $comment_author_email ) ) {
				return new WP_Error( 'require_valid_email', __( '<strong>Error:</strong> Please enter a valid email address.' ), 200 );
			}
		}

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

		/**
		 * Filters whether an empty comment should be allowed.
		 *
		 * @since 5.1.0
		 *
		 * @param bool  $allow_empty_comment Whether to allow empty comments. Default false.
		 * @param array $commentdata         Array of comment data to be sent to wp_insert_comment().
		 */
		$allow_empty_comment = apply_filters( 'allow_empty_comment', false, $commentdata );
		if ( '' === $comment_content && ! $allow_empty_comment ) {
			return new WP_Error( 'require_valid_comment', __( '<strong>Error:</strong> Please type your comment text.' ), 200 );
		}

		$check_max_lengths = WP_Comment_Functions::wp_check_comment_data_max_lengths( $commentdata );
		if ( is_wp_error( $check_max_lengths ) ) {
			return $check_max_lengths;
		}

		$comment_id = WP_Comment_Functions::wp_new_comment( wp_slash( $commentdata ), true );
		if ( is_wp_error( $comment_id ) ) {
			return $comment_id;
		}

		if ( ! $comment_id ) {
			return new WP_Error( 'comment_save_error', __( '<strong>Error:</strong> The comment could not be saved. Please try again later.' ), 500 );
		}

		return WP_Comment_Functions::get_comment( $comment_id );
	}

	/** @see wp_register_comment_personal_data_exporter() */
	public static function wp_register_comment_personal_data_exporter( $exporters ) {
		$exporters['wordpress-comments'] = array(
			'exporter_friendly_name' => __( 'WordPress Comments' ),
			'callback'               => 'wp_comments_personal_data_exporter',
		);

		return $exporters;
	}

	/** @see wp_comments_personal_data_exporter() */
	public static function wp_comments_personal_data_exporter( $email_address, $page = 1 ) {
		// Limit us to 500 comments at a time to avoid timing out.
		$number = 500;
		$page   = (int) $page;

		$data_to_export = array();

		$comments = WP_Comment_Functions::get_comments(
			array(
				'author_email'              => $email_address,
				'number'                    => $number,
				'paged'                     => $page,
				'orderby'                   => 'comment_ID',
				'order'                     => 'ASC',
				'update_comment_meta_cache' => false,
			)
		);

		$comment_prop_to_export = array(
			'comment_author'       => __( 'Comment Author' ),
			'comment_author_email' => __( 'Comment Author Email' ),
			'comment_author_url'   => __( 'Comment Author URL' ),
			'comment_author_IP'    => __( 'Comment Author IP' ),
			'comment_agent'        => __( 'Comment Author User Agent' ),
			'comment_date'         => __( 'Comment Date' ),
			'comment_content'      => __( 'Comment Content' ),
			'comment_link'         => __( 'Comment URL' ),
		);

		foreach ( (array) $comments as $comment ) {
			$comment_data_to_export = array();

			foreach ( $comment_prop_to_export as $key => $name ) {
				$value = '';

				switch ( $key ) {
					case 'comment_author':
					case 'comment_author_email':
					case 'comment_author_url':
					case 'comment_author_IP':
					case 'comment_agent':
					case 'comment_date':
						$value = $comment->{$key};
						break;

					case 'comment_content':
						$value = WP_Comment_Template_Functions::get_comment_text( $comment->comment_ID );
						break;

					case 'comment_link':
						$value = WP_Comment_Template_Functions::get_comment_link( $comment->comment_ID );
						$value = sprintf(
							'<a href="%s" target="_blank">%s</a>',
							esc_url( $value ),
							esc_html( $value )
						);
						break;
				}

				if ( ! empty( $value ) ) {
					$comment_data_to_export[] = array(
						'name'  => $name,
						'value' => $value,
					);
				}
			}

			$data_to_export[] = array(
				'group_id'          => 'comments',
				'group_label'       => __( 'Comments' ),
				'group_description' => __( 'User&#8217;s comment data.' ),
				'item_id'           => "comment-{$comment->comment_ID}",
				'data'              => $comment_data_to_export,
			);
		}

		$done = count( $comments ) < $number;

		return array(
			'data' => $data_to_export,
			'done' => $done,
		);
	}

	/** @see wp_register_comment_personal_data_eraser() */
	public static function wp_register_comment_personal_data_eraser( $erasers ) {
		$erasers['wordpress-comments'] = array(
			'eraser_friendly_name' => __( 'WordPress Comments' ),
			'callback'             => 'wp_comments_personal_data_eraser',
		);

		return $erasers;
	}

	/** @see wp_comments_personal_data_eraser() */
	public static function wp_comments_personal_data_eraser( $email_address, $page = 1 ) {
		global $wpdb;

		if ( empty( $email_address ) ) {
			return array(
				'items_removed'  => false,
				'items_retained' => false,
				'messages'       => array(),
				'done'           => true,
			);
		}

		// Limit us to 500 comments at a time to avoid timing out.
		$number         = 500;
		$page           = (int) $page;
		$items_removed  = false;
		$items_retained = false;

		$comments = WP_Comment_Functions::get_comments(
			array(
				'author_email'       => $email_address,
				'number'             => $number,
				'paged'              => $page,
				'orderby'            => 'comment_ID',
				'order'              => 'ASC',
				'include_unapproved' => true,
			)
		);

		/* translators: Name of a comment's author after being anonymized. */
		$anon_author = __( 'Anonymous' );
		$messages    = array();

		foreach ( (array) $comments as $comment ) {
			$anonymized_comment                         = array();
			$anonymized_comment['comment_agent']        = '';
			$anonymized_comment['comment_author']       = $anon_author;
			$anonymized_comment['comment_author_email'] = '';
			$anonymized_comment['comment_author_IP']    = wp_privacy_anonymize_data( 'ip', $comment->comment_author_IP );
			$anonymized_comment['comment_author_url']   = '';
			$anonymized_comment['user_id']              = 0;

			$comment_id = (int) $comment->comment_ID;

			/**
			 * Filters whether to anonymize the comment.
			 *
			 * @since 4.9.6
			 *
			 * @param bool|string $anon_message       Whether to apply the comment anonymization (bool) or a custom
			 *                                        message (string). Default true.
			 * @param WP_Comment  $comment            WP_Comment object.
			 * @param array       $anonymized_comment Anonymized comment data.
			 */
			$anon_message = apply_filters( 'wp_anonymize_comment', true, $comment, $anonymized_comment );

			if ( true !== $anon_message ) {
				if ( $anon_message && is_string( $anon_message ) ) {
					$messages[] = esc_html( $anon_message );
				} else {
					/* translators: %d: Comment ID. */
					$messages[] = sprintf( __( 'Comment %d contains personal data but could not be anonymized.' ), $comment_id );
				}

				$items_retained = true;

				continue;
			}

			$args = array(
				'comment_ID' => $comment_id,
			);

			$updated = $wpdb->update( $wpdb->comments, $anonymized_comment, $args );

			if ( $updated ) {
				$items_removed = true;
				WP_Comment_Functions::clean_comment_cache( $comment_id );
			} else {
				$items_retained = true;
			}
		}

		$done = count( $comments ) < $number;

		return array(
			'items_removed'  => $items_removed,
			'items_retained' => $items_retained,
			'messages'       => $messages,
			'done'           => $done,
		);
	}

	/** @see wp_cache_set_comments_last_changed() */
	public static function wp_cache_set_comments_last_changed() {
		wp_cache_set_last_changed( 'comment' );
	}

	/** @see _wp_batch_update_comment_type() */
	public static function _wp_batch_update_comment_type() {
		global $wpdb;

		$lock_name = 'update_comment_type.lock';

		// Try to lock.
		$lock_result = $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO `$wpdb->options` ( `option_name`, `option_value`, `autoload` ) VALUES (%s, %s, 'no') /* LOCK */", $lock_name, time() ) );

		if ( ! $lock_result ) {
			$lock_result = get_option( $lock_name );

			// Bail if we were unable to create a lock, or if the existing lock is still valid.
			if ( ! $lock_result || ( $lock_result > ( time() - HOUR_IN_SECONDS ) ) ) {
				WP_Cron_Functions::wp_schedule_single_event( time() + ( 5 * MINUTE_IN_SECONDS ), 'wp_update_comment_type_batch' );
				return;
			}
		}

		// Update the lock, as by this point we've definitely got a lock, just need to fire the actions.
		update_option( $lock_name, time() );

		// Check if there's still an empty comment type.
		$empty_comment_type = $wpdb->get_var(
			"SELECT comment_ID FROM $wpdb->comments
		WHERE comment_type = ''
		LIMIT 1"
		);

		// No empty comment type, we're done here.
		if ( ! $empty_comment_type ) {
			update_option( 'finished_updating_comment_type', true );
			WP_Option_Functions::delete_option( $lock_name );
			return;
		}

		// Empty comment type found? We'll need to run this script again.
		WP_Cron_Functions::wp_schedule_single_event( time() + ( 2 * MINUTE_IN_SECONDS ), 'wp_update_comment_type_batch' );

		/**
		 * Filters the comment batch size for updating the comment type.
		 *
		 * @since 5.5.0
		 *
		 * @param int $comment_batch_size The comment batch size. Default 100.
		 */
		$comment_batch_size = (int) apply_filters( 'wp_update_comment_type_batch_size', 100 );

		// Get the IDs of the comments to update.
		$comment_ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT comment_ID
			FROM {$wpdb->comments}
			WHERE comment_type = ''
			ORDER BY comment_ID DESC
			LIMIT %d",
				$comment_batch_size
			)
		);

		if ( $comment_ids ) {
			$comment_id_list = implode( ',', $comment_ids );

			// Update the `comment_type` field value to be `comment` for the next batch of comments.
			$wpdb->query(
				"UPDATE {$wpdb->comments}
			SET comment_type = 'comment'
			WHERE comment_type = ''
			AND comment_ID IN ({$comment_id_list})" // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			);

			// Make sure to clean the comment cache.
			WP_Comment_Functions::clean_comment_cache( $comment_ids );
		}

		WP_Option_Functions::delete_option( $lock_name );
	}

	/** @see _wp_check_for_scheduled_update_comment_type() */
	public static function _wp_check_for_scheduled_update_comment_type() {
		if ( ! get_option( 'finished_updating_comment_type' ) && ! WP_Cron_Functions::wp_next_scheduled( 'wp_update_comment_type_batch' ) ) {
			WP_Cron_Functions::wp_schedule_single_event( time() + MINUTE_IN_SECONDS, 'wp_update_comment_type_batch' );
		}
	}

	/** @see wp_strip_inline_note_markers() */
	public static function wp_strip_inline_note_markers( $block_content ) {
		if ( ! str_contains( $block_content, 'wp-note' ) ) {
			return $block_content;
		}

		/*
		 * Anonymous subclass exposing token removal, which WP_HTML_Tag_Processor
		 * does not provide publicly yet. Removing the current token via its bookmark
		 * span unwraps the `<mark>` (opener or closer) while keeping the text it
		 * wraps.
		 */
		$processor = new class( $block_content ) extends WP_HTML_Tag_Processor {
			/**
			 * Removes the current token, keeping any text it wraps.
			 */
			public function remove_token(): void {
				// Always called after next_tag() returned true, so the bookmark is set.
				$this->set_bookmark( 'here' );
				$span = $this->bookmarks['here'];

				$this->lexical_updates[] = new WP_HTML_Text_Replacement( $span->start, $span->length, '' );
			}
		};

		/*
		 * Walk every `<mark>`, tracking note nesting on a stack so each note opener
		 * pairs with its own closer, and unwrap only the note markers.
		 */
		$mark_stack = array();
		$query      = array(
			'tag_name'    => 'MARK',
			'tag_closers' => 'visit',
		);
		while ( $processor->next_tag( $query ) ) {
			if ( $processor->is_tag_closer() ) {
				$is_note = array_pop( $mark_stack );
			} else {
				$is_note      = $processor->has_class( 'wp-note' );
				$mark_stack[] = $is_note;
			}

			if ( true === $is_note ) {
				$processor->remove_token();
			}
		}

		return $processor->get_updated_html();
	}

	/** @see separate_comments() */
	public static function separate_comments( &$comments ) {
		$comments_by_type = array(
			'comment'   => array(),
			'trackback' => array(),
			'pingback'  => array(),
			'pings'     => array(),
		);

		$count = count( $comments );

		for ( $i = 0; $i < $count; $i++ ) {
			$type = $comments[ $i ]->comment_type;

			if ( empty( $type ) ) {
				$type = 'comment';
			}

			$comments_by_type[ $type ][] = &$comments[ $i ];

			if ( 'trackback' === $type || 'pingback' === $type ) {
				$comments_by_type['pings'][] = &$comments[ $i ];
			}
		}

		return $comments_by_type;
	}

	/** @see wp_trash_comment() */
	public static function wp_trash_comment( $comment_id ) {
		if ( ! EMPTY_TRASH_DAYS ) {
			$comment = get_comment( $comment_id );
			$success = wp_delete_comment( $comment_id, true );

			if ( ! $success ) {
				return false;
			}

			// Also delete children of top level 'note' type comments.
			if ( $comment && 'note' === $comment->comment_type && 0 === (int) $comment->comment_parent ) {
				$children = $comment->get_children(
					array(
						'fields' => 'ids',
						'status' => 'all',
						'type'   => 'note',
					)
				);

				foreach ( $children as $child_id ) {
					if ( ! wp_delete_comment( $child_id, true ) ) {
						$success = false;
					}
				}
			}

			return $success;
		}

		$comment = get_comment( $comment_id );
		if ( ! $comment ) {
			return false;
		}

		/**
		 * Fires immediately before a comment is sent to the Trash.
		 *
		 * @since 2.9.0
		 * @since 4.9.0 Added the `$comment` parameter.
		 *
		 * @param string     $comment_id The comment ID as a numeric string.
		 * @param WP_Comment $comment    The comment to be trashed.
		 */
		do_action( 'trash_comment', $comment->comment_ID, $comment );

		if ( wp_set_comment_status( $comment, 'trash' ) ) {
			delete_comment_meta( $comment->comment_ID, '_wp_trash_meta_status' );
			delete_comment_meta( $comment->comment_ID, '_wp_trash_meta_time' );
			add_comment_meta( $comment->comment_ID, '_wp_trash_meta_status', $comment->comment_approved );
			add_comment_meta( $comment->comment_ID, '_wp_trash_meta_time', time() );

			/**
			 * Fires immediately after a comment is sent to Trash.
			 *
			 * @since 2.9.0
			 * @since 4.9.0 Added the `$comment` parameter.
			 *
			 * @param string     $comment_id The comment ID as a numeric string.
			 * @param WP_Comment $comment    The trashed comment.
			 */
			do_action( 'trashed_comment', $comment->comment_ID, $comment );

			/*
			 * Trash a note's reactions with it, at any depth. The child-note
			 * cascade below trashes each reply in turn, which brings the replies'
			 * own reactions along through this same branch.
			 *
			 * Restoring the note does not bring its reactions back:
			 * wp_untrash_comment() only restores the child notes recorded below.
			 */
			if ( 'note' === $comment->comment_type ) {
				$reaction_ids = get_comments(
					array(
						'parent' => $comment->comment_ID,
						'type'   => 'reaction',
						'status' => 'approve',
						'fields' => 'ids',
					)
				);

				foreach ( $reaction_ids as $reaction_id ) {
					wp_trash_comment( $reaction_id );
				}
			}

			// For top level 'note' type comments, also trash children.
			if ( 'note' === $comment->comment_type && 0 === (int) $comment->comment_parent ) {
				$children = $comment->get_children(
					array(
						'fields' => 'ids',
						'status' => 'all',
						'type'   => 'note',
					)
				);

				// Skip children already in the Trash, so that they are not restored with the parent.
				$children = array_values(
					array_filter(
						array_map( 'intval', $children ),
						static function ( $child_id ) {
							return 'trash' !== wp_get_comment_status( $child_id );
						}
					)
				);

				// Record the children trashed along with the parent, so that they can be restored with it.
				delete_comment_meta( $comment->comment_ID, '_wp_trash_meta_children' );
				if ( $children ) {
					add_comment_meta( $comment->comment_ID, '_wp_trash_meta_children', $children );
				}

				$success = true;
				foreach ( $children as $child_id ) {
					if ( ! wp_trash_comment( $child_id ) ) {
						$success = false;
					}
				}
				return $success;
			}

			return true;
		}

		return false;
	}

	/** @see wp_get_note_mentioned_user_ids() */
	public static function wp_get_note_mentioned_user_ids( string $content ): array {
		if ( ! str_contains( $content, 'wp-note-mention' ) ) {
			return array();
		}

		$user_ids  = array();
		$processor = new WP_HTML_Tag_Processor( $content );
		while (
			$processor->next_tag(
				array(
					'tag_name'   => 'SPAN',
					'class_name' => 'wp-note-mention',
				)
			)
		) {
			foreach ( $processor->class_list() as $class_name ) {
				if ( 1 === preg_match( '/^user-(\d+)$/', $class_name, $matches ) ) {
					$user_id = (int) $matches[1];
					if ( $user_id > 0 ) {
						$user_ids[] = $user_id;
					}
					break;
				}
			}
		}

		return array_values( array_unique( $user_ids, SORT_NUMERIC ) );
	}

	/** @see wp_notify_note_mentions() */
	public static function wp_notify_note_mentions( ?WP_Comment $comment, $request = null, bool $creating = true ): void {
		if ( ! $creating || ! $comment ) {
			return;
		}

		if ( 'note' !== $comment->comment_type ) {
			return;
		}

		// Share the single user-facing notes notification preference.
		if ( ! get_option( 'wp_notes_notify', 1 ) ) {
			return;
		}

		$mentioned = wp_get_note_mentioned_user_ids( $comment->comment_content );

		$author_id       = (int) $comment->user_id;
		$comment_post_id = (int) $comment->comment_post_ID;
		$post            = $comment_post_id ? get_post( $comment_post_id ) : null;
		$post_author_id  = $post ? (int) $post->post_author : 0;

		/*
		 * The recipient set is bounded and small (one note's mentions), so emails
		 * are sent synchronously here. If notification volume ever warrants it,
		 * the right fix is to offload delivery to a background queue rather than
		 * throttle within the request.
		 */
		foreach ( $mentioned as $user_id ) {
			// Never notify the author about their own note.
			if ( $user_id === $author_id ) {
				continue;
			}

			// The post author is already notified of every note.
			if ( $user_id === $post_author_id ) {
				continue;
			}

			$user = get_userdata( $user_id );
			if ( ! $user || empty( $user->user_email ) ) {
				continue;
			}

			/*
			 * Only notify users who can actually read the note. Notes are
			 * internal: WP_REST_Comments_Controller::check_read_permission()
			 * only exposes a note to its author or to users who can edit it, so
			 * the email audience is held to the same bar. A plain read_post
			 * check would leak note content to, for example, subscribers on a
			 * public post, who cannot see the note in the editor.
			 */
			if ( ! user_can( $user_id, 'edit_comment', $comment->comment_ID ) ) {
				continue;
			}

			wp_send_note_notification( $user, $comment, $post );
		}
	}

	/** @see wp_send_note_notification() */
	public static function wp_send_note_notification( WP_User $user, WP_Comment $comment, ?WP_Post $post ): bool {
		$switched_locale = switch_to_user_locale( $user->ID );

		/*
		 * The site title and the post title are escaped on the way into the database,
		 * and note content is stored as HTML. Both are reversed once here for the
		 * plain text arena of emails. Decoding a second time would go too far and
		 * resolve entities the author meant to be read literally.
		 */
		$blogname    = wp_specialchars_decode( get_bloginfo( 'name', 'display' ), ENT_QUOTES );
		$post_title  = $post ? wp_specialchars_decode( get_the_title( $post ), ENT_QUOTES ) : '';
		$author_name = $comment->comment_author ? $comment->comment_author : __( 'Someone' );
		$content     = wp_specialchars_decode( wp_strip_all_tags( $comment->comment_content ) );

		/*
		 * The rest of the message is composed for the recipient, and so is the editor
		 * link: get_edit_post_link() answers for whoever is current, which here is the
		 * note's author over REST and nobody at all under WP-Cron.
		 */
		$edit_link = '';
		if ( $post ) {
			$previous_user_id = get_current_user_id();
			wp_set_current_user( $user->ID );
			$edit_link = (string) get_edit_post_link( $post->ID, 'url' );
			wp_set_current_user( $previous_user_id );
		}

		/* translators: 1: Note author's name, 2: Post title. */
		$message = sprintf( __( '%1$s mentioned you in a note on "%2$s".' ), $author_name, $post_title );
		/* translators: Note mention notification email subject. 1: Site title, 2: Post title. */
		$subject = sprintf( __( '[%1$s] You were mentioned in a note on "%2$s"' ), $blogname, $post_title );

		$lines = array( $message, '' );
		if ( '' !== $content ) {
			$lines[] = $content;
		}
		if ( $edit_link ) {
			$lines[] = '';
			$lines[] = __( 'Edit This' ) . ': ' . $edit_link;
		}

		// Declared explicitly so a filtered default cannot turn the message into HTML.
		$headers = 'Content-Type: text/plain; charset="' . get_option( 'blog_charset' ) . '"';

		$sent = wp_mail( $user->user_email, $subject, implode( "\n", $lines ), $headers );

		if ( $switched_locale ) {
			restore_previous_locale();
		}

		return $sent;
	}

	/** @see discover_pingback_server_uri() */
	public static function discover_pingback_server_uri( $url, $deprecated = '' ) {
		if ( ! empty( $deprecated ) ) {
			_deprecated_argument( 'discover_pingback_server_uri', '2.7.0' );
		}

		$pingback_str_dquote = 'rel="pingback"';
		$pingback_str_squote = 'rel=\'pingback\'';

		/** @todo Should use Filter Extension or custom preg_match instead. */
		$parsed_url = parse_url( $url );

		if ( ! isset( $parsed_url['host'] ) ) { // Not a URL. This should never happen.
			return false;
		}

		// Do not search for a pingback server on our own uploads.
		$uploads_dir = wp_get_upload_dir();
		if ( str_starts_with( $url, $uploads_dir['baseurl'] ) ) {
			return false;
		}

		$response = wp_safe_remote_head(
			$url,
			array(
				'timeout'     => 2,
				'httpversion' => '1.0',
			)
		);

		if ( is_wp_error( $response ) ) {
			return false;
		}

		if ( wp_remote_retrieve_header( $response, 'X-Pingback' ) ) {
			return wp_remote_retrieve_header( $response, 'X-Pingback' );
		}

		// Not an (x)html, sgml, or xml page, no use going further.
		if ( preg_match( '#(image|audio|video|model)/#is', wp_remote_retrieve_header( $response, 'Content-Type' ) ) ) {
			return false;
		}

		// Now do a GET since we're going to look in the HTML headers (and we're sure it's not a binary file).
		$response = wp_safe_remote_get(
			$url,
			array(
				'timeout'     => 2,
				'httpversion' => '1.0',
			)
		);

		if ( is_wp_error( $response ) ) {
			return false;
		}

		$contents = wp_remote_retrieve_body( $response );

		$pingback_link_offset_dquote = strpos( $contents, $pingback_str_dquote );
		$pingback_link_offset_squote = strpos( $contents, $pingback_str_squote );

		if ( $pingback_link_offset_dquote || $pingback_link_offset_squote ) {
			$quote                   = ( $pingback_link_offset_dquote ) ? '"' : '\'';
			$pingback_link_offset    = ( '"' === $quote ) ? $pingback_link_offset_dquote : $pingback_link_offset_squote;
			$pingback_href_pos       = strpos( $contents, 'href=', $pingback_link_offset );
			$pingback_href_start     = $pingback_href_pos + 6;
			$pingback_href_end       = strpos( $contents, $quote, $pingback_href_start );
			$pingback_server_url_len = $pingback_href_end - $pingback_href_start;
			$pingback_server_url     = substr( $contents, $pingback_href_start, $pingback_server_url_len );

			// We may find rel="pingback" but an incomplete pingback URL.
			if ( $pingback_server_url_len > 0 ) { // We got it!
				return $pingback_server_url;
			}
		}

		return false;
	}

	/** @see wp_create_initial_comment_meta() */
	public static function wp_create_initial_comment_meta() {
		register_meta(
			'comment',
			'_wp_note_status',
			array(
				'type'          => 'string',
				'description'   => __( 'Note resolution status' ),
				'single'        => true,
				'show_in_rest'  => array(
					'schema' => array(
						'type' => 'string',
						'enum' => array( 'resolved', 'reopen' ),
					),
				),
				'auth_callback' => function ( $allowed, $meta_key, $object_id ) {
					return current_user_can( 'edit_comment', $object_id );
				},
			)
		);
	}

	/** @see pingback() */
	public static function pingback( $content, $post ) {
		require_once ABSPATH . WPINC . '/class-IXR.php';
		require_once ABSPATH . WPINC . '/class-wp-http-ixr-client.php';

		// Original code by Mort (http://mort.mine.nu:8080).
		$post_links = array();

		$post = get_post( $post );

		if ( ! $post ) {
			return array();
		}

		$pung = get_pung( $post );

		if ( empty( $content ) ) {
			$content = $post->post_content;
		}

		/*
		 * Step 1.
		 * Parsing the post, external links (if any) are stored in the $post_links array.
		 */
		$post_links_temp = wp_extract_urls( $content );

		$ping_status = array();
		/*
		 * Step 2.
		 * Walking through the links array.
		 * First we get rid of links pointing to sites, not to specific files.
		 * Example:
		 * http://dummy-weblog.org
		 * http://dummy-weblog.org/
		 * http://dummy-weblog.org/post.php
		 * We don't wanna ping first and second types, even if they have a valid <link/>.
		 */
		foreach ( (array) $post_links_temp as $link_test ) {
			// If we haven't pung it already and it isn't a link to itself.
			if ( ! in_array( $link_test, $pung, true ) && ( url_to_postid( $link_test ) !== $post->ID )
				// Also, let's never ping local attachments.
				&& ! is_local_attachment( $link_test )
			) {
				$test = parse_url( $link_test );
				if ( $test ) {
					if ( isset( $test['query'] ) ) {
						$post_links[] = $link_test;
					} elseif ( isset( $test['path'] ) && ( '/' !== $test['path'] ) && ( '' !== $test['path'] ) ) {
						$post_links[] = $link_test;
					}
				}
			}
		}

		$post_links = array_unique( $post_links );

		/**
		 * Fires just before pinging back links found in a post.
		 *
		 * @since 2.0.0
		 *
		 * @param string[] $post_links Array of link URLs to be checked (passed by reference).
		 * @param string[] $pung       Array of link URLs already pinged (passed by reference).
		 * @param int      $post_id    The post ID.
		 */
		do_action_ref_array( 'pre_ping', array( &$post_links, &$pung, $post->ID ) );

		foreach ( (array) $post_links as $pagelinkedto ) {
			$pingback_server_url = discover_pingback_server_uri( $pagelinkedto );

			if ( $pingback_server_url ) {
				// Allow an additional 60 seconds for each pingback to complete.
				if ( function_exists( 'set_time_limit' ) ) {
					set_time_limit( 60 );
				}

				// Now, the RPC call.
				$pagelinkedfrom = get_permalink( $post );

				// Using a timeout of 3 seconds should be enough to cover slow servers.
				$client          = new WP_HTTP_IXR_Client( $pingback_server_url );
				$client->timeout = 3;
				/**
				 * Filters the user agent sent when pinging-back a URL.
				 *
				 * @since 2.9.0
				 *
				 * @param string $concat_useragent    The user agent concatenated with ' -- WordPress/'
				 *                                    and the WordPress version.
				 * @param string $useragent           The useragent.
				 * @param string $pingback_server_url The server URL being linked to.
				 * @param string $pagelinkedto        URL of page linked to.
				 * @param string $pagelinkedfrom      URL of page linked from.
				 */
				$client->useragent = apply_filters( 'pingback_useragent', $client->useragent . ' -- WordPress/' . get_bloginfo( 'version' ), $client->useragent, $pingback_server_url, $pagelinkedto, $pagelinkedfrom );
				// When set to true, this outputs debug messages by itself.
				$client->debug = false;

				$status = $client->query( 'pingback.ping', $pagelinkedfrom, $pagelinkedto );

				if ( $status // Ping registered.
					|| ( $client->error instanceof IXR_Error && 48 === $client->error->code ) // Already registered.
				) {
					add_ping( $post, $pagelinkedto );
				}
				$ping_status[ $pagelinkedto ] = $status;
			}
		}

		return $ping_status;
	}

	/** @see weblog_ping() */
	public static function weblog_ping( $server = '', $path = '' ) {
		require_once ABSPATH . WPINC . '/class-IXR.php';
		require_once ABSPATH . WPINC . '/class-wp-http-ixr-client.php';

		// Using a timeout of 3 seconds should be enough to cover slow servers.
		$client             = new WP_HTTP_IXR_Client( $server, ( ( ! strlen( trim( $path ) ) || ( '/' === $path ) ) ? false : $path ) );
		$client->timeout    = 3;
		$client->useragent .= ' -- WordPress/' . get_bloginfo( 'version' );

		// When set to true, this outputs debug messages by itself.
		$client->debug = false;
		$home          = trailingslashit( home_url() );
		if ( ! $client->query( 'weblogUpdates.extendedPing', get_option( 'blogname' ), $home, get_bloginfo( 'rss2_url' ) ) ) { // Then try a normal ping.
			$client->query( 'weblogUpdates.ping', get_option( 'blogname' ), $home );
		}
	}
}
