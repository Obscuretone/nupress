<?php
/**
 * Implements functions declared in upgrade.php.
 *
 * @package WordPress
 */

class WP_Admin_Upgrade_Functions {
	/** @see wp_install_maybe_enable_pretty_permalinks() */
	public static function wp_install_maybe_enable_pretty_permalinks( &$wp_rewrite ) {
		// Bail if a permalink structure is already enabled.
		if ( \get_option( 'permalink_structure' ) ) {
			return true;
		}

		/*
		 * The Permalink structures to attempt.
		 *
		 * The first is designed for mod_rewrite or nginx rewriting.
		 *
		 * The second is PATHINFO-based permalinks for web server configurations
		 * without a true rewrite module enabled.
		 */
		$permalink_structures = array(
			'/%year%/%monthnum%/%day%/%postname%/',
			'/index.php/%year%/%monthnum%/%day%/%postname%/',
		);

		foreach ( (array) $permalink_structures as $permalink_structure ) {
			$wp_rewrite->set_permalink_structure( $permalink_structure );

			/*
			 * Flush rules with the hard option to force refresh of the web-server's
			 * rewrite config file (e.g. .htaccess or web.config).
			 */
			$wp_rewrite->flush_rules( true );

			$test_url = '';

			// Test against a real WordPress post.
			$first_post = \get_page_by_path( WP_Formatting_Functions::sanitize_title( _x( 'hello-world', 'Default post slug' ) ), OBJECT, 'post' );
			if ( $first_post ) {
				$test_url = WP_Link_Template_Functions::get_permalink( $first_post->ID );
			}

			/*
			 * Send a request to the site, and check whether
			 * the 'X-Pingback' header is returned as expected.
			 *
			 * Uses wp_remote_get() instead of wp_remote_head() because web servers
			 * can block head requests.
			 */
			$response          = WP_HTTP_Functions::wp_remote_get( $test_url, array( 'timeout' => 5 ) );
			$x_pingback_header = WP_HTTP_Functions::wp_remote_retrieve_header( $response, 'X-Pingback' );
			$pretty_permalinks = $x_pingback_header && \get_bloginfo( 'pingback_url' ) === $x_pingback_header;

			if ( $pretty_permalinks ) {
				return true;
			}
		}

		/*
		 * If it makes it this far, pretty permalinks failed.
		 * Fallback to query-string permalinks.
		 */
		$wp_rewrite->set_permalink_structure( '' );
		$wp_rewrite->flush_rules( true );

		return false;
	}

	/** @see upgrade_all() */
	public static function upgrade_all( &$wp_current_db_version, &$wp_db_version, &$wpdb, &$wp_registered_widgets, &$sidebars_widgets ) {
		$wp_current_db_version = (int) WP_Admin_Upgrade_Functions::__get_option( $wpdb, 'db_version' );

		// We are up to date. Nothing to do.
		if ( $wp_db_version === $wp_current_db_version ) {
			return;
		}

		// If the version is not set in the DB, try to guess the version.
		if ( empty( $wp_current_db_version ) ) {
			$wp_current_db_version = 0;

			// If the template option exists, we have 1.5.
			$template = WP_Admin_Upgrade_Functions::__get_option( $wpdb, 'template' );
			if ( ! empty( $template ) ) {
				$wp_current_db_version = 2541;
			}
		}

		if ( $wp_current_db_version < 6039 ) {
			WP_Admin_Upgrade_Functions::upgrade_230_options_table( $wpdb );
		}

		\populate_options();

		if ( $wp_current_db_version < 2541 ) {
			WP_Admin_Upgrade_Functions::upgrade_100( $wpdb );
			WP_Admin_Upgrade_Functions::upgrade_101( $wpdb );
			WP_Admin_Upgrade_Functions::upgrade_110( $wpdb );
			WP_Admin_Upgrade_Functions::upgrade_130( $wpdb );
		}

		if ( $wp_current_db_version < 3308 ) {
			WP_Admin_Upgrade_Functions::upgrade_160( $wpdb, $wp_current_db_version );
		}

		if ( $wp_current_db_version < 4772 ) {
			WP_Admin_Upgrade_Functions::upgrade_210( $wp_current_db_version, $wpdb );
		}

		if ( $wp_current_db_version < 4351 ) {
			WP_Admin_Upgrade_Functions::upgrade_old_slugs( $wpdb );
		}

		if ( $wp_current_db_version < 5539 ) {
			WP_Admin_Upgrade_Functions::upgrade_230( $wp_current_db_version, $wpdb );
		}

		if ( $wp_current_db_version < 6124 ) {
			WP_Admin_Upgrade_Functions::upgrade_230_old_tables( $wpdb );
		}

		if ( $wp_current_db_version < 7499 ) {
			WP_Admin_Upgrade_Functions::upgrade_250( $wp_current_db_version );
		}

		if ( $wp_current_db_version < 7935 ) {
			WP_Admin_Upgrade_Functions::upgrade_252( $wpdb );
		}

		if ( $wp_current_db_version < 8201 ) {
			WP_Admin_Upgrade_Functions::upgrade_260( $wp_current_db_version );
		}

		if ( $wp_current_db_version < 8989 ) {
			WP_Admin_Upgrade_Functions::upgrade_270( $wp_current_db_version, $wpdb );
		}

		if ( $wp_current_db_version < 10360 ) {
			WP_Admin_Upgrade_Functions::upgrade_280( $wp_current_db_version, $wpdb );
		}

		if ( $wp_current_db_version < 11958 ) {
			WP_Admin_Upgrade_Functions::upgrade_290( $wp_current_db_version );
		}

		if ( $wp_current_db_version < 15260 ) {
			WP_Admin_Upgrade_Functions::upgrade_300( $wp_current_db_version, $wpdb );
		}

		if ( $wp_current_db_version < 19389 ) {
			WP_Admin_Upgrade_Functions::upgrade_330( $wp_current_db_version, $wpdb, $wp_registered_widgets, $sidebars_widgets );
		}

		if ( $wp_current_db_version < 20080 ) {
			WP_Admin_Upgrade_Functions::upgrade_340( $wp_current_db_version, $wpdb );
		}

		if ( $wp_current_db_version < 22422 ) {
			WP_Admin_Upgrade_Functions::upgrade_350( $wp_current_db_version, $wpdb );
		}

		if ( $wp_current_db_version < 25824 ) {
			WP_Admin_Upgrade_Functions::upgrade_370( $wp_current_db_version );
		}

		if ( $wp_current_db_version < 26148 ) {
			WP_Admin_Upgrade_Functions::upgrade_372( $wp_current_db_version );
		}

		if ( $wp_current_db_version < 26691 ) {
			WP_Admin_Upgrade_Functions::upgrade_380( $wp_current_db_version );
		}

		if ( $wp_current_db_version < 29630 ) {
			WP_Admin_Upgrade_Functions::upgrade_400( $wp_current_db_version );
		}

		if ( $wp_current_db_version < 33055 ) {
			WP_Admin_Upgrade_Functions::upgrade_430( $wp_current_db_version, $wpdb );
		}

		if ( $wp_current_db_version < 33056 ) {
			WP_Admin_Upgrade_Functions::upgrade_431();
		}

		if ( $wp_current_db_version < 35700 ) {
			WP_Admin_Upgrade_Functions::upgrade_440( $wp_current_db_version, $wpdb );
		}

		if ( $wp_current_db_version < 36686 ) {
			WP_Admin_Upgrade_Functions::upgrade_450( $wp_current_db_version, $wpdb );
		}

		if ( $wp_current_db_version < 37965 ) {
			WP_Admin_Upgrade_Functions::upgrade_460( $wp_current_db_version );
		}

		if ( $wp_current_db_version < 44719 ) {
			WP_Admin_Upgrade_Functions::upgrade_510();
		}

		if ( $wp_current_db_version < 45744 ) {
			WP_Admin_Upgrade_Functions::upgrade_530();
		}

		if ( $wp_current_db_version < 48575 ) {
			WP_Admin_Upgrade_Functions::upgrade_550( $wp_current_db_version );
		}

		if ( $wp_current_db_version < 49752 ) {
			WP_Admin_Upgrade_Functions::upgrade_560( $wp_current_db_version, $wpdb );
		}

		if ( $wp_current_db_version < 51917 ) {
			WP_Admin_Upgrade_Functions::upgrade_590( $wp_current_db_version );
		}

		if ( $wp_current_db_version < 53011 ) {
			WP_Admin_Upgrade_Functions::upgrade_600( $wp_current_db_version );
		}

		if ( $wp_current_db_version < 55853 ) {
			WP_Admin_Upgrade_Functions::upgrade_630( $wp_current_db_version );
		}

		if ( $wp_current_db_version < 56657 ) {
			WP_Admin_Upgrade_Functions::upgrade_640( $wp_current_db_version );
		}

		if ( $wp_current_db_version < 57155 ) {
			WP_Admin_Upgrade_Functions::upgrade_650( $wp_current_db_version, $wpdb );
		}

		if ( $wp_current_db_version < 58975 ) {
			WP_Admin_Upgrade_Functions::upgrade_670( $wp_current_db_version );
		}

		if ( $wp_current_db_version < 60421 ) {
			WP_Admin_Upgrade_Functions::upgrade_682( $wp_current_db_version );
		}

		if ( $wp_current_db_version < 61644 ) {
			WP_Admin_Upgrade_Functions::upgrade_700( $wp_current_db_version, $wpdb );
		}

		WP_Admin_Upgrade_Functions::maybe_disable_link_manager( $wp_current_db_version, $wpdb );

		WP_Admin_Upgrade_Functions::maybe_disable_automattic_widgets();

		\update_option( 'db_version', $wp_db_version );
		\update_option( 'db_upgraded', true );
	}

	/** @see upgrade_100() */
	public static function upgrade_100( &$wpdb ) {
		// Get the title and ID of every post, post_name to check if it already has a value.
		$posts = WP_Legacy_Upgrade_Gateway::read_posts_without_slugs( $wpdb );
		if ( $posts ) {
			foreach ( $posts as $post ) {
				if ( '' === $post->post_name ) {
					$newtitle = WP_Formatting_Functions::sanitize_title( $post->post_title );
					WP_Legacy_Upgrade_Gateway::write_post_slug( $wpdb, $post->ID, $newtitle );
				}
			}
		}

		$categories = WP_Legacy_Upgrade_Gateway::read_legacy_category_slugs( $wpdb );
		foreach ( $categories as $category ) {
			if ( '' === $category->category_nicename ) {
				$newtitle = WP_Formatting_Functions::sanitize_title( $category->cat_name );
				WP_Legacy_Upgrade_Gateway::write_category_slug( $wpdb, $category->cat_ID, $newtitle );
			}
		}

		WP_Legacy_Upgrade_Gateway::relocate_link_rating_images( $wpdb );

		$done_ids = WP_Legacy_Upgrade_Gateway::read_migrated_post_ids( $wpdb );
		$allposts = WP_Legacy_Upgrade_Gateway::read_posts_pending_category_migration( $wpdb, $done_ids );
		if ( $allposts ) :
			foreach ( $allposts as $post ) {
				// Check to see if it's already been imported.
				$cat = WP_Legacy_Upgrade_Gateway::find_old_post_category( $wpdb, $post->ID, $post->post_category );
				if ( ! $cat && 0 !== (int) $post->post_category ) { // If there's no result.
					WP_Legacy_Upgrade_Gateway::insert_old_post_category( $wpdb, $post->ID, $post->post_category );
				}
			}
		endif;
	}

	/** @see upgrade_101() */
	public static function upgrade_101( &$wpdb ) {
		// Clean up indices, add a few.
		WP_Admin_Upgrade_Functions::add_clean_index( $wpdb, $wpdb->posts, 'post_name' );
		WP_Admin_Upgrade_Functions::add_clean_index( $wpdb, $wpdb->posts, 'post_status' );
		WP_Admin_Upgrade_Functions::add_clean_index( $wpdb, $wpdb->categories, 'category_nicename' );
		WP_Admin_Upgrade_Functions::add_clean_index( $wpdb, $wpdb->comments, 'comment_approved' );
		WP_Admin_Upgrade_Functions::add_clean_index( $wpdb, $wpdb->comments, 'comment_post_ID' );
		WP_Admin_Upgrade_Functions::add_clean_index( $wpdb, $wpdb->links, 'link_category' );
		WP_Admin_Upgrade_Functions::add_clean_index( $wpdb, $wpdb->links, 'link_visible' );
	}

	/** @see upgrade_110() */
	public static function upgrade_110( &$wpdb ) {
		// Set user_nicename.
		$users = WP_Legacy_Upgrade_Gateway::read_legacy_user_nicknames( $wpdb );
		foreach ( $users as $user ) {
			if ( '' === $user->user_nicename ) {
				$newname = WP_Formatting_Functions::sanitize_title( $user->user_nickname );
				WP_User_Gateway::update( $wpdb, $user->ID, array( 'user_nicename' => $newname ) );
			}
		}

		// Get the GMT offset, we'll use that later on.
		$all_options = WP_Admin_Upgrade_Functions::get_alloptions_110( $wpdb );

		$time_difference = $all_options->time_difference;

		$server_time    = time() + (int) gmdate( 'Z' );
		$weblogger_time = $server_time + $time_difference * HOUR_IN_SECONDS;
		$gmt_time       = time();

		$diff_gmt_server       = ( $gmt_time - $server_time ) / HOUR_IN_SECONDS;
		$diff_weblogger_server = ( $weblogger_time - $server_time ) / HOUR_IN_SECONDS;
		$diff_gmt_weblogger    = $diff_gmt_server - $diff_weblogger_server;
		$gmt_offset            = -$diff_gmt_weblogger;

		// Add a gmt_offset option, with value $gmt_offset.
		\add_option( 'gmt_offset', $gmt_offset );

		/*
		 * Check if we already set the GMT fields. If we did, then
		 * MAX(post_date_gmt) can't be '0000-00-00 00:00:00'.
		 * <michel_v> I just slapped myself silly for not thinking about it earlier.
		 */
		$got_gmt_fields = ( '0000-00-00 00:00:00' !== WP_Legacy_Upgrade_Gateway::get_latest_legacy_gmt_date( $wpdb ) );

		if ( ! $got_gmt_fields ) {

			// Add or subtract time to all dates, to get GMT dates.
			$add_hours   = (int) $diff_gmt_weblogger;
			$add_minutes = (int) ( 60 * ( $diff_gmt_weblogger - $add_hours ) );
			WP_Legacy_Upgrade_Gateway::convert_legacy_timestamps( $wpdb, $add_hours, $add_minutes );
		}
	}

	/** @see upgrade_130() */
	public static function upgrade_130( &$wpdb ) {
		// Remove extraneous backslashes.
		$posts = WP_Legacy_Upgrade_Gateway::read_legacy_post_content( $wpdb );
		if ( $posts ) {
			foreach ( $posts as $post ) {
				$post_content = addslashes( WP_Admin_Upgrade_Functions::deslash( $post->post_content ) );
				$post_title   = addslashes( WP_Admin_Upgrade_Functions::deslash( $post->post_title ) );
				$post_excerpt = addslashes( WP_Admin_Upgrade_Functions::deslash( $post->post_excerpt ) );
				if ( empty( $post->guid ) ) {
					$guid = WP_Link_Template_Functions::get_permalink( $post->ID );
				} else {
					$guid = $post->guid;
				}

				WP_Post_Gateway::update( $wpdb, $post->ID, compact( 'post_title', 'post_content', 'post_excerpt', 'guid' ) );

			}
		}

		// Remove extraneous backslashes.
		$comments = WP_Legacy_Upgrade_Gateway::read_legacy_comments( $wpdb );
		if ( $comments ) {
			foreach ( $comments as $comment ) {
				$comment_content = WP_Admin_Upgrade_Functions::deslash( $comment->comment_content );
				$comment_author  = WP_Admin_Upgrade_Functions::deslash( $comment->comment_author );

				WP_Comment_Gateway::update( $wpdb, $comment->comment_ID, compact( 'comment_content', 'comment_author' ) );
			}
		}

		// Remove extraneous backslashes.
		$links = WP_Legacy_Upgrade_Gateway::read_legacy_bookmark_content( $wpdb );
		if ( $links ) {
			foreach ( $links as $link ) {
				$link_name        = WP_Admin_Upgrade_Functions::deslash( $link->link_name );
				$link_description = WP_Admin_Upgrade_Functions::deslash( $link->link_description );

				WP_Bookmark_Gateway::update( $wpdb, $link->link_id, compact( 'link_name', 'link_description' ) );
			}
		}

		$active_plugins = WP_Admin_Upgrade_Functions::__get_option( $wpdb, 'active_plugins' );

		/*
		 * If plugins are not stored in an array, they're stored in the old
		 * newline separated format. Convert to new format.
		 */
		if ( ! is_array( $active_plugins ) ) {
			$active_plugins = explode( "\n", trim( $active_plugins ) );
			\update_option( 'active_plugins', $active_plugins );
		}

		WP_Legacy_Upgrade_Gateway::drop_legacy_option_tables( $wpdb );

		WP_Legacy_Upgrade_Gateway::convert_legacy_comment_types( $wpdb );

		WP_Legacy_Upgrade_Gateway::remove_duplicate_legacy_options( $wpdb );

		WP_Admin_Upgrade_Functions::make_site_theme();
	}

	/** @see upgrade_160() */
	public static function upgrade_160( &$wpdb, &$wp_current_db_version ) {
		WP_Admin_Schema_Functions::populate_roles_160();

		$users = WP_Legacy_Upgrade_Gateway::read_legacy_user_rows( $wpdb );
		foreach ( $users as $user ) :
			if ( ! empty( $user->user_firstname ) ) {
				WP_User_Functions::update_user_meta( $user->ID, 'first_name', WP_Formatting_Functions::wp_slash( $user->user_firstname ) );
			}
			if ( ! empty( $user->user_lastname ) ) {
				WP_User_Functions::update_user_meta( $user->ID, 'last_name', WP_Formatting_Functions::wp_slash( $user->user_lastname ) );
			}
			if ( ! empty( $user->user_nickname ) ) {
				WP_User_Functions::update_user_meta( $user->ID, 'nickname', WP_Formatting_Functions::wp_slash( $user->user_nickname ) );
			}
			if ( ! empty( $user->user_level ) ) {
				WP_User_Functions::update_user_meta( $user->ID, $wpdb->prefix . 'user_level', $user->user_level );
			}
			if ( ! empty( $user->user_icq ) ) {
				WP_User_Functions::update_user_meta( $user->ID, 'icq', WP_Formatting_Functions::wp_slash( $user->user_icq ) );
			}
			if ( ! empty( $user->user_aim ) ) {
				WP_User_Functions::update_user_meta( $user->ID, 'aim', WP_Formatting_Functions::wp_slash( $user->user_aim ) );
			}
			if ( ! empty( $user->user_msn ) ) {
				WP_User_Functions::update_user_meta( $user->ID, 'msn', WP_Formatting_Functions::wp_slash( $user->user_msn ) );
			}
			if ( ! empty( $user->user_yim ) ) {
				WP_User_Functions::update_user_meta( $user->ID, 'yim', WP_Formatting_Functions::wp_slash( $user->user_icq ) );
			}
			if ( ! empty( $user->user_description ) ) {
				WP_User_Functions::update_user_meta( $user->ID, 'description', WP_Formatting_Functions::wp_slash( $user->user_description ) );
			}

			if ( isset( $user->user_idmode ) ) :
				$idmode = $user->user_idmode;
				if ( 'nickname' === $idmode ) {
					$id = $user->user_nickname;
				}
				if ( 'login' === $idmode ) {
					$id = $user->user_login;
				}
				if ( 'firstname' === $idmode ) {
					$id = $user->user_firstname;
				}
				if ( 'lastname' === $idmode ) {
					$id = $user->user_lastname;
				}
				if ( 'namefl' === $idmode ) {
					$id = $user->user_firstname . ' ' . $user->user_lastname;
				}
				if ( 'namelf' === $idmode ) {
					$id = $user->user_lastname . ' ' . $user->user_firstname;
				}
				if ( ! $idmode ) {
					$id = $user->user_nickname;
				}
				WP_User_Gateway::update( $wpdb, $user->ID, array( 'display_name' => $id ) );
			endif;

			// FIXME: RESET_CAPS is temporary code to reset roles and caps if flag is set.
			$caps = WP_User_Functions::get_user_meta( $user->ID, $wpdb->prefix . 'capabilities' );
			if ( empty( $caps ) || defined( 'RESET_CAPS' ) ) {
				$level = WP_User_Functions::get_user_meta( $user->ID, $wpdb->prefix . 'user_level', true );
				$role  = WP_Admin_Upgrade_Functions::translate_level_to_role( $level );
				WP_User_Functions::update_user_meta( $user->ID, $wpdb->prefix . 'capabilities', array( $role => true ) );
			}

		endforeach;
		$old_user_fields = array( 'user_firstname', 'user_lastname', 'user_icq', 'user_aim', 'user_msn', 'user_yim', 'user_idmode', 'user_ip', 'user_domain', 'user_browser', 'user_description', 'user_nickname', 'user_level' );
		$wpdb->hide_errors();
		foreach ( $old_user_fields as $old ) {
			WP_Legacy_Upgrade_Gateway::drop_legacy_user_column( $wpdb, $old );
		}
		$wpdb->show_errors();

		// Populate comment_count field of posts table.
		$comments = WP_Legacy_Upgrade_Gateway::read_approved_comment_counts( $wpdb );
		if ( is_array( $comments ) ) {
			foreach ( $comments as $comment ) {
				WP_Post_Gateway::update_comment_count( $wpdb, $comment->comment_post_ID, $comment->c );
			}
		}

		/*
		 * Some alpha versions used a post status of object instead of attachment
		 * and put the mime type in post_type instead of post_mime_type.
		 */
		if ( $wp_current_db_version > 2541 && $wp_current_db_version <= 3091 ) {
			$objects = WP_Legacy_Upgrade_Gateway::read_legacy_attachments( $wpdb );
			foreach ( $objects as $object ) {
				WP_Post_Gateway::update(
					$wpdb,
					$object->ID,
					array(
						'post_status'    => 'attachment',
						'post_mime_type' => $object->post_type,
						'post_type'      => '',
					)
				);

				$meta = WP_Post_Functions::get_post_meta( $object->ID, 'imagedata', true );
				if ( ! empty( $meta['file'] ) ) {
					WP_Post_Functions::update_attached_file( $object->ID, $meta['file'] );
				}
			}
		}
	}

	/** @see upgrade_210() */
	public static function upgrade_210( &$wp_current_db_version, &$wpdb ) {
		if ( $wp_current_db_version < 3506 ) {
			// Update status and type.
			$posts = WP_Legacy_Upgrade_Gateway::read_legacy_post_statuses( $wpdb );

			if ( ! empty( $posts ) ) {
				foreach ( $posts as $post ) {
					$status = $post->post_status;
					$type   = 'post';

					if ( 'static' === $status ) {
						$status = 'publish';
						$type   = 'page';
					} elseif ( 'attachment' === $status ) {
						$status = 'inherit';
						$type   = 'attachment';
					}

					WP_Legacy_Upgrade_Gateway::write_legacy_post_status( $wpdb, $status, $type, $post->ID );
				}
			}
		}

		if ( $wp_current_db_version < 3845 ) {
			WP_Admin_Schema_Functions::populate_roles_210();
		}

		if ( $wp_current_db_version < 3531 ) {
			// Give future posts a post_status of future.
			$now = gmdate( 'Y-m-d H:i:59' );
			WP_Legacy_Upgrade_Gateway::mark_future_posts( $wpdb, $now );

			$posts = WP_Legacy_Upgrade_Gateway::read_future_posts( $wpdb );
			if ( ! empty( $posts ) ) {
				foreach ( $posts as $post ) {
					WP_Cron_Functions::wp_schedule_single_event( WP_Functions_Functions::mysql2date( 'U', $post->post_date, false ), 'publish_future_post', array( $post->ID ) );
				}
			}
		}
	}

	/** @see upgrade_230() */
	public static function upgrade_230( &$wp_current_db_version, &$wpdb ) {
		if ( $wp_current_db_version < 5200 ) {
			WP_Admin_Schema_Functions::populate_roles_230();
		}

		// Convert categories to terms.
		$tt_ids     = array();
		$have_tags  = false;
		$categories = WP_Legacy_Upgrade_Gateway::read_legacy_categories( $wpdb );
		foreach ( $categories as $category ) {
			$term_id     = (int) $category->cat_ID;
			$name        = $category->cat_name;
			$description = $category->category_description;
			$slug        = $category->category_nicename;
			$parent      = $category->category_parent;
			$term_group  = 0;

			// Associate terms with the same slug in a term group and make slugs unique.
			$exists = WP_Legacy_Upgrade_Gateway::find_legacy_terms_by_slug( $wpdb, $slug );
			if ( $exists ) {
				$term_group = $exists[0]->term_group;
				$id         = $exists[0]->term_id;
				$num        = 2;
				do {
					$alt_slug = $slug . "-$num";
					++$num;
					$slug_check = WP_Taxonomy_Gateway::find_slug( $wpdb, $alt_slug );
				} while ( $slug_check );

				$slug = $alt_slug;

				if ( empty( $term_group ) ) {
					$term_group = WP_Legacy_Upgrade_Gateway::find_legacy_term_group( $wpdb ) + 1;
					WP_Legacy_Upgrade_Gateway::assign_legacy_term_group( $wpdb, $term_group, $id );
				}
			}

			WP_Legacy_Upgrade_Gateway::insert_legacy_term( $wpdb, $term_id, $name, $slug, $term_group );

			$count = 0;
			if ( ! empty( $category->category_count ) ) {
				$count    = (int) $category->category_count;
				$taxonomy = 'category';
				WP_Legacy_Upgrade_Gateway::insert_legacy_term_taxonomy( $wpdb, $term_id, $taxonomy, $description, $parent, $count );
				$tt_ids[ $term_id ][ $taxonomy ] = (int) $wpdb->insert_id;
			}

			if ( ! empty( $category->link_count ) ) {
				$count    = (int) $category->link_count;
				$taxonomy = 'link_category';
				WP_Legacy_Upgrade_Gateway::insert_legacy_term_taxonomy( $wpdb, $term_id, $taxonomy, $description, $parent, $count );
				$tt_ids[ $term_id ][ $taxonomy ] = (int) $wpdb->insert_id;
			}

			if ( ! empty( $category->tag_count ) ) {
				$have_tags = true;
				$count     = (int) $category->tag_count;
				$taxonomy  = 'post_tag';
				WP_Taxonomy_Gateway::insert_term_taxonomy( $wpdb, compact( 'term_id', 'taxonomy', 'description', 'parent', 'count' ) );
				$tt_ids[ $term_id ][ $taxonomy ] = (int) $wpdb->insert_id;
			}

			if ( empty( $count ) ) {
				$count    = 0;
				$taxonomy = 'category';
				WP_Taxonomy_Gateway::insert_term_taxonomy( $wpdb, compact( 'term_id', 'taxonomy', 'description', 'parent', 'count' ) );
				$tt_ids[ $term_id ][ $taxonomy ] = (int) $wpdb->insert_id;
			}
		}

		$posts = WP_Legacy_Upgrade_Gateway::read_legacy_post_relationships( $wpdb, $have_tags );
		foreach ( $posts as $post ) {
			$post_id  = (int) $post->post_id;
			$term_id  = (int) $post->category_id;
			$taxonomy = 'category';
			if ( ! empty( $post->rel_type ) && 'tag' === $post->rel_type ) {
				$taxonomy = 'tag';
			}
			$tt_id = $tt_ids[ $term_id ][ $taxonomy ];
			if ( empty( $tt_id ) ) {
				continue;
			}

			WP_Taxonomy_Gateway::insert_relationship( $wpdb, $post_id, $tt_id );
		}

		// < 3570 we used linkcategories. >= 3570 we used categories and link2cat.
		if ( $wp_current_db_version < 3570 ) {
			/*
			 * Create link_category terms for link categories. Create a map of link
			 * category IDs to link_category terms.
			 */
			$link_cat_id_map  = array();
			$default_link_cat = 0;
			$tt_ids           = array();
			$link_cats        = WP_Legacy_Upgrade_Gateway::read_legacy_bookmark_categories( $wpdb );
			foreach ( $link_cats as $category ) {
				$cat_id     = (int) $category->cat_id;
				$term_id    = 0;
				$name       = WP_Formatting_Functions::wp_slash( $category->cat_name );
				$slug       = WP_Formatting_Functions::sanitize_title( $name );
				$term_group = 0;

				// Associate terms with the same slug in a term group and make slugs unique.
				$exists = WP_Legacy_Upgrade_Gateway::find_legacy_terms_by_slug( $wpdb, $slug );
				if ( $exists ) {
					$term_group = $exists[0]->term_group;
					$term_id    = $exists[0]->term_id;
				}

				if ( empty( $term_id ) ) {
					WP_Taxonomy_Gateway::insert_term( $wpdb, compact( 'name', 'slug', 'term_group' ) );
					$term_id = (int) $wpdb->insert_id;
				}

				$link_cat_id_map[ $cat_id ] = $term_id;
				$default_link_cat           = $term_id;

				WP_Taxonomy_Gateway::insert_term_taxonomy(
					$wpdb,
					array(
						'term_id'     => $term_id,
						'taxonomy'    => 'link_category',
						'description' => '',
						'parent'      => 0,
						'count'       => 0,
					)
				);
				$tt_ids[ $term_id ] = (int) $wpdb->insert_id;
			}

			// Associate links to categories.
			$links = WP_Legacy_Upgrade_Gateway::read_legacy_bookmark_rows( $wpdb );
			if ( ! empty( $links ) ) {
				foreach ( $links as $link ) {
					if ( 0 === (int) $link->link_category ) {
						continue;
					}
					if ( ! isset( $link_cat_id_map[ $link->link_category ] ) ) {
						continue;
					}
					$term_id = $link_cat_id_map[ $link->link_category ];
					$tt_id   = $tt_ids[ $term_id ];
					if ( empty( $tt_id ) ) {
						continue;
					}

					WP_Taxonomy_Gateway::insert_relationship( $wpdb, $link->link_id, $tt_id );
				}
			}

			// Set default to the last category we grabbed during the upgrade loop.
			\update_option( 'default_link_category', $default_link_cat );
		} else {
			$links = WP_Legacy_Upgrade_Gateway::read_legacy_bookmark_relationships( $wpdb );
			foreach ( $links as $link ) {
				$link_id  = (int) $link->link_id;
				$term_id  = (int) $link->category_id;
				$taxonomy = 'link_category';
				$tt_id    = $tt_ids[ $term_id ][ $taxonomy ];
				if ( empty( $tt_id ) ) {
					continue;
				}
				WP_Taxonomy_Gateway::insert_relationship( $wpdb, $link_id, $tt_id );
			}
		}

		if ( $wp_current_db_version < 4772 ) {
			// Obsolete linkcategories table.
			WP_Legacy_Upgrade_Gateway::drop_legacy_bookmark_categories( $wpdb );
		}

		// Recalculate all counts.
		$terms = WP_Legacy_Upgrade_Gateway::read_taxonomy_rows( $wpdb );
		foreach ( (array) $terms as $term ) {
			if ( 'post_tag' === $term->taxonomy || 'category' === $term->taxonomy ) {
				$count = WP_Legacy_Upgrade_Gateway::count_legacy_published_posts( $wpdb, $term->term_taxonomy_id );
			} else {
				$count = WP_Taxonomy_Gateway::count_relationships( $wpdb, $term->term_taxonomy_id );
			}
			WP_Taxonomy_Gateway::update_term_count( $wpdb, $term->term_taxonomy_id, $count );
		}
	}

	/** @see upgrade_230_options_table() */
	public static function upgrade_230_options_table( &$wpdb ) {
		$old_options_fields = array( 'option_can_override', 'option_type', 'option_width', 'option_height', 'option_description', 'option_admin_level' );
		$wpdb->hide_errors();
		foreach ( $old_options_fields as $old ) {
			WP_Legacy_Upgrade_Gateway::drop_legacy_option_column( $wpdb, $old );
		}
		$wpdb->show_errors();
	}

	/** @see upgrade_230_old_tables() */
	public static function upgrade_230_old_tables( &$wpdb ) {
		WP_Legacy_Upgrade_Gateway::drop_legacy_category_tables( $wpdb );
	}

	/** @see upgrade_old_slugs() */
	public static function upgrade_old_slugs( &$wpdb ) {
		// Upgrade people who were using the Redirect Old Slugs plugin.
		WP_Legacy_Upgrade_Gateway::rename_old_slug_metadata( $wpdb );
	}

	/** @see upgrade_250() */
	public static function upgrade_250( &$wp_current_db_version ) {
		if ( $wp_current_db_version < 6689 ) {
			WP_Admin_Schema_Functions::populate_roles_250();
		}
	}

	/** @see upgrade_252() */
	public static function upgrade_252( &$wpdb ) {
		WP_Legacy_Upgrade_Gateway::clear_legacy_activation_keys( $wpdb );
	}

	/** @see upgrade_260() */
	public static function upgrade_260( &$wp_current_db_version ) {
		if ( $wp_current_db_version < 8000 ) {
			WP_Admin_Schema_Functions::populate_roles_260();
		}
	}

	/** @see upgrade_270() */
	public static function upgrade_270( &$wp_current_db_version, &$wpdb ) {
		if ( $wp_current_db_version < 8980 ) {
			WP_Admin_Schema_Functions::populate_roles_270();
		}

		// Update post_date for unpublished posts with empty timestamp.
		if ( $wp_current_db_version < 8921 ) {
			WP_Legacy_Upgrade_Gateway::restore_missing_post_dates( $wpdb );
		}
	}

	/** @see upgrade_280() */
	public static function upgrade_280( &$wp_current_db_version, &$wpdb ) {
		if ( $wp_current_db_version < 10360 ) {
			WP_Admin_Schema_Functions::populate_roles_280();
		}
		if ( WP_Load_Functions::is_multisite() ) {
			$start = 0;
			while ( $rows = WP_Legacy_Upgrade_Gateway::read_option_batch( $wpdb, $start ) ) {
				foreach ( $rows as $row ) {
					$value = WP_Functions_Functions::maybe_unserialize( $row->option_value );
					if ( $value === $row->option_value ) {
						$value = stripslashes( $value );
					}
					if ( $value !== $row->option_value ) {
						\update_option( $row->option_name, $value );
					}
				}
				$start += 20;
			}
			\clean_blog_cache( \get_current_blog_id() );
		}
	}

	/** @see upgrade_290() */
	public static function upgrade_290( &$wp_current_db_version ) {
		if ( $wp_current_db_version < 11958 ) {
			/*
			 * Previously, setting depth to 1 would redundantly disable threading,
			 * but now 2 is the minimum depth to avoid confusion.
			 */
			if ( 1 === (int) \get_option( 'thread_comments_depth' ) ) {
				\update_option( 'thread_comments_depth', 2 );
				\update_option( 'thread_comments', 0 );
			}
		}
	}

	/** @see upgrade_300() */
	public static function upgrade_300( &$wp_current_db_version, &$wpdb ) {
		if ( $wp_current_db_version < 15093 ) {
			WP_Admin_Schema_Functions::populate_roles_300();
		}

		if ( $wp_current_db_version < 14139 && WP_Load_Functions::is_multisite() && WP_Functions_Functions::is_main_site() && ! defined( 'MULTISITE' ) && WP_Option_Functions::get_site_option( 'siteurl' ) === false ) {
			WP_Option_Functions::add_site_option( 'siteurl', '' );
		}

		// 3.0 screen options key name changes.
		if ( WP_Admin_Upgrade_Functions::wp_should_upgrade_global_tables() ) {
			WP_Legacy_Upgrade_Gateway::delete_legacy_screen_preferences( $wpdb );
		}
	}

	/** @see upgrade_330() */
	public static function upgrade_330( &$wp_current_db_version, &$wpdb, &$wp_registered_widgets, &$sidebars_widgets ) {
		if ( $wp_current_db_version < 19061 && WP_Admin_Upgrade_Functions::wp_should_upgrade_global_tables() ) {
			WP_Legacy_Upgrade_Gateway::delete_obsolete_admin_preferences( $wpdb );
		}

		if ( $wp_current_db_version >= 11548 ) {
			return;
		}

		$sidebars_widgets  = \get_option( 'sidebars_widgets', array() );
		$_sidebars_widgets = array();

		if ( isset( $sidebars_widgets['wp_inactive_widgets'] ) || empty( $sidebars_widgets ) ) {
			$sidebars_widgets['array_version'] = 3;
		} elseif ( ! isset( $sidebars_widgets['array_version'] ) ) {
			$sidebars_widgets['array_version'] = 1;
		}

		switch ( $sidebars_widgets['array_version'] ) {
			case 1:
				foreach ( (array) $sidebars_widgets as $index => $sidebar ) {
					if ( is_array( $sidebar ) ) {
						foreach ( (array) $sidebar as $i => $name ) {
							$id = strtolower( $name );
							if ( isset( $wp_registered_widgets[ $id ] ) ) {
								$_sidebars_widgets[ $index ][ $i ] = $id;
								continue;
							}

							$id = WP_Formatting_Functions::sanitize_title( $name );
							if ( isset( $wp_registered_widgets[ $id ] ) ) {
								$_sidebars_widgets[ $index ][ $i ] = $id;
								continue;
							}

							$found = false;

							foreach ( $wp_registered_widgets as $widget_id => $widget ) {
								if ( strtolower( $widget['name'] ) === strtolower( $name ) ) {
									$_sidebars_widgets[ $index ][ $i ] = $widget['id'];

									$found = true;
									break;
								} elseif ( WP_Formatting_Functions::sanitize_title( $widget['name'] ) === WP_Formatting_Functions::sanitize_title( $name ) ) {
									$_sidebars_widgets[ $index ][ $i ] = $widget['id'];

									$found = true;
									break;
								}
							}

							if ( $found ) {
								continue;
							}

							unset( $_sidebars_widgets[ $index ][ $i ] );
						}
					}
				}
				$_sidebars_widgets['array_version'] = 2;
				$sidebars_widgets                   = $_sidebars_widgets;
				unset( $_sidebars_widgets );

				// Intentional fall-through to upgrade to the next version.
			case 2:
				$sidebars_widgets                  = \retrieve_widgets();
				$sidebars_widgets['array_version'] = 3;
				\update_option( 'sidebars_widgets', $sidebars_widgets );
		}
	}

	/** @see upgrade_340() */
	public static function upgrade_340( &$wp_current_db_version, &$wpdb ) {
		if ( $wp_current_db_version < 19798 ) {
			$wpdb->hide_errors();
			WP_Schema_Gateway::drop_options_blog_id( $wpdb );
			$wpdb->show_errors();
		}

		if ( $wp_current_db_version < 19799 ) {
			$wpdb->hide_errors();
			WP_Schema_Gateway::drop_comment_approved_index( $wpdb );
			$wpdb->show_errors();
		}

		if ( $wp_current_db_version < 20022 && WP_Admin_Upgrade_Functions::wp_should_upgrade_global_tables() ) {
			WP_Legacy_Upgrade_Gateway::delete_obsolete_theme_preferences( $wpdb );
		}

		if ( $wp_current_db_version < 20080 ) {
			if ( 'yes' === WP_Legacy_Upgrade_Gateway::get_legacy_uninstall_autoload( $wpdb ) ) {
				$uninstall_plugins = \get_option( 'uninstall_plugins' );
				\delete_option( 'uninstall_plugins' );
				\add_option( 'uninstall_plugins', $uninstall_plugins, '', false );
			}
		}
	}

	/** @see upgrade_350() */
	public static function upgrade_350( &$wp_current_db_version, &$wpdb ) {
		if ( $wp_current_db_version < 22006 && WP_Legacy_Upgrade_Gateway::find_any_bookmark( $wpdb ) ) {
			\update_option( 'link_manager_enabled', 1 ); // Previously set to 0 by populate_options().
		}

		if ( $wp_current_db_version < 21811 && WP_Admin_Upgrade_Functions::wp_should_upgrade_global_tables() ) {
			$meta_keys = array();
			foreach ( array_merge( \get_post_types(), \get_taxonomies() ) as $name ) {
				if ( str_contains( $name, '-' ) ) {
					$meta_keys[] = 'edit_' . str_replace( '-', '_', $name ) . '_per_page';
				}
			}
			if ( $meta_keys ) {
				WP_Legacy_Upgrade_Gateway::delete_legacy_paging_preferences( $wpdb, $meta_keys );
			}
		}

		if ( $wp_current_db_version < 22422 ) {
			$term = WP_Taxonomy_Functions::get_term_by( 'slug', 'post-format-standard', 'post_format' );
			if ( $term ) {
				\wp_delete_term( $term->term_id, 'post_format' );
			}
		}
	}

	/** @see upgrade_370() */
	public static function upgrade_370( &$wp_current_db_version ) {
		if ( $wp_current_db_version < 25824 ) {
			WP_Cron_Functions::wp_clear_scheduled_hook( 'wp_auto_updates_maybe_update' );
		}
	}

	/** @see upgrade_372() */
	public static function upgrade_372( &$wp_current_db_version ) {
		if ( $wp_current_db_version < 26148 ) {
			WP_Cron_Functions::wp_clear_scheduled_hook( 'wp_maybe_auto_update' );
		}
	}

	/** @see upgrade_380() */
	public static function upgrade_380( &$wp_current_db_version ) {
		if ( $wp_current_db_version < 26691 ) {
			WP_Admin_Plugin_Functions::deactivate_plugins( array( 'mp6/mp6.php' ), true );
		}
	}

	/** @see upgrade_400() */
	public static function upgrade_400( &$wp_current_db_version ) {
		if ( $wp_current_db_version < 29630 ) {
			if ( ! WP_Load_Functions::is_multisite() && false === \get_option( 'WPLANG' ) ) {
				if ( defined( 'WPLANG' ) && ( '' !== WPLANG ) && in_array( WPLANG, \get_available_languages(), true ) ) {
					\update_option( 'WPLANG', WPLANG );
				} else {
					\update_option( 'WPLANG', '' );
				}
			}
		}
	}

	/** @see upgrade_420() */
	public static function upgrade_420() {}

	/** @see upgrade_430() */
	public static function upgrade_430( &$wp_current_db_version, &$wpdb ) {
		if ( $wp_current_db_version < 32364 ) {
			WP_Admin_Upgrade_Functions::upgrade_430_fix_comments( $wpdb );
		}

		// Shared terms are split in a separate process.
		if ( $wp_current_db_version < 32814 ) {
			\update_option( 'finished_splitting_shared_terms', 0 );
			WP_Cron_Functions::wp_schedule_single_event( time() + ( 1 * MINUTE_IN_SECONDS ), 'wp_split_shared_term_batch' );
		}

		if ( $wp_current_db_version < 33055 && 'utf8mb4' === $wpdb->charset ) {
			if ( WP_Load_Functions::is_multisite() ) {
				$tables = $wpdb->tables( 'blog' );
			} else {
				$tables = $wpdb->tables( 'all' );
				if ( ! WP_Admin_Upgrade_Functions::wp_should_upgrade_global_tables() ) {
					$global_tables = $wpdb->tables( 'global' );
					$tables        = array_diff_assoc( $tables, $global_tables );
				}
			}

			foreach ( $tables as $table ) {
				WP_Admin_Upgrade_Functions::maybe_convert_table_to_utf8mb4( $wpdb, $table );
			}
		}
	}

	/** @see upgrade_430_fix_comments() */
	public static function upgrade_430_fix_comments( &$wpdb ) {
		$content_length = $wpdb->get_col_length( $wpdb->comments, 'comment_content' );

		if ( false === $content_length ) {
			$content_length = array(
				'type'   => 'byte',
				'length' => 65535,
			);
		}

		if ( ! is_array( $content_length ) || 'byte' !== $content_length['type'] || 0 === $content_length['length'] ) {
			// Sites with malformed DB schemas are on their own.
			return;
		}

		$allowed_length = (int) $content_length['length'] - 10;

		$comments = WP_Legacy_Upgrade_Gateway::find_legacy_oversize_comments( $wpdb, $allowed_length );

		foreach ( $comments as $comment ) {
			\wp_delete_comment( $comment->comment_ID, true );
		}
	}

	/** @see upgrade_431() */
	public static function upgrade_431() {
		// Fix incorrect cron entries for term splitting.
		$cron_array = WP_Cron_Functions::_get_cron_array();
		if ( isset( $cron_array['wp_batch_split_terms'] ) ) {
			unset( $cron_array['wp_batch_split_terms'] );
			WP_Cron_Functions::_set_cron_array( $cron_array );
		}
	}

	/** @see upgrade_440() */
	public static function upgrade_440( &$wp_current_db_version, &$wpdb ) {
		if ( $wp_current_db_version < 34030 ) {
			WP_Schema_Gateway::expand_legacy_option_name( $wpdb );
		}

		// Remove the unused 'add_users' role.
		$roles = \wp_roles();
		foreach ( $roles->role_objects as $role ) {
			if ( $role->has_cap( 'add_users' ) ) {
				$role->remove_cap( 'add_users' );
			}
		}
	}

	/** @see upgrade_450() */
	public static function upgrade_450( &$wp_current_db_version, &$wpdb ) {
		if ( $wp_current_db_version < 36180 ) {
			WP_Cron_Functions::wp_clear_scheduled_hook( 'wp_maybe_auto_update' );
		}

		// Remove unused email confirmation options, moved to usermeta.
		if ( $wp_current_db_version < 36679 && WP_Load_Functions::is_multisite() ) {
			WP_Legacy_Upgrade_Gateway::delete_legacy_email_confirmations( $wpdb );
		}

		// Remove unused user setting for wpLink.
		WP_Option_Functions::delete_user_setting( 'wplink' );
	}

	/** @see upgrade_460() */
	public static function upgrade_460( &$wp_current_db_version ) {
		// Remove unused post meta.
		if ( $wp_current_db_version < 37854 ) {
			WP_Post_Functions::delete_post_meta_by_key( '_post_restored_from' );
		}

		// Remove plugins with callback as an array object/method as the uninstall hook, see #13786.
		if ( $wp_current_db_version < 37965 ) {
			$uninstall_plugins = \get_option( 'uninstall_plugins', array() );

			if ( ! empty( $uninstall_plugins ) ) {
				foreach ( $uninstall_plugins as $basename => $callback ) {
					if ( is_array( $callback ) && is_object( $callback[0] ) ) {
						unset( $uninstall_plugins[ $basename ] );
					}
				}

				\update_option( 'uninstall_plugins', $uninstall_plugins );
			}
		}
	}

	/** @see upgrade_500() */
	public static function upgrade_500() {
	}

	/** @see upgrade_510() */
	public static function upgrade_510() {
		WP_Option_Functions::delete_site_option( 'upgrade_500_was_gutenberg_active' );
	}

	/** @see upgrade_530() */
	public static function upgrade_530() {
		/*
		 * The `admin_email_lifespan` option may have been set by an admin that just logged in,
		 * saw the verification screen, clicked on a button there, and is now upgrading the db,
		 * or by populate_options() that is called earlier in upgrade_all().
		 * In the second case `admin_email_lifespan` should be reset so the verification screen
		 * is shown next time an admin logs in.
		 */
		if ( function_exists( 'current_user_can' ) && ! WP_Capabilities_Functions::current_user_can( 'manage_options' ) ) {
			\update_option( 'admin_email_lifespan', 0 );
		}
	}

	/** @see upgrade_550() */
	public static function upgrade_550( &$wp_current_db_version ) {
		if ( $wp_current_db_version < 48121 ) {
			$comment_previously_approved = \get_option( 'comment_whitelist', '' );
			\update_option( 'comment_previously_approved', $comment_previously_approved );
			\delete_option( 'comment_whitelist' );
		}

		if ( $wp_current_db_version < 48575 ) {
			// Use more clear and inclusive language.
			$disallowed_list = \get_option( 'blacklist_keys' );

			/*
			 * This option key was briefly renamed `blocklist_keys`.
			 * Account for sites that have this key present when the original key does not exist.
			 */
			if ( false === $disallowed_list ) {
				$disallowed_list = \get_option( 'blocklist_keys' );
			}

			\update_option( 'disallowed_keys', $disallowed_list );
			\delete_option( 'blacklist_keys' );
			\delete_option( 'blocklist_keys' );
		}

		if ( $wp_current_db_version < 48748 ) {
			\update_option( 'finished_updating_comment_type', 0 );
			WP_Cron_Functions::wp_schedule_single_event( time() + ( 1 * MINUTE_IN_SECONDS ), 'wp_update_comment_type_batch' );
		}
	}

	/** @see upgrade_560() */
	public static function upgrade_560( &$wp_current_db_version, &$wpdb ) {
		if ( $wp_current_db_version < 49572 ) {
			/*
			 * Clean up the `post_category` column removed from schema in version 2.8.0.
			 * Its presence may conflict with `WP_Post::__get()`.
			 */
			$post_category_exists = WP_Schema_Gateway::has_legacy_post_category( $wpdb );
			if ( ! is_null( $post_category_exists ) ) {
				WP_Schema_Gateway::drop_legacy_post_category( $wpdb );
			}

			/*
			 * When upgrading from WP < 5.6.0 set the core major auto-updates option to `unset` by default.
			 * This overrides the same option from populate_options() that is intended for new installs.
			 * See https://core.trac.wordpress.org/ticket/51742.
			 */
			\update_option( 'auto_update_core_major', 'unset' );
		}

		if ( $wp_current_db_version < 49632 ) {
			/*
			 * Regenerate the .htaccess file to add the `HTTP_AUTHORIZATION` rewrite rule.
			 * See https://core.trac.wordpress.org/ticket/51723.
			 */
			\save_mod_rewrite_rules();
		}

		if ( $wp_current_db_version < 49735 ) {
			WP_Option_Functions::delete_transient( 'dirsize_cache' );
		}

		if ( $wp_current_db_version < 49752 ) {
			$results = WP_Legacy_Upgrade_Gateway::find_legacy_password_usage( $wpdb );

			if ( ! empty( $results ) ) {
				$network_id = WP_Functions_Functions::get_main_network_id();
				\update_network_option( $network_id, WP_Application_Passwords::OPTION_KEY_IN_USE, 1 );
			}
		}
	}

	/** @see upgrade_590() */
	public static function upgrade_590( &$wp_current_db_version ) {
		if ( $wp_current_db_version < 51917 ) {
			$crons = WP_Cron_Functions::_get_cron_array();

			if ( $crons && is_array( $crons ) ) {
				// Remove errant `false` values, see #53950, #54906.
				$crons = array_filter( $crons );
				WP_Cron_Functions::_set_cron_array( $crons );
			}
		}
	}

	/** @see upgrade_600() */
	public static function upgrade_600( &$wp_current_db_version ) {
		if ( $wp_current_db_version < 53011 ) {
			\wp_update_user_counts();
		}
	}

	/** @see upgrade_630() */
	public static function upgrade_630( &$wp_current_db_version ) {
		if ( $wp_current_db_version < 55853 ) {
			if ( ! WP_Load_Functions::is_multisite() ) {
				// Replace non-autoload option can_compress_scripts with autoload option, see #55270
				$can_compress_scripts = \get_option( 'can_compress_scripts', false );
				if ( false !== $can_compress_scripts ) {
					\delete_option( 'can_compress_scripts' );
					\add_option( 'can_compress_scripts', $can_compress_scripts, '', true );
				}
			}
		}
	}

	/** @see upgrade_640() */
	public static function upgrade_640( &$wp_current_db_version ) {
		if ( $wp_current_db_version < 56657 ) {
			// Enable attachment pages.
			\update_option( 'wp_attachment_pages_enabled', 1 );

			// Remove the wp_https_detection cron. Https status is checked directly in an async Site Health check.
			$scheduled = WP_Cron_Functions::wp_get_scheduled_event( 'wp_https_detection' );
			if ( $scheduled ) {
				WP_Cron_Functions::wp_clear_scheduled_hook( 'wp_https_detection' );
			}
		}
	}

	/** @see upgrade_650() */
	public static function upgrade_650( &$wp_current_db_version, &$wpdb ) {
		if ( $wp_current_db_version < 57155 ) {
			$stylesheet = WP_Theme_Functions::get_stylesheet();

			// Set autoload=no for all themes except the current one.
			$theme_mods_options = WP_Legacy_Upgrade_Gateway::find_other_autoloaded_theme_mods( $wpdb, $stylesheet );

			$autoload = array_fill_keys( $theme_mods_options, false );
			\wp_set_option_autoload_values( $autoload );
		}
	}

	/** @see upgrade_670() */
	public static function upgrade_670( &$wp_current_db_version ) {
		if ( $wp_current_db_version < 58975 ) {
			$options = array(
				'recently_activated',
				'_wp_suggested_policy_text_has_changed',
				'dashboard_widget_options',
				'ftp_credentials',
				'adminhash',
				'nav_menu_options',
				'wp_force_deactivated_plugins',
				'delete_blog_hash',
				'allowedthemes',
				'recovery_keys',
				'https_detection_errors',
				'fresh_site',
			);

			WP_Option_Functions::wp_set_options_autoload( $options, false );
		}
	}

	/** @see upgrade_682() */
	public static function upgrade_682( &$wp_current_db_version ) {
		if ( $wp_current_db_version < 60421 ) {
			// Upgrade Ping-O-Matic and Twingly to use HTTPS.
			$ping_sites_value = \get_option( 'ping_sites' );
			$ping_sites_value = explode( "\n", $ping_sites_value );
			$ping_sites_value = array_map(
				function ( $url ) {
					$url = trim( $url );
					$url = WP_Formatting_Functions::sanitize_url( $url );
					if (
						str_ends_with( WP_Formatting_Functions::trailingslashit( $url ), '://rpc.pingomatic.com/' )
						|| str_ends_with( WP_Formatting_Functions::trailingslashit( $url ), '://rpc.twingly.com/' )
					) {
						$url = WP_Link_Template_Functions::set_url_scheme( $url, 'https' );
					}
					return $url;
				},
				$ping_sites_value
			);
			$ping_sites_value = array_filter( $ping_sites_value );
			$ping_sites_value = implode( "\n", $ping_sites_value );
			\update_option( 'ping_sites', $ping_sites_value );
		}
	}

	/** @see upgrade_700() */
	public static function upgrade_700( &$wp_current_db_version, &$wpdb ) {
		// Migrate users with 'fresh' admin color to 'modern'.
		if ( $wp_current_db_version < 61644 ) {
			WP_Legacy_Upgrade_Gateway::migrate_legacy_admin_color( $wpdb );
		}
	}

	/** @see upgrade_network() */
	public static function upgrade_network( &$wp_current_db_version, &$wpdb ) {
		// Always clear expired transients.
		\delete_expired_transients( true );

		// 2.8.0
		if ( $wp_current_db_version < 11549 ) {
			$wpmu_sitewide_plugins   = WP_Option_Functions::get_site_option( 'wpmu_sitewide_plugins' );
			$active_sitewide_plugins = WP_Option_Functions::get_site_option( 'active_sitewide_plugins' );
			if ( $wpmu_sitewide_plugins ) {
				if ( ! $active_sitewide_plugins ) {
					$sitewide_plugins = (array) $wpmu_sitewide_plugins;
				} else {
					$sitewide_plugins = array_merge( (array) $active_sitewide_plugins, (array) $wpmu_sitewide_plugins );
				}

				WP_Option_Functions::update_site_option( 'active_sitewide_plugins', $sitewide_plugins );
			}
			WP_Option_Functions::delete_site_option( 'wpmu_sitewide_plugins' );
			WP_Option_Functions::delete_site_option( 'deactivated_sitewide_plugins' );

			$start = 0;
			while ( $rows = WP_Legacy_Upgrade_Gateway::read_network_option_batch( $wpdb, $start ) ) {
				foreach ( $rows as $row ) {
					$value = $row->meta_value;
					if ( ! @unserialize( $value ) ) {
						$value = stripslashes( $value );
					}
					if ( $value !== $row->meta_value ) {
						WP_Option_Functions::update_site_option( $row->meta_key, $value );
					}
				}
				$start += 20;
			}
		}

		// 3.0.0
		if ( $wp_current_db_version < 13576 ) {
			WP_Option_Functions::update_site_option( 'global_terms_enabled', '1' );
		}

		// 3.3.0
		if ( $wp_current_db_version < 19390 ) {
			WP_Option_Functions::update_site_option( 'initial_db_version', $wp_current_db_version );
		}

		if ( $wp_current_db_version < 19470 ) {
			if ( false === WP_Option_Functions::get_site_option( 'active_sitewide_plugins' ) ) {
				WP_Option_Functions::update_site_option( 'active_sitewide_plugins', array() );
			}
		}

		// 3.4.0
		if ( $wp_current_db_version < 20148 ) {
			// 'allowedthemes' keys things by stylesheet. 'allowed_themes' keyed things by name.
			$allowedthemes  = WP_Option_Functions::get_site_option( 'allowedthemes' );
			$allowed_themes = WP_Option_Functions::get_site_option( 'allowed_themes' );
			if ( false === $allowedthemes && is_array( $allowed_themes ) && $allowed_themes ) {
				$converted = array();
				$themes    = \wp_get_themes();
				foreach ( $themes as $stylesheet => $theme_data ) {
					if ( isset( $allowed_themes[ $theme_data->get( 'Name' ) ] ) ) {
						$converted[ $stylesheet ] = true;
					}
				}
				WP_Option_Functions::update_site_option( 'allowedthemes', $converted );
				WP_Option_Functions::delete_site_option( 'allowed_themes' );
			}
		}

		// 3.5.0
		if ( $wp_current_db_version < 21823 ) {
			WP_Option_Functions::update_site_option( 'ms_files_rewriting', '1' );
		}

		// 3.5.2
		if ( $wp_current_db_version < 24448 ) {
			$illegal_names = WP_Option_Functions::get_site_option( 'illegal_names' );
			if ( is_array( $illegal_names ) && count( $illegal_names ) === 1 ) {
				$illegal_name  = reset( $illegal_names );
				$illegal_names = explode( ' ', $illegal_name );
				WP_Option_Functions::update_site_option( 'illegal_names', $illegal_names );
			}
		}

		// 4.2.0
		if ( $wp_current_db_version < 31351 && 'utf8mb4' === $wpdb->charset ) {
			if ( WP_Admin_Upgrade_Functions::wp_should_upgrade_global_tables() ) {
				WP_Schema_Gateway::shorten_user_meta_key_index( $wpdb );
				WP_Schema_Gateway::shorten_network_domain_index( $wpdb );
				WP_Schema_Gateway::shorten_network_meta_key_index( $wpdb );
				WP_Schema_Gateway::shorten_signup_domain_path_index( $wpdb );

				$tables = $wpdb->tables( 'global' );

				// sitecategories may not exist.
				if ( ! WP_Schema_Gateway::has_legacy_site_categories( $wpdb, $tables['sitecategories'] ) ) {
					unset( $tables['sitecategories'] );
				}

				foreach ( $tables as $table ) {
					WP_Admin_Upgrade_Functions::maybe_convert_table_to_utf8mb4( $wpdb, $table );
				}
			}
		}

		// 4.3.0
		if ( $wp_current_db_version < 33055 && 'utf8mb4' === $wpdb->charset ) {
			if ( WP_Admin_Upgrade_Functions::wp_should_upgrade_global_tables() ) {
				$upgrade = false;
				$indexes = WP_Schema_Gateway::get_signup_indexes( $wpdb );
				foreach ( $indexes as $index ) {
					if ( 'domain_path' === $index->Key_name && 'domain' === $index->Column_name && '140' !== $index->Sub_part ) {
						$upgrade = true;
						break;
					}
				}

				if ( $upgrade ) {
					WP_Schema_Gateway::shorten_signup_domain_path_index( $wpdb );
				}

				$tables = $wpdb->tables( 'global' );

				// sitecategories may not exist.
				if ( ! WP_Schema_Gateway::has_legacy_site_categories( $wpdb, $tables['sitecategories'] ) ) {
					unset( $tables['sitecategories'] );
				}

				foreach ( $tables as $table ) {
					WP_Admin_Upgrade_Functions::maybe_convert_table_to_utf8mb4( $wpdb, $table );
				}
			}
		}

		// 5.1.0
		if ( $wp_current_db_version < 44467 ) {
			$network_id = WP_Functions_Functions::get_main_network_id();
			\delete_network_option( $network_id, 'site_meta_supported' );
			\is_site_meta_supported();
		}

		// 7.2.0
		if ( $wp_current_db_version < 64486 ) {
			// The compression test that set this option was removed.
			WP_Option_Functions::delete_site_option( 'can_compress_scripts' );
		}
	}

	/** @see maybe_create_table() */
	public static function maybe_create_table( &$wpdb, $table_name, $create_ddl ) {
		return WP_Schema_Gateway::maybe_create_table( $wpdb, $table_name, $create_ddl );
	}

	/** @see drop_index() */
	public static function drop_index( &$wpdb, $table, $index ) {
		return WP_Schema_Gateway::drop_index( $wpdb, $table, $index );
	}

	/** @see add_clean_index() */
	public static function add_clean_index( &$wpdb, $table, $index ) {
		WP_Admin_Upgrade_Functions::drop_index( $wpdb, $table, $index );
		WP_Schema_Gateway::add_index( $wpdb, $table, $index );

		return true;
	}

	/** @see maybe_add_column() */
	public static function maybe_add_column( &$wpdb, $table_name, $column_name, $create_ddl ) {
		return WP_Install_Schema_Transaction::maybe_add_column( $wpdb, $table_name, $column_name, $create_ddl );
	}

	/** @see maybe_convert_table_to_utf8mb4() */
	public static function maybe_convert_table_to_utf8mb4( &$wpdb, $table ) {
		return WP_Schema_Gateway::maybe_convert_table_to_utf8mb4( $wpdb, $table );
	}

	/** @see get_alloptions_110() */
	public static function get_alloptions_110( &$wpdb, ?callable $create_object = null ) {
		$create_object ??= array( WP_Object_Factory::class, 'create_std_class' );

		$all_options = $create_object();
		$options     = WP_Option_Gateway::find_all_values( $wpdb );
		if ( $options ) {
			foreach ( $options as $option ) {
				if ( 'siteurl' === $option->option_name || 'home' === $option->option_name || 'category_base' === $option->option_name ) {
					$option->option_value = WP_Formatting_Functions::untrailingslashit( $option->option_value );
				}
				$all_options->{$option->option_name} = stripslashes( $option->option_value );
			}
		}
		return $all_options;
	}

	/** @see __get_option() */
	public static function __get_option( &$wpdb, $setting ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionDoubleUnderscore,PHPCompatibility.FunctionNameRestrictions.ReservedFunctionNames.FunctionDoubleUnderscore
		if ( 'home' === $setting && defined( 'WP_HOME' ) ) {
			return WP_Formatting_Functions::untrailingslashit( WP_HOME );
		}

		if ( 'siteurl' === $setting && defined( 'WP_SITEURL' ) ) {
			return WP_Formatting_Functions::untrailingslashit( WP_SITEURL );
		}

		$option = WP_Option_Gateway::find_legacy_value( $wpdb, $setting );

		if ( 'home' === $setting && ! $option ) {
			return WP_Admin_Upgrade_Functions::__get_option( $wpdb, 'siteurl' );
		}

		if ( in_array( $setting, array( 'siteurl', 'home', 'category_base', 'tag_base', 'wp_random_base' ), true ) ) {
			$option = WP_Formatting_Functions::untrailingslashit( $option );
		}

		return WP_Functions_Functions::maybe_unserialize( $option );
	}

	/** @see deslash() */
	public static function deslash( $content ) {
		// Note: \\\ inside a regex denotes a single backslash.

		/*
		 * Replace one or more backslashes followed by a single quote with
		 * a single quote.
		 */
		$content = preg_replace( "/\\\+'/", "'", $content );

		/*
		 * Replace one or more backslashes followed by a double quote with
		 * a double quote.
		 */
		$content = preg_replace( '/\\\+"/', '"', $content );

		// Replace one or more backslashes with one backslash.
		$content = preg_replace( '/\\\+/', '\\', $content );

		return $content;
	}

	/** @see dbDelta() */
	public static function dbDelta( &$wpdb, $queries = '', $execute = true ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid
		if ( in_array( $queries, array( '', 'all', 'blog', 'global', 'ms_global' ), true ) ) {
			$queries = \wp_get_db_schema( $queries );
		}

		// Separate individual queries into an array.
		if ( ! is_array( $queries ) ) {
			$queries = explode( ';', $queries );
			$queries = array_filter( $queries );
		}

		/**
		 * Filters the dbDelta SQL queries.
		 *
		 * @since 3.3.0
		 *
		 * @param string[] $queries An array of dbDelta SQL queries.
		 */
		$queries = apply_filters( 'dbdelta_queries', $queries );

		$cqueries   = array(); // Creation queries.
		$iqueries   = array(); // Insertion queries.
		$for_update = array();

		// Create a tablename index for an array ($cqueries) of recognized query types.
		foreach ( $queries as $qry ) {
			if ( preg_match( '|CREATE TABLE ([^ ]*)|', $qry, $matches ) ) {
				$table_name = trim( $matches[1], '`' );

				$cqueries[ $table_name ]   = $qry;
				$for_update[ $table_name ] = 'Created table ' . $matches[1];
				continue;
			}

			if ( preg_match( '|CREATE DATABASE ([^ ]*)|', $qry, $matches ) ) {
				array_unshift( $cqueries, $qry );
				continue;
			}

			if ( preg_match( '|INSERT INTO ([^ ]*)|', $qry, $matches ) ) {
				$iqueries[] = $qry;
				continue;
			}

			if ( preg_match( '|UPDATE ([^ ]*)|', $qry, $matches ) ) {
				$iqueries[] = $qry;
				continue;
			}
		}

		/**
		 * Filters the dbDelta SQL queries for creating tables and/or databases.
		 *
		 * Queries filterable via this hook contain "CREATE TABLE" or "CREATE DATABASE".
		 *
		 * @since 3.3.0
		 *
		 * @param string[] $cqueries An array of dbDelta create SQL queries.
		 */
		$cqueries = apply_filters( 'dbdelta_create_queries', $cqueries );

		/**
		 * Filters the dbDelta SQL queries for inserting or updating.
		 *
		 * Queries filterable via this hook contain "INSERT INTO" or "UPDATE".
		 *
		 * @since 3.3.0
		 *
		 * @param string[] $iqueries An array of dbDelta insert or update SQL queries.
		 */
		$iqueries = apply_filters( 'dbdelta_insert_queries', $iqueries );

		$text_fields = array( 'tinytext', 'text', 'mediumtext', 'longtext' );
		$blob_fields = array( 'tinyblob', 'blob', 'mediumblob', 'longblob' );
		$int_fields  = array( 'tinyint', 'smallint', 'mediumint', 'int', 'integer', 'bigint' );

		/*
		 * Display widths that a server applies by itself when an integer definition omits one.
		 * MariaDB does this in every version, as did MySQL before 8.0.17.
		 */
		$int_display_widths = array(
			'tinyint'   => array(
				'signed'   => 4,
				'unsigned' => 3,
			),
			'smallint'  => array(
				'signed'   => 6,
				'unsigned' => 5,
			),
			'mediumint' => array(
				'signed'   => 9,
				'unsigned' => 8,
			),
			'int'       => array(
				'signed'   => 11,
				'unsigned' => 10,
			),
			'bigint'    => array(
				'signed'   => 20,
				'unsigned' => 20,
			),
		);

		$global_tables  = $wpdb->tables( 'global' );
		$db_version     = $wpdb->db_version();
		$db_server_info = $wpdb->db_server_info();

		foreach ( $cqueries as $table => $qry ) {
			// Upgrade global tables only for the main site. Don't upgrade at all if conditions are not optimal.
			if ( in_array( $table, $global_tables, true ) && ! WP_Admin_Upgrade_Functions::wp_should_upgrade_global_tables() ) {
				unset( $cqueries[ $table ], $for_update[ $table ] );
				continue;
			}

			// Fetch the table column structure from the database.
			$suppress    = $wpdb->suppress_errors();
			$tablefields = WP_Schema_Gateway::describe_table( $wpdb, $table );
			$wpdb->suppress_errors( $suppress );

			if ( ! $tablefields ) {
				continue;
			}

			// Clear the field and index arrays.
			$cfields                  = array();
			$indices                  = array();
			$indices_without_subparts = array();

			// Get all of the field names in the query from between the parentheses.
			preg_match( '|\((.*)\)|ms', $qry, $match2 );
			$qryline = trim( $match2[1] );

			// Separate field lines into an array.
			$flds = explode( "\n", $qryline );

			// For every field line specified in the query.
			foreach ( $flds as $fld ) {
				$fld = trim( $fld, " \t\n\r\0\x0B," ); // Default trim characters, plus ','.

				// Extract the field name.
				preg_match( '|^([^ ]*)|', $fld, $fvals );
				$fieldname            = trim( $fvals[1], '`' );
				$fieldname_lowercased = strtolower( $fieldname );

				// Verify the found field name.
				$validfield = true;
				switch ( $fieldname_lowercased ) {
					case '':
					case 'primary':
					case 'index':
					case 'fulltext':
					case 'unique':
					case 'key':
					case 'spatial':
						$validfield = false;

						/*
						 * Normalize the index definition.
						 *
						 * This is done so the definition can be compared against the result of a
						 * `SHOW INDEX FROM $table_name` query which returns the current table
						 * index information.
						 */

						// Extract type, name and columns from the definition.
						preg_match(
							'/^
							(?P<index_type>             # 1) Type of the index.
								PRIMARY\s+KEY|(?:UNIQUE|FULLTEXT|SPATIAL)\s+(?:KEY|INDEX)|KEY|INDEX
							)
							\s+                         # Followed by at least one white space character.
							(?:                         # Name of the index. Optional if type is PRIMARY KEY.
								`?                      # Name can be escaped with a backtick.
									(?P<index_name>     # 2) Name of the index.
										(?:[0-9a-zA-Z$_-]|[\xC2-\xDF][\x80-\xBF])+
									)
								`?                      # Name can be escaped with a backtick.
								\s+                     # Followed by at least one white space character.
							)*
							\(                          # Opening bracket for the columns.
								(?P<index_columns>
									.+?                 # 3) Column names, index prefixes, and orders.
								)
							\)                          # Closing bracket for the columns.
						$/imx',
							$fld,
							$index_matches
						);

						// Uppercase the index type and normalize space characters.
						$index_type = strtoupper( preg_replace( '/\s+/', ' ', trim( $index_matches['index_type'] ) ) );

						// 'INDEX' is a synonym for 'KEY', standardize on 'KEY'.
						$index_type = str_replace( 'INDEX', 'KEY', $index_type );

						// Escape the index name with backticks. An index for a primary key has no name.
						$index_name = ( 'PRIMARY KEY' === $index_type ) ? '' : '`' . strtolower( $index_matches['index_name'] ) . '`';

						// Parse the columns. Multiple columns are separated by a comma.
						$index_columns                  = array_map( 'trim', explode( ',', $index_matches['index_columns'] ) );
						$index_columns_without_subparts = $index_columns;

						// Normalize columns.
						foreach ( $index_columns as $id => &$index_column ) {
							// Extract column name and number of indexed characters (sub_part).
							preg_match(
								'/
								`?                      # Name can be escaped with a backtick.
									(?P<column_name>    # 1) Name of the column.
										(?:[0-9a-zA-Z$_-]|[\xC2-\xDF][\x80-\xBF])+
									)
								`?                      # Name can be escaped with a backtick.
								(?:                     # Optional sub part.
									\s*                 # Optional white space character between name and opening bracket.
									\(                  # Opening bracket for the sub part.
										\s*             # Optional white space character after opening bracket.
										(?P<sub_part>
											\d+         # 2) Number of indexed characters.
										)
										\s*             # Optional white space character before closing bracket.
									\)                  # Closing bracket for the sub part.
								)?
							/x',
								$index_column,
								$index_column_matches
							);

							// Escape the column name with backticks.
							$index_column = '`' . $index_column_matches['column_name'] . '`';

							// We don't need to add the subpart to $index_columns_without_subparts
							$index_columns_without_subparts[ $id ] = $index_column;

							// Append the optional sup part with the number of indexed characters.
							if ( isset( $index_column_matches['sub_part'] ) ) {
								$index_column .= '(' . $index_column_matches['sub_part'] . ')';
							}
						}

						// Build the normalized index definition and add it to the list of indices.
						$indices[]                  = "{$index_type} {$index_name} (" . implode( ',', $index_columns ) . ')';
						$indices_without_subparts[] = "{$index_type} {$index_name} (" . implode( ',', $index_columns_without_subparts ) . ')';

						// Destroy no longer needed variables.
						unset( $index_column, $index_column_matches, $index_matches, $index_type, $index_name, $index_columns, $index_columns_without_subparts );

						break;
				}

				// If it's a valid field, add it to the field array.
				if ( $validfield ) {
					$cfields[ $fieldname_lowercased ] = $fld;
				}
			}

			// For every field in the table.
			foreach ( $tablefields as $tablefield ) {
				$tablefield_field_lowercased = strtolower( $tablefield->Field );
				$tablefield_type_lowercased  = strtolower( $tablefield->Type );

				$tablefield_type_without_parentheses = preg_replace(
					'/'
					. '(.+)'       // Field type, e.g. `int`.
					. '\(\d*\)'    // Display width.
					. '(.*)'       // Optional attributes, e.g. `unsigned`.
					. '/',
					'$1$2',
					$tablefield_type_lowercased
				);

				// Get the type without attributes, e.g. `int`.
				$tablefield_type_base = strtok( $tablefield_type_without_parentheses, ' ' );

				// If the table field exists in the field array...
				if ( array_key_exists( $tablefield_field_lowercased, $cfields ) ) {

					// Get the field type from the query.
					preg_match( '|`?' . $tablefield->Field . '`? ([^ ]*( unsigned)?)|i', $cfields[ $tablefield_field_lowercased ], $matches );
					$fieldtype            = $matches[1];
					$fieldtype_lowercased = strtolower( $fieldtype );

					/*
					 * `INTEGER` is an alias for `INT`, and the server reports the column as `int`,
					 * so the alias never compares equal to the type it created.
					 */
					$fieldtype_lowercased = preg_replace( '/^integer\b/', 'int', $fieldtype_lowercased );

					$fieldtype_without_parentheses = preg_replace(
						'/'
						. '(.+)'       // Field type, e.g. `int`.
						. '\(\d*\)'    // Display width.
						. '(.*)'       // Optional attributes, e.g. `unsigned`.
						. '/',
						'$1$2',
						$fieldtype_lowercased
					);

					// Get the type without attributes, e.g. `int`.
					$fieldtype_base = strtok( $fieldtype_without_parentheses, ' ' );

					// Is actual field type different from the field type in query?
					if ( $tablefield->Type !== $fieldtype_lowercased ) {
						$do_change = true;
						if ( in_array( $fieldtype_lowercased, $text_fields, true ) && in_array( $tablefield_type_lowercased, $text_fields, true ) ) {
							if ( array_search( $fieldtype_lowercased, $text_fields, true ) < array_search( $tablefield_type_lowercased, $text_fields, true ) ) {
								$do_change = false;
							}
						}

						if ( in_array( $fieldtype_lowercased, $blob_fields, true ) && in_array( $tablefield_type_lowercased, $blob_fields, true ) ) {
							if ( array_search( $fieldtype_lowercased, $blob_fields, true ) < array_search( $tablefield_type_lowercased, $blob_fields, true ) ) {
								$do_change = false;
							}
						}

						if ( in_array( $fieldtype_base, $int_fields, true ) && in_array( $tablefield_type_base, $int_fields, true )
							&& $fieldtype_without_parentheses === $tablefield_type_without_parentheses
						) {
							if ( version_compare( $db_version, '8.0.17', '>=' )
								&& ! str_contains( $db_server_info, 'MariaDB' )
							) {
								/*
								 * MySQL 8.0.17 or later does not support display width for integer data types,
								 * so if display width is the only difference, it can be safely ignored.
								 * Note: This is specific to MySQL and does not affect MariaDB.
								 */
								$do_change = false;
							} elseif ( ! str_contains( $fieldtype_lowercased, '(' )
								&& isset( $int_display_widths[ $fieldtype_base ] )
							) {
								/*
								 * Every other server stores a default display width when the definition
								 * omits one, so `DESCRIBE` reports a width the query never asked for.
								 * The `ALTER TABLE` below cannot remove that width, which would leave the
								 * same difference in place and repeat the query on every call.
								 */
								$signedness    = str_contains( $fieldtype_lowercased, 'unsigned' ) ? 'unsigned' : 'signed';
								$default_width = $int_display_widths[ $fieldtype_base ][ $signedness ];
								$padded_type   = $fieldtype_base . '(' . $default_width . ')' . substr( $fieldtype_lowercased, strlen( $fieldtype_base ) );

								if ( $tablefield_type_lowercased === $padded_type ) {
									$do_change = false;
								}
							}
						}

						if ( $do_change ) {
							// Add a query to change the column type.
							$cqueries[] = WP_Schema_Gateway::change_column_statement( $table, $tablefield->Field, $cfields[ $tablefield_field_lowercased ] );

							$for_update[ $table . '.' . $tablefield->Field ] = "Changed type of {$table}.{$tablefield->Field} from {$tablefield->Type} to {$fieldtype}";
						}
					}

					// Get the default value from the array.
					if ( preg_match( "| DEFAULT '(.*?)'|i", $cfields[ $tablefield_field_lowercased ], $matches ) ) {
						$default_value = $matches[1];
						if ( $tablefield->Default !== $default_value ) {
							// Add a query to change the column's default value
							$cqueries[] = WP_Schema_Gateway::change_default_statement( $table, $tablefield->Field, $default_value );

							$for_update[ $table . '.' . $tablefield->Field ] = "Changed default value of {$table}.{$tablefield->Field} from {$tablefield->Default} to {$default_value}";
						}
					}

					// Remove the field from the array (so it's not added).
					unset( $cfields[ $tablefield_field_lowercased ] );
				} else {
					// This field exists in the table, but not in the creation queries?
				}
			}

			// For every remaining field specified for the table.
			foreach ( $cfields as $fieldname => $fielddef ) {
				// Push a query line into $cqueries that adds the field to that table.
				$cqueries[] = WP_Schema_Gateway::add_column_statement( $table, $fielddef );

				$for_update[ $table . '.' . $fieldname ] = 'Added column ' . $table . '.' . $fieldname;
			}

			// Index stuff goes here. Fetch the table index structure from the database.
			$tableindices = WP_Schema_Gateway::list_table_indexes( $wpdb, $table );

			if ( $tableindices ) {
				// Clear the index array.
				$index_ary = array();

				// For every index in the table.
				foreach ( $tableindices as $tableindex ) {
					$keyname = strtolower( $tableindex->Key_name );

					// Add the index to the index data array.
					$index_ary[ $keyname ]['columns'][]  = array(
						'fieldname' => $tableindex->Column_name,
						'subpart'   => $tableindex->Sub_part,
					);
					$index_ary[ $keyname ]['unique']     = '0' === (string) $tableindex->Non_unique;
					$index_ary[ $keyname ]['index_type'] = $tableindex->Index_type;
				}

				// For each actual index in the index array.
				foreach ( $index_ary as $index_name => $index_data ) {

					// Build a create string to compare to the query.
					$index_string = '';
					if ( 'primary' === $index_name ) {
						$index_string .= 'PRIMARY ';
					} elseif ( $index_data['unique'] ) {
						$index_string .= 'UNIQUE ';
					}

					if ( 'FULLTEXT' === strtoupper( $index_data['index_type'] ) ) {
						$index_string .= 'FULLTEXT ';
					}

					if ( 'SPATIAL' === strtoupper( $index_data['index_type'] ) ) {
						$index_string .= 'SPATIAL ';
					}

					$index_string .= 'KEY ';
					if ( 'primary' !== $index_name ) {
						$index_string .= '`' . $index_name . '`';
					}

					$index_columns = '';

					// For each column in the index.
					foreach ( $index_data['columns'] as $column_data ) {
						if ( '' !== $index_columns ) {
							$index_columns .= ',';
						}

						// Add the field to the column list string.
						$index_columns .= '`' . $column_data['fieldname'] . '`';
					}

					// Add the column list to the index create string.
					$index_string .= " ($index_columns)";

					// Check if the index definition exists, ignoring subparts.
					$aindex = array_search( $index_string, $indices_without_subparts, true );
					if ( false !== $aindex ) {
						// If the index already exists (even with different subparts), we don't need to create it.
						unset( $indices_without_subparts[ $aindex ] );
						unset( $indices[ $aindex ] );
					}
				}
			}

			// For every remaining index specified for the table.
			foreach ( (array) $indices as $index ) {
				// Push a query line into $cqueries that adds the index to that table.
				$cqueries[] = WP_Schema_Gateway::add_index_statement( $table, $index );

				$for_update[] = 'Added index ' . $table . ' ' . $index;
			}

			// Remove the original table creation query from processing.
			unset( $cqueries[ $table ], $for_update[ $table ] );
		}

		$allqueries = array_merge( $cqueries, $iqueries );
		if ( $execute ) {
			foreach ( $allqueries as $query ) {
				WP_Schema_Gateway::execute_delta_statement( $wpdb, $query );
			}
		}

		return $for_update;
	}

	/** @see make_db_current() */
	public static function make_db_current( $tables = 'all' ) {
		$alterations = \dbDelta( $tables );
		echo "<ol>\n";
		foreach ( $alterations as $alteration ) {
			echo "<li>$alteration</li>\n";
		}
		echo "</ol>\n";
	}

	/** @see make_db_current_silent() */
	public static function make_db_current_silent( $tables = 'all' ) {
		\dbDelta( $tables );
	}

	/** @see make_site_theme_from_oldschool() */
	public static function make_site_theme_from_oldschool( $theme_name, $template ) {
		$home_path   = \get_home_path();
		$site_dir    = WP_CONTENT_DIR . "/themes/$template";
		$default_dir = WP_CONTENT_DIR . '/themes/' . WP_DEFAULT_THEME;

		if ( ! file_exists( "$home_path/index.php" ) ) {
			return false;
		}

		/*
		 * Copy files from the old locations to the site theme.
		 * TODO: This does not copy arbitrary include dependencies. Only the standard WP files are copied.
		 */
		$files = array(
			'index.php'             => 'index.php',
			'wp-layout.css'         => 'style.css',
			'wp-comments.php'       => 'comments.php',
			'wp-comments-popup.php' => 'comments-popup.php',
		);

		foreach ( $files as $oldfile => $newfile ) {
			if ( 'index.php' === $oldfile ) {
				$oldpath = $home_path;
			} else {
				$oldpath = ABSPATH;
			}

			// Check to make sure it's not a new index.
			if ( 'index.php' === $oldfile ) {
				$index = implode( '', file( "$oldpath/$oldfile" ) );
				if ( str_contains( $index, 'WP_USE_THEMES' ) ) {
					if ( ! copy( "$default_dir/$oldfile", "$site_dir/$newfile" ) ) {
						return false;
					}

					// Don't copy anything.
					continue;
				}
			}

			if ( ! copy( "$oldpath/$oldfile", "$site_dir/$newfile" ) ) {
				return false;
			}

			chmod( "$site_dir/$newfile", 0777 );

			// Update the blog header include in each file.
			$lines = explode( "\n", implode( '', file( "$site_dir/$newfile" ) ) );
			if ( $lines ) {
				$f = fopen( "$site_dir/$newfile", 'w' );

				foreach ( $lines as $line ) {
					if ( preg_match( '/require.*wp-blog-header/', $line ) ) {
						$line = '//' . $line;
					}

					// Update stylesheet references.
					$line = str_replace(
						"<?php echo __get_option('siteurl'); ?>/wp-layout.css",
						"<?php bloginfo('stylesheet_url'); ?>",
						$line
					);

					// Update comments template inclusion.
					$line = str_replace(
						"<?php include(ABSPATH . 'wp-comments.php'); ?>",
						'<?php comments_template(); ?>',
						$line
					);

					fwrite( $f, "{$line}\n" );
				}
				fclose( $f );
			}
		}

		// Add a theme header.
		$header = "/*\n" .
			"Theme Name: $theme_name\n" .
			'Theme URI: ' . \__get_option( 'siteurl' ) . "\n" .
			"Description: A theme automatically created by the update.\n" .
			"Version: 1.0\n" .
			"Author: Moi\n" .
			"*/\n";

		$stylelines = file_get_contents( "$site_dir/style.css" );
		if ( $stylelines ) {
			$f = fopen( "$site_dir/style.css", 'w' );

			fwrite( $f, $header );
			fwrite( $f, $stylelines );
			fclose( $f );
		}

		return true;
	}

	/** @see make_site_theme_from_default() */
	public static function make_site_theme_from_default( $theme_name, $template ) {
		$site_dir    = WP_CONTENT_DIR . "/themes/$template";
		$default_dir = WP_CONTENT_DIR . '/themes/' . WP_DEFAULT_THEME;

		/*
		 * Copy files from the default theme to the site theme.
		 * $files = array( 'index.php', 'comments.php', 'comments-popup.php', 'footer.php', 'header.php', 'sidebar.php', 'style.css' );
		 */

		$theme_dir = @opendir( $default_dir );
		if ( $theme_dir ) {
			while ( ( $theme_file = readdir( $theme_dir ) ) !== false ) {
				if ( is_dir( "$default_dir/$theme_file" ) ) {
					continue;
				}

				if ( ! copy( "$default_dir/$theme_file", "$site_dir/$theme_file" ) ) {
					return;
				}

				chmod( "$site_dir/$theme_file", 0777 );
			}

			closedir( $theme_dir );
		}

		// Rewrite the theme header.
		$stylelines = explode( "\n", implode( '', file( "$site_dir/style.css" ) ) );
		if ( $stylelines ) {
			$f = fopen( "$site_dir/style.css", 'w' );

			$headers = array(
				'Theme Name:'  => $theme_name,
				'Theme URI:'   => \__get_option( 'url' ),
				'Description:' => 'Your theme.',
				'Version:'     => '1',
				'Author:'      => 'You',
			);

			foreach ( $stylelines as $line ) {
				foreach ( $headers as $header => $value ) {
					if ( str_contains( $line, $header ) ) {
						$line = $header . ' ' . $value;
						break;
					}
				}

				fwrite( $f, $line . "\n" );
			}

			fclose( $f );
		}

		// Copy the images.
		umask( 0 );
		if ( ! mkdir( "$site_dir/images", 0777 ) ) {
			return false;
		}

		$images_dir = @opendir( "$default_dir/images" );
		if ( $images_dir ) {
			while ( ( $image = readdir( $images_dir ) ) !== false ) {
				if ( is_dir( "$default_dir/images/$image" ) ) {
					continue;
				}

				if ( ! copy( "$default_dir/images/$image", "$site_dir/images/$image" ) ) {
					return;
				}

				chmod( "$site_dir/images/$image", 0777 );
			}

			closedir( $images_dir );
		}
	}

	/** @see make_site_theme() */
	public static function make_site_theme() {
		// Name the theme after the blog.
		$theme_name = \__get_option( 'blogname' );
		$template   = WP_Formatting_Functions::sanitize_title( $theme_name );
		$site_dir   = WP_CONTENT_DIR . "/themes/$template";

		// If the theme already exists, nothing to do.
		if ( is_dir( $site_dir ) ) {
			return false;
		}

		// We must be able to write to the themes dir.
		if ( ! is_writable( WP_CONTENT_DIR . '/themes' ) ) {
			return false;
		}

		umask( 0 );
		if ( ! mkdir( $site_dir, 0777 ) ) {
			return false;
		}

		if ( file_exists( ABSPATH . 'wp-layout.css' ) ) {
			if ( ! WP_Admin_Upgrade_Functions::make_site_theme_from_oldschool( $theme_name, $template ) ) {
				// TODO: rm -rf the site theme directory.
				return false;
			}
		} else {
			if ( ! WP_Admin_Upgrade_Functions::make_site_theme_from_default( $theme_name, $template ) ) {
				// TODO: rm -rf the site theme directory.
				return false;
			}
		}

		// Make the new site theme active.
		$current_template = \__get_option( 'template' );
		if ( WP_DEFAULT_THEME === $current_template ) {
			\update_option( 'template', $template );
			\update_option( 'stylesheet', $template );
		}
		return $template;
	}

	/** @see translate_level_to_role() */
	public static function translate_level_to_role( $level ) {
		switch ( $level ) {
			case 10:
			case 9:
			case 8:
				return 'administrator';
			case 7:
			case 6:
			case 5:
				return 'editor';
			case 4:
			case 3:
			case 2:
				return 'author';
			case 1:
				return 'contributor';
			case 0:
			default:
				return 'subscriber';
		}
	}

	/** @see wp_check_mysql_version() */
	public static function wp_check_mysql_version( &$wpdb ) {
		$result = $wpdb->check_database_version();
		if ( WP_Load_Functions::is_wp_error( $result ) ) {
			\wp_die( $result );
		}
	}

	/** @see maybe_disable_automattic_widgets() */
	public static function maybe_disable_automattic_widgets() {
		$plugins = \__get_option( 'active_plugins' );

		foreach ( (array) $plugins as $plugin ) {
			if ( 'widgets.php' === basename( $plugin ) ) {
				array_splice( $plugins, array_search( $plugin, $plugins, true ), 1 );
				\update_option( 'active_plugins', $plugins );
				break;
			}
		}
	}

	/** @see maybe_disable_link_manager() */
	public static function maybe_disable_link_manager( &$wp_current_db_version, &$wpdb ) {
		if ( $wp_current_db_version >= 22006 && \get_option( 'link_manager_enabled' ) && ! WP_Legacy_Upgrade_Gateway::find_any_bookmark( $wpdb ) ) {
			\update_option( 'link_manager_enabled', 0 );
		}
	}

	/** @see pre_schema_upgrade() */
	public static function pre_schema_upgrade( &$wp_current_db_version, &$wpdb ) {
		// Upgrade versions prior to 2.9.
		if ( $wp_current_db_version < 11557 ) {
			WP_Schema_Gateway::upgrade_legacy_options_key( $wpdb );
		}

		// Multisite schema upgrades.
		if ( $wp_current_db_version < 60497 && WP_Load_Functions::is_multisite() && WP_Admin_Upgrade_Functions::wp_should_upgrade_global_tables() ) {

			// Upgrade versions prior to 3.7.
			if ( $wp_current_db_version < 25179 ) {
				WP_Schema_Gateway::upgrade_signups_key( $wpdb );
			}

			if ( $wp_current_db_version < 25448 ) {
				WP_Schema_Gateway::convert_archived_site_flag( $wpdb );
			}

			// Upgrade versions prior to 6.9
			if ( $wp_current_db_version < 60497 ) {
				WP_Schema_Gateway::convert_multisite_ids_to_unsigned( $wpdb );
			}
		}

		// Upgrade versions prior to 4.2.
		if ( $wp_current_db_version < 31351 ) {
			if ( ! WP_Load_Functions::is_multisite() && WP_Admin_Upgrade_Functions::wp_should_upgrade_global_tables() ) {
				WP_Schema_Gateway::shorten_user_meta_key_index( $wpdb );
			}
			WP_Schema_Gateway::shorten_site_indexes( $wpdb );
		}

		// Upgrade versions prior to 4.4.
		if ( $wp_current_db_version < 34978 ) {
			// If compatible termmeta table is found, use it, but enforce a proper index and update collation.
			if ( WP_Schema_Gateway::has_legacy_term_meta_index( $wpdb ) ) {
				WP_Schema_Gateway::shorten_term_meta_key_index( $wpdb );
				WP_Admin_Upgrade_Functions::maybe_convert_table_to_utf8mb4( $wpdb, $wpdb->termmeta );
			}
		}
	}

	/** @see wp_should_upgrade_global_tables() */
	public static function wp_should_upgrade_global_tables() {

		// Return false early if explicitly not upgrading.
		if ( defined( 'DO_NOT_UPGRADE_GLOBAL_TABLES' ) ) {
			return false;
		}

		// Assume global tables should be upgraded.
		$should_upgrade = true;

		// Set to false if not on main network (does not matter if not multi-network).
		if ( ! WP_Functions_Functions::is_main_network() ) {
			$should_upgrade = false;
		}

		// Set to false if not on main site of current network (does not matter if not multi-site).
		if ( ! WP_Functions_Functions::is_main_site() ) {
			$should_upgrade = false;
		}

		/**
		 * Filters if upgrade routines should be run on global tables.
		 *
		 * @since 4.3.0
		 *
		 * @param bool $should_upgrade Whether to run the upgrade routines on global tables.
		 */
		return apply_filters( 'wp_should_upgrade_global_tables', $should_upgrade );
	}

	/** @see wp_install() */
	public static function wp_install(
		$blog_title,
		$user_name,
		$user_email,
		$is_public,
		$deprecated = '',
		#[\SensitiveParameter]
		$user_password = '',
		$language = '',
		?callable $create_user = null
	) {
		$create_user ??= array( WP_User_Factory::class, 'create' );

		if ( ! empty( $deprecated ) ) {
			WP_Functions_Functions::_deprecated_argument( 'wp_install', '2.6.0' );
		}

		\wp_check_mysql_version();
		wp_cache_flush();
		WP_Admin_Upgrade_Functions::make_db_current_silent();

		/*
		 * Ensure update checks are delayed after installation.
		 *
		 * This prevents users being presented with a maintenance mode screen
		 * immediately after installation.
		 */
		WP_Cron_Functions::wp_unschedule_hook( 'wp_version_check' );
		WP_Cron_Functions::wp_unschedule_hook( 'wp_update_plugins' );
		WP_Cron_Functions::wp_unschedule_hook( 'wp_update_themes' );

		WP_Cron_Functions::wp_schedule_event( time() + HOUR_IN_SECONDS, 'twicedaily', 'wp_version_check' );
		WP_Cron_Functions::wp_schedule_event( time() + ( 1.5 * HOUR_IN_SECONDS ), 'twicedaily', 'wp_update_plugins' );
		WP_Cron_Functions::wp_schedule_event( time() + ( 2 * HOUR_IN_SECONDS ), 'twicedaily', 'wp_update_themes' );

		\populate_options();
		WP_Admin_Schema_Functions::populate_roles();

		\update_option( 'blogname', $blog_title );
		\update_option( 'admin_email', $user_email );
		\update_option( 'blog_public', $is_public );

		// Freshness of site - in the future, this could get more specific about actions taken, perhaps.
		\update_option( 'fresh_site', 1, false );

		if ( $language ) {
			\update_option( 'WPLANG', $language );
		}

		$guessurl = \wp_guess_url();

		\update_option( 'siteurl', $guessurl );

		// If not a public site, don't ping.
		if ( ! $is_public ) {
			\update_option( 'default_pingback_flag', 0 );
		}

		/*
		 * Create default user. If the user already exists, the user tables are
		 * being shared among sites. Just set the role in that case.
		 */
		$user_id        = WP_User_Functions::username_exists( $user_name );
		$user_password  = trim( $user_password );
		$email_password = false;
		$user_created   = false;

		if ( ! $user_id && empty( $user_password ) ) {
			$user_password = wp_generate_password( 12, false );
			$message       = __( '<strong><em>Note that password</em></strong> carefully! It is a <em>random</em> password that was generated just for you.' );
			$user_id       = WP_User_Functions::wp_create_user( $user_name, $user_password, $user_email );
			WP_User_Functions::update_user_meta( $user_id, 'default_password_nag', true );
			$email_password = true;
			$user_created   = true;
		} elseif ( ! $user_id ) {
			// Password has been provided.
			$message      = '<em>' . __( 'Your chosen password.' ) . '</em>';
			$user_id      = WP_User_Functions::wp_create_user( $user_name, $user_password, $user_email );
			$user_created = true;
		} else {
			$message = __( 'User already exists. Password inherited.' );
		}

		$user = $create_user( $user_id, '', 0 );
		$user->set_role( 'administrator' );

		if ( $user_created ) {
			$user->user_url = $guessurl;
			WP_User_Functions::wp_update_user( $user );
		}

		wp_install_defaults( $user_id );

		\wp_install_maybe_enable_pretty_permalinks();

		\flush_rewrite_rules();

		wp_new_blog_notification( $blog_title, $guessurl, $user_id, ( $email_password ? $user_password : __( 'The password you chose during installation.' ) ) );

		wp_cache_flush();

		/**
		 * Fires after a site is fully installed.
		 *
		 * @since 3.9.0
		 *
		 * @param WP_User $user The site owner.
		 */
		do_action( 'wp_install', $user );

		return array(
			'url'              => $guessurl,
			'user_id'          => $user_id,
			'password'         => $user_password,
			'password_message' => $message,
		);
	}

	/** @see wp_install_defaults() */
	public static function wp_install_defaults( &$wpdb, &$wp_rewrite, &$table_prefix, $user_id, ?callable $create_user = null ) {
		$create_user ??= array( WP_User_Factory::class, 'create' );

		// Default category.
		$cat_name = __( 'Uncategorized' );
		/* translators: Default category slug. */
		$cat_slug = WP_Formatting_Functions::sanitize_title( _x( 'Uncategorized', 'Default category slug' ) );

		$cat_id = 1;

		WP_Taxonomy_Gateway::insert_term(
			$wpdb,
			array(
				'term_id'    => $cat_id,
				'name'       => $cat_name,
				'slug'       => $cat_slug,
				'term_group' => 0,
			)
		);
		WP_Taxonomy_Gateway::insert_term_taxonomy(
			$wpdb,
			array(
				'term_id'     => $cat_id,
				'taxonomy'    => 'category',
				'description' => '',
				'parent'      => 0,
				'count'       => 1,
			)
		);
		$cat_tt_id = $wpdb->insert_id;

		// First post.
		$now             = WP_Functions_Functions::current_time( 'mysql' );
		$now_gmt         = WP_Functions_Functions::current_time( 'mysql', true );
		$first_post_guid = \get_option( 'home' ) . '/?p=1';

		if ( WP_Load_Functions::is_multisite() ) {
			$first_post = WP_Option_Functions::get_site_option( 'first_post' );

			if ( ! $first_post ) {
				$first_post = "<!-- wp:paragraph -->\n<p>" .
				/* translators: First post content. %s: Site link. */
				__( 'Welcome to %s. This is your first post. Edit or delete it, then start writing!' ) .
				"</p>\n<!-- /wp:paragraph -->";
			}

			$first_post = sprintf(
				$first_post,
				sprintf( '<a href="%s">%s</a>', WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::network_home_url() ), \get_network()->site_name )
			);

			// Back-compat for pre-4.4.
			$first_post = str_replace( 'SITE_URL', WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::network_home_url() ), $first_post );
			$first_post = str_replace( 'SITE_NAME', \get_network()->site_name, $first_post );
		} else {
			$first_post = "<!-- wp:paragraph -->\n<p>" .
			/* translators: First post content. %s: Site link. */
			__( 'Welcome to WordPress. This is your first post. Edit or delete it, then start writing!' ) .
			"</p>\n<!-- /wp:paragraph -->";
		}

		WP_Post_Gateway::insert(
			$wpdb,
			array(
				'post_author'           => $user_id,
				'post_date'             => $now,
				'post_date_gmt'         => $now_gmt,
				'post_content'          => $first_post,
				'post_excerpt'          => '',
				'post_title'            => __( 'Hello world!' ),
				/* translators: Default post slug. */
				'post_name'             => WP_Formatting_Functions::sanitize_title( _x( 'hello-world', 'Default post slug' ) ),
				'post_modified'         => $now,
				'post_modified_gmt'     => $now_gmt,
				'guid'                  => $first_post_guid,
				'comment_count'         => 1,
				'to_ping'               => '',
				'pinged'                => '',
				'post_content_filtered' => '',
			)
		);

		if ( WP_Load_Functions::is_multisite() ) {
			\update_posts_count();
		}

		WP_Taxonomy_Gateway::insert_relationship( $wpdb, 1, $cat_tt_id );

		// Default comment.
		if ( WP_Load_Functions::is_multisite() ) {
			$first_comment_author = WP_Option_Functions::get_site_option( 'first_comment_author' );
			$first_comment_email  = WP_Option_Functions::get_site_option( 'first_comment_email' );
			$first_comment_url    = WP_Option_Functions::get_site_option( 'first_comment_url', WP_Link_Template_Functions::network_home_url() );
			$first_comment        = WP_Option_Functions::get_site_option( 'first_comment' );
		}

		$first_comment_author = ! empty( $first_comment_author ) ? $first_comment_author : __( 'A WordPress Commenter' );
		$first_comment_email  = ! empty( $first_comment_email ) ? $first_comment_email : 'wapuu@wordpress.example';
		$first_comment_url    = ! empty( $first_comment_url ) ? $first_comment_url : WP_Formatting_Functions::esc_url( __( 'https://wordpress.org/' ) );
		$first_comment        = ! empty( $first_comment ) ? $first_comment : sprintf(
			/* translators: %s: Gravatar URL. */
			__(
				'Hi, this is a comment.
To get started with moderating, editing, and deleting comments, please visit the Comments screen in the dashboard.
Commenter avatars come from <a href="%s">Gravatar</a>.'
			),
			/* translators: The localized Gravatar URL. */
			WP_Formatting_Functions::esc_url( __( 'https://gravatar.com/' ) )
		);
		WP_Comment_Gateway::insert(
			$wpdb,
			array(
				'comment_post_ID'      => 1,
				'comment_author'       => $first_comment_author,
				'comment_author_email' => $first_comment_email,
				'comment_author_url'   => $first_comment_url,
				'comment_date'         => $now,
				'comment_date_gmt'     => $now_gmt,
				'comment_content'      => $first_comment,
				'comment_type'         => 'comment',
			)
		);

		// First page.
		if ( WP_Load_Functions::is_multisite() ) {
			$first_page = WP_Option_Functions::get_site_option( 'first_page' );
		}

		if ( empty( $first_page ) ) {
			$first_page = "<!-- wp:paragraph -->\n<p>";
			/* translators: First page content. */
			$first_page .= __( "This is an example page. It's different from a blog post because it will stay in one place and will show up in your site navigation (in most themes). Most people start with an About page that introduces them to potential site visitors. It might say something like this:" );
			$first_page .= "</p>\n<!-- /wp:paragraph -->\n\n";

			$first_page .= "<!-- wp:quote -->\n<blockquote class=\"wp-block-quote\">\n<!-- wp:paragraph -->\n<p>";
			/* translators: First page content. */
			$first_page .= __( "Hi there! I'm a bike messenger by day, aspiring actor by night, and this is my website. I live in Los Angeles, have a great dog named Jack, and I like pi&#241;a coladas. (And gettin' caught in the rain.)" );
			$first_page .= "</p>\n<!-- /wp:paragraph -->\n</blockquote>\n<!-- /wp:quote -->\n\n";

			$first_page .= "<!-- wp:paragraph -->\n<p>";
			/* translators: First page content. */
			$first_page .= __( '...or something like this:' );
			$first_page .= "</p>\n<!-- /wp:paragraph -->\n\n";

			$first_page .= "<!-- wp:quote -->\n<blockquote class=\"wp-block-quote\">\n<!-- wp:paragraph -->\n<p>";
			/* translators: First page content. */
			$first_page .= __( 'The XYZ Doohickey Company was founded in 1971, and has been providing quality doohickeys to the public ever since. Located in Gotham City, XYZ employs over 2,000 people and does all kinds of awesome things for the Gotham community.' );
			$first_page .= "</p>\n<!-- /wp:paragraph -->\n</blockquote>\n<!-- /wp:quote -->\n\n";

			$first_page .= "<!-- wp:paragraph -->\n<p>";
			$first_page .= sprintf(
				/* translators: First page content. %s: Site admin URL. */
				__( 'As a new WordPress user, you should go to <a href="%s">your dashboard</a> to delete this page and create new pages for your content. Have fun!' ),
				WP_Link_Template_Functions::admin_url()
			);
			$first_page .= "</p>\n<!-- /wp:paragraph -->";
		}

		$first_post_guid = \get_option( 'home' ) . '/?page_id=2';
		WP_Post_Gateway::insert(
			$wpdb,
			array(
				'post_author'           => $user_id,
				'post_date'             => $now,
				'post_date_gmt'         => $now_gmt,
				'post_content'          => $first_page,
				'post_excerpt'          => '',
				'comment_status'        => 'closed',
				'post_title'            => __( 'Sample Page' ),
				/* translators: Default page slug. */
				'post_name'             => __( 'sample-page' ),
				'post_modified'         => $now,
				'post_modified_gmt'     => $now_gmt,
				'guid'                  => $first_post_guid,
				'post_type'             => 'page',
				'to_ping'               => '',
				'pinged'                => '',
				'post_content_filtered' => '',
			)
		);
		WP_Metadata_Gateway::insert( $wpdb, $wpdb->postmeta, 'post_id', 2, '_wp_page_template', 'default' );

		// Privacy Policy page.
		if ( WP_Load_Functions::is_multisite() ) {
			// Disable by default unless the suggested content is provided.
			$privacy_policy_content = WP_Option_Functions::get_site_option( 'default_privacy_policy_content' );
		} else {
			if ( ! class_exists( 'WP_Privacy_Policy_Content' ) ) {
				class_exists( 'WP_Privacy_Policy_Content' );
			}

			$privacy_policy_content = WP_Privacy_Policy_Content::get_default_content();
		}

		if ( ! empty( $privacy_policy_content ) ) {
			$privacy_policy_guid = \get_option( 'home' ) . '/?page_id=3';

			WP_Post_Gateway::insert(
				$wpdb,
				array(
					'post_author'           => $user_id,
					'post_date'             => $now,
					'post_date_gmt'         => $now_gmt,
					'post_content'          => $privacy_policy_content,
					'post_excerpt'          => '',
					'comment_status'        => 'closed',
					'post_title'            => __( 'Privacy Policy' ),
					/* translators: Privacy Policy page slug. */
					'post_name'             => __( 'privacy-policy' ),
					'post_modified'         => $now,
					'post_modified_gmt'     => $now_gmt,
					'guid'                  => $privacy_policy_guid,
					'post_type'             => 'page',
					'post_status'           => 'draft',
					'to_ping'               => '',
					'pinged'                => '',
					'post_content_filtered' => '',
				)
			);
			WP_Metadata_Gateway::insert( $wpdb, $wpdb->postmeta, 'post_id', 3, '_wp_page_template', 'default' );
			\update_option( 'wp_page_for_privacy_policy', 3 );
		}

		// Set up default widgets for default theme.
		\update_option(
			'widget_block',
			array(
				2              => array( 'content' => '<!-- wp:search /-->' ),
				3              => array( 'content' => '<!-- wp:group --><div class="wp-block-group"><!-- wp:heading --><h2>' . __( 'Recent Posts' ) . '</h2><!-- /wp:heading --><!-- wp:latest-posts /--></div><!-- /wp:group -->' ),
				4              => array( 'content' => '<!-- wp:group --><div class="wp-block-group"><!-- wp:heading --><h2>' . __( 'Recent Comments' ) . '</h2><!-- /wp:heading --><!-- wp:latest-comments {"displayAvatar":false,"displayDate":false,"displayExcerpt":false} /--></div><!-- /wp:group -->' ),
				5              => array( 'content' => '<!-- wp:group --><div class="wp-block-group"><!-- wp:heading --><h2>' . __( 'Archives' ) . '</h2><!-- /wp:heading --><!-- wp:archives /--></div><!-- /wp:group -->' ),
				6              => array( 'content' => '<!-- wp:group --><div class="wp-block-group"><!-- wp:heading --><h2>' . __( 'Categories' ) . '</h2><!-- /wp:heading --><!-- wp:categories /--></div><!-- /wp:group -->' ),
				'_multiwidget' => 1,
			)
		);
		\update_option(
			'sidebars_widgets',
			array(
				'wp_inactive_widgets' => array(),
				'sidebar-1'           => array(
					0 => 'block-2',
					1 => 'block-3',
					2 => 'block-4',
				),
				'sidebar-2'           => array(
					0 => 'block-5',
					1 => 'block-6',
				),
				'array_version'       => 3,
			)
		);

		if ( ! WP_Load_Functions::is_multisite() ) {
			WP_User_Functions::update_user_meta( $user_id, 'show_welcome_panel', 1 );
		} elseif ( ! WP_Capabilities_Functions::is_super_admin( $user_id ) && ! WP_Meta_Functions::metadata_exists( 'user', $user_id, 'show_welcome_panel' ) ) {
			WP_User_Functions::update_user_meta( $user_id, 'show_welcome_panel', 2 );
		}

		if ( WP_Load_Functions::is_multisite() ) {
			// Flush rules to pick up the new page.
			$wp_rewrite->init();
			$wp_rewrite->flush_rules();

			$user = $create_user( $user_id, '', 0 );
			WP_Option_Gateway::update( $wpdb, 'admin_email', array( 'option_value' => $user->user_email ) );

			// Remove all perms except for the login user.
			WP_Legacy_Upgrade_Gateway::remove_other_user_permissions( $wpdb, $user_id, $table_prefix . 'user_level' );
			WP_Legacy_Upgrade_Gateway::remove_other_user_permissions( $wpdb, $user_id, $table_prefix . 'capabilities' );

			/*
			 * Delete any caps that snuck into the previously active blog. (Hardcoded to blog 1 for now.)
			 * TODO: Get previous_blog_id.
			 */
			if ( ! WP_Capabilities_Functions::is_super_admin( $user_id ) && 1 !== $user_id ) {
				WP_Legacy_Upgrade_Gateway::remove_primary_blog_capabilities( $wpdb, $user_id );
			}
		}
	}

	/** @see wp_new_blog_notification() */
	public static function wp_new_blog_notification(
		$blog_title,
		$blog_url,
		$user_id,
		#[\SensitiveParameter]
		$password,
		?callable $create_user = null
	) {
		$create_user ??= array( WP_User_Factory::class, 'create' );

		$user      = $create_user( $user_id, '', 0 );
		$email     = $user->user_email;
		$name      = $user->user_login;
		$login_url = WP_General_Template_Functions::wp_login_url();

		$message = sprintf(
			/* translators: New site notification email. 1: New site URL, 2: User login, 3: User password or password reset link, 4: Login URL. */
			__(
				'Your new WordPress site has been successfully set up at:

%1$s

You can log in to the administrator account with the following information:

Username: %2$s
Password: %3$s
Log in here: %4$s

We hope you enjoy your new site. Thanks!

--The WordPress Team
https://wordpress.org/
'
			),
			$blog_url,
			$name,
			$password,
			$login_url
		);

		$installed_email = array(
			'to'      => $email,
			'subject' => __( 'New WordPress Site' ),
			'message' => $message,
			'headers' => '',
		);

		/**
		 * Filters the contents of the email sent to the site administrator when WordPress is installed.
		 *
		 * @since 5.6.0
		 *
		 * @param array   $installed_email {
		 *     Used to build wp_mail().
		 *
		 *     @type string $to      The email address of the recipient.
		 *     @type string $subject The subject of the email.
		 *     @type string $message The content of the email.
		 *     @type string $headers Headers.
		 * }
		 * @param WP_User $user            The site administrator user object.
		 * @param string  $blog_title      The site title.
		 * @param string  $blog_url        The site URL.
		 * @param string  $password        The site administrator's password. Note that a placeholder message
		 *                                 is usually passed instead of the user's actual password.
		 */
		$installed_email = apply_filters( 'wp_installed_email', $installed_email, $user, $blog_title, $blog_url, $password );

		wp_mail(
			$installed_email['to'],
			$installed_email['subject'],
			$installed_email['message'],
			$installed_email['headers']
		);
	}

	/** @see wp_upgrade() */
	public static function wp_upgrade( &$wp_current_db_version, &$wp_db_version, &$wpdb, &$wp_registered_widgets, &$sidebars_widgets ) {
		$wp_current_db_version = (int) WP_Admin_Upgrade_Functions::__get_option( $wpdb, 'db_version' );

		// We are up to date. Nothing to do.
		if ( $wp_db_version === $wp_current_db_version ) {
			return;
		}

		if ( ! \is_blog_installed() ) {
			return;
		}

		WP_Admin_Upgrade_Functions::wp_check_mysql_version( $wpdb );
		wp_cache_flush();
		WP_Admin_Upgrade_Functions::pre_schema_upgrade( $wp_current_db_version, $wpdb );
		WP_Admin_Upgrade_Functions::make_db_current_silent();
		WP_Admin_Upgrade_Functions::upgrade_all( $wp_current_db_version, $wp_db_version, $wpdb, $wp_registered_widgets, $sidebars_widgets );
		if ( WP_Load_Functions::is_multisite() && WP_Functions_Functions::is_main_site() ) {
			WP_Admin_Upgrade_Functions::upgrade_network( $wp_current_db_version, $wpdb );
		}
		wp_cache_flush();

		if ( WP_Load_Functions::is_multisite() ) {
			WP_MS_Site_Functions::update_site_meta( \get_current_blog_id(), 'db_version', $wp_db_version );
			WP_MS_Site_Functions::update_site_meta( \get_current_blog_id(), 'db_last_updated', microtime() );
		}

		WP_Option_Functions::delete_transient( 'wp_core_block_css_files' );

		/**
		 * Fires after a site is fully upgraded.
		 *
		 * @since 3.9.0
		 *
		 * @param int $wp_db_version         The new $wp_db_version.
		 * @param int $wp_current_db_version The old (current) $wp_db_version.
		 */
		do_action( 'wp_upgrade', $wp_db_version, $wp_current_db_version );
	}

	/** Loads installation dependencies for callers outside the installer entry point. */
	public static function load_legacy_api( &$wpdb ): void {
		if ( ! self::begin_legacy_bootstrap() ) {
			return;
		}

		_wp_load_installation_dropin( $wpdb );
		self::complete_legacy_bootstrap( $wpdb );
	}

	/** Claims the installer bootstrap and makes the unconditional helpers available. */
	public static function begin_legacy_bootstrap(): bool {
		static $started = false;

		if ( $started ) {
			return false;
		}
		$started = true;
		self::register_legacy_helpers();

		return true;
	}

	/** Initializes the schema and default installers after any drop-in has run. */
	public static function complete_legacy_bootstrap( &$wpdb ): void {
		_wp_load_admin_api();
		WP_Admin_Schema_Functions::load_legacy_schema(
			$wpdb,
			_wp_instance_global_reference( 'wp_queries' ),
			_wp_instance_global_reference( 'charset_collate' )
		);
		self::register_legacy_pluggable_functions();
	}

	/** Registers the installer helpers before a custom installer is loaded. */
	public static function register_legacy_helpers(): void {
		static $registered = false;

		if ( $registered ) {
			return;
		}
		$registered = true;

		/**
		 * Maybe enable pretty permalinks on installation.
		 *
		 * If after enabling pretty permalinks don't work, fallback to query-string permalinks.
		 *
		 * @since 4.2.0
		 *
		 * @global WP_Rewrite $wp_rewrite WordPress rewrite component.
		 *
		 * @return bool Whether pretty permalinks are enabled. False otherwise.
		 */
		function wp_install_maybe_enable_pretty_permalinks() {
			global $wp_rewrite;

			return WP_Admin_Upgrade_Functions::wp_install_maybe_enable_pretty_permalinks( $wp_rewrite );
		}

		/**
		 * Functions to be called in installation and upgrade scripts.
		 *
		 * Contains conditional checks to determine which upgrade scripts to run,
		 * based on database version and WP version being updated-to.
		 *
		 * @ignore
		 * @since 1.0.1
		 *
		 * @global int $wp_current_db_version The old (current) database version.
		 * @global int $wp_db_version         The new database version.
		 */
		function upgrade_all() {
			global $wp_current_db_version, $wp_db_version, $wpdb, $wp_registered_widgets, $sidebars_widgets;

			return WP_Admin_Upgrade_Functions::upgrade_all( $wp_current_db_version, $wp_db_version, $wpdb, $wp_registered_widgets, $sidebars_widgets );
		}

		/**
		 * Execute changes made in WordPress 1.0.
		 *
		 * @ignore
		 * @since 1.0.0
		 *
		 * @global wpdb $wpdb WordPress database abstraction object.
		 */
		function upgrade_100() {
			global $wpdb;

			return WP_Admin_Upgrade_Functions::upgrade_100( $wpdb );
		}

		/**
		 * Execute changes made in WordPress 1.0.1.
		 *
		 * @ignore
		 * @since 1.0.1
		 *
		 * @global wpdb $wpdb WordPress database abstraction object.
		 */
		function upgrade_101() {
			global $wpdb;

			return WP_Admin_Upgrade_Functions::upgrade_101( $wpdb );
		}

		/**
		 * Execute changes made in WordPress 1.2.
		 *
		 * @ignore
		 * @since 1.2.0
		 * @since 6.8.0 User passwords are no longer hashed with md5.
		 *
		 * @global wpdb $wpdb WordPress database abstraction object.
		 */
		function upgrade_110() {
			global $wpdb;

			return WP_Admin_Upgrade_Functions::upgrade_110( $wpdb );
		}

		/**
		 * Execute changes made in WordPress 1.5.
		 *
		 * @ignore
		 * @since 1.5.0
		 *
		 * @global wpdb $wpdb WordPress database abstraction object.
		 */
		function upgrade_130() {
			global $wpdb;

			return WP_Admin_Upgrade_Functions::upgrade_130( $wpdb );
		}

		/**
		 * Execute changes made in WordPress 2.0.
		 *
		 * @ignore
		 * @since 2.0.0
		 *
		 * @global wpdb $wpdb                  WordPress database abstraction object.
		 * @global int  $wp_current_db_version The old (current) database version.
		 */
		function upgrade_160() {
			global $wpdb, $wp_current_db_version;

			return WP_Admin_Upgrade_Functions::upgrade_160( $wpdb, $wp_current_db_version );
		}

		/**
		 * Execute changes made in WordPress 2.1.
		 *
		 * @ignore
		 * @since 2.1.0
		 *
		 * @global int  $wp_current_db_version The old (current) database version.
		 * @global wpdb $wpdb                  WordPress database abstraction object.
		 */
		function upgrade_210() {
			global $wp_current_db_version, $wpdb;

			return WP_Admin_Upgrade_Functions::upgrade_210( $wp_current_db_version, $wpdb );
		}

		/**
		 * Execute changes made in WordPress 2.3.
		 *
		 * @ignore
		 * @since 2.3.0
		 *
		 * @global int  $wp_current_db_version The old (current) database version.
		 * @global wpdb $wpdb                  WordPress database abstraction object.
		 */
		function upgrade_230() {
			global $wp_current_db_version, $wpdb;

			return WP_Admin_Upgrade_Functions::upgrade_230( $wp_current_db_version, $wpdb );
		}

		/**
		 * Remove old options from the database.
		 *
		 * @ignore
		 * @since 2.3.0
		 *
		 * @global wpdb $wpdb WordPress database abstraction object.
		 */
		function upgrade_230_options_table() {
			global $wpdb;

			return WP_Admin_Upgrade_Functions::upgrade_230_options_table( $wpdb );
		}

		/**
		 * Remove old categories, link2cat, and post2cat database tables.
		 *
		 * @ignore
		 * @since 2.3.0
		 *
		 * @global wpdb $wpdb WordPress database abstraction object.
		 */
		function upgrade_230_old_tables() {
			global $wpdb;

			return WP_Admin_Upgrade_Functions::upgrade_230_old_tables( $wpdb );
		}

		/**
		 * Upgrade old slugs made in version 2.2.
		 *
		 * @ignore
		 * @since 2.2.0
		 *
		 * @global wpdb $wpdb WordPress database abstraction object.
		 */
		function upgrade_old_slugs() {
			global $wpdb;

			return WP_Admin_Upgrade_Functions::upgrade_old_slugs( $wpdb );
		}

		/**
		 * Execute changes made in WordPress 2.5.0.
		 *
		 * @ignore
		 * @since 2.5.0
		 *
		 * @global int $wp_current_db_version The old (current) database version.
		 */
		function upgrade_250() {
			global $wp_current_db_version;

			return WP_Admin_Upgrade_Functions::upgrade_250( $wp_current_db_version );
		}

		/**
		 * Execute changes made in WordPress 2.5.2.
		 *
		 * @ignore
		 * @since 2.5.2
		 *
		 * @global wpdb $wpdb WordPress database abstraction object.
		 */
		function upgrade_252() {
			global $wpdb;

			return WP_Admin_Upgrade_Functions::upgrade_252( $wpdb );
		}

		/**
		 * Execute changes made in WordPress 2.6.
		 *
		 * @ignore
		 * @since 2.6.0
		 *
		 * @global int $wp_current_db_version The old (current) database version.
		 */
		function upgrade_260() {
			global $wp_current_db_version;

			return WP_Admin_Upgrade_Functions::upgrade_260( $wp_current_db_version );
		}

		/**
		 * Execute changes made in WordPress 2.7.
		 *
		 * @ignore
		 * @since 2.7.0
		 *
		 * @global int  $wp_current_db_version The old (current) database version.
		 * @global wpdb $wpdb                  WordPress database abstraction object.
		 */
		function upgrade_270() {
			global $wp_current_db_version, $wpdb;

			return WP_Admin_Upgrade_Functions::upgrade_270( $wp_current_db_version, $wpdb );
		}

		/**
		 * Execute changes made in WordPress 2.8.
		 *
		 * @ignore
		 * @since 2.8.0
		 *
		 * @global int  $wp_current_db_version The old (current) database version.
		 * @global wpdb $wpdb                  WordPress database abstraction object.
		 */
		function upgrade_280() {
			global $wp_current_db_version, $wpdb;

			return WP_Admin_Upgrade_Functions::upgrade_280( $wp_current_db_version, $wpdb );
		}

		/**
		 * Execute changes made in WordPress 2.9.
		 *
		 * @ignore
		 * @since 2.9.0
		 *
		 * @global int $wp_current_db_version The old (current) database version.
		 */
		function upgrade_290() {
			global $wp_current_db_version;

			return WP_Admin_Upgrade_Functions::upgrade_290( $wp_current_db_version );
		}

		/**
		 * Execute changes made in WordPress 3.0.
		 *
		 * @ignore
		 * @since 3.0.0
		 *
		 * @global int  $wp_current_db_version The old (current) database version.
		 * @global wpdb $wpdb                  WordPress database abstraction object.
		 */
		function upgrade_300() {
			global $wp_current_db_version, $wpdb;

			return WP_Admin_Upgrade_Functions::upgrade_300( $wp_current_db_version, $wpdb );
		}

		/**
		 * Execute changes made in WordPress 3.3.
		 *
		 * @ignore
		 * @since 3.3.0
		 *
		 * @global int   $wp_current_db_version The old (current) database version.
		 * @global wpdb  $wpdb                  WordPress database abstraction object.
		 * @global array $wp_registered_widgets
		 * @global array $sidebars_widgets
		 */
		function upgrade_330() {
			global $wp_current_db_version, $wpdb, $wp_registered_widgets, $sidebars_widgets;

			return WP_Admin_Upgrade_Functions::upgrade_330( $wp_current_db_version, $wpdb, $wp_registered_widgets, $sidebars_widgets );
		}

		/**
		 * Execute changes made in WordPress 3.4.
		 *
		 * @ignore
		 * @since 3.4.0
		 *
		 * @global int  $wp_current_db_version The old (current) database version.
		 * @global wpdb $wpdb                  WordPress database abstraction object.
		 */
		function upgrade_340() {
			global $wp_current_db_version, $wpdb;

			return WP_Admin_Upgrade_Functions::upgrade_340( $wp_current_db_version, $wpdb );
		}

		/**
		 * Execute changes made in WordPress 3.5.
		 *
		 * @ignore
		 * @since 3.5.0
		 *
		 * @global int  $wp_current_db_version The old (current) database version.
		 * @global wpdb $wpdb                  WordPress database abstraction object.
		 */
		function upgrade_350() {
			global $wp_current_db_version, $wpdb;

			return WP_Admin_Upgrade_Functions::upgrade_350( $wp_current_db_version, $wpdb );
		}

		/**
		 * Execute changes made in WordPress 3.7.
		 *
		 * @ignore
		 * @since 3.7.0
		 *
		 * @global int $wp_current_db_version The old (current) database version.
		 */
		function upgrade_370() {
			global $wp_current_db_version;

			return WP_Admin_Upgrade_Functions::upgrade_370( $wp_current_db_version );
		}

		/**
		 * Execute changes made in WordPress 3.7.2.
		 *
		 * @ignore
		 * @since 3.7.2
		 *
		 * @global int $wp_current_db_version The old (current) database version.
		 */
		function upgrade_372() {
			global $wp_current_db_version;

			return WP_Admin_Upgrade_Functions::upgrade_372( $wp_current_db_version );
		}

		/**
		 * Execute changes made in WordPress 3.8.0.
		 *
		 * @ignore
		 * @since 3.8.0
		 *
		 * @global int $wp_current_db_version The old (current) database version.
		 */
		function upgrade_380() {
			global $wp_current_db_version;

			return WP_Admin_Upgrade_Functions::upgrade_380( $wp_current_db_version );
		}

		/**
		 * Execute changes made in WordPress 4.0.0.
		 *
		 * @ignore
		 * @since 4.0.0
		 *
		 * @global int $wp_current_db_version The old (current) database version.
		 */
		function upgrade_400() {
			global $wp_current_db_version;

			return WP_Admin_Upgrade_Functions::upgrade_400( $wp_current_db_version );
		}

		/**
		 * Execute changes made in WordPress 4.2.0.
		 *
		 * @ignore
		 * @since 4.2.0
		 */
		function upgrade_420() {
			return WP_Admin_Upgrade_Functions::upgrade_420();
		}

		/**
		 * Executes changes made in WordPress 4.3.0.
		 *
		 * @ignore
		 * @since 4.3.0
		 *
		 * @global int  $wp_current_db_version The old (current) database version.
		 * @global wpdb $wpdb                  WordPress database abstraction object.
		 */
		function upgrade_430() {
			global $wp_current_db_version, $wpdb;

			return WP_Admin_Upgrade_Functions::upgrade_430( $wp_current_db_version, $wpdb );
		}

		/**
		 * Executes comments changes made in WordPress 4.3.0.
		 *
		 * @ignore
		 * @since 4.3.0
		 *
		 * @global wpdb $wpdb WordPress database abstraction object.
		 */
		function upgrade_430_fix_comments() {
			global $wpdb;

			return WP_Admin_Upgrade_Functions::upgrade_430_fix_comments( $wpdb );
		}

		/**
		 * Executes changes made in WordPress 4.3.1.
		 *
		 * @ignore
		 * @since 4.3.1
		 */
		function upgrade_431() {
			return WP_Admin_Upgrade_Functions::upgrade_431();
		}

		/**
		 * Executes changes made in WordPress 4.4.0.
		 *
		 * @ignore
		 * @since 4.4.0
		 *
		 * @global int  $wp_current_db_version The old (current) database version.
		 * @global wpdb $wpdb                  WordPress database abstraction object.
		 */
		function upgrade_440() {
			global $wp_current_db_version, $wpdb;

			return WP_Admin_Upgrade_Functions::upgrade_440( $wp_current_db_version, $wpdb );
		}

		/**
		 * Executes changes made in WordPress 4.5.0.
		 *
		 * @ignore
		 * @since 4.5.0
		 *
		 * @global int  $wp_current_db_version The old (current) database version.
		 * @global wpdb $wpdb                  WordPress database abstraction object.
		 */
		function upgrade_450() {
			global $wp_current_db_version, $wpdb;

			return WP_Admin_Upgrade_Functions::upgrade_450( $wp_current_db_version, $wpdb );
		}

		/**
		 * Executes changes made in WordPress 4.6.0.
		 *
		 * @ignore
		 * @since 4.6.0
		 *
		 * @global int $wp_current_db_version The old (current) database version.
		 */
		function upgrade_460() {
			global $wp_current_db_version;

			return WP_Admin_Upgrade_Functions::upgrade_460( $wp_current_db_version );
		}

		/**
		 * Executes changes made in WordPress 5.0.0.
		 *
		 * @ignore
		 * @since 5.0.0
		 * @deprecated 5.1.0
		 */
		function upgrade_500() {
			return WP_Admin_Upgrade_Functions::upgrade_500();
		}

		/**
		 * Executes changes made in WordPress 5.1.0.
		 *
		 * @ignore
		 * @since 5.1.0
		 */
		function upgrade_510() {
			return WP_Admin_Upgrade_Functions::upgrade_510();
		}

		/**
		 * Executes changes made in WordPress 5.3.0.
		 *
		 * @ignore
		 * @since 5.3.0
		 */
		function upgrade_530() {
			return WP_Admin_Upgrade_Functions::upgrade_530();
		}

		/**
		 * Executes changes made in WordPress 5.5.0.
		 *
		 * @ignore
		 * @since 5.5.0
		 *
		 * @global int $wp_current_db_version The old (current) database version.
		 */
		function upgrade_550() {
			global $wp_current_db_version;

			return WP_Admin_Upgrade_Functions::upgrade_550( $wp_current_db_version );
		}

		/**
		 * Executes changes made in WordPress 5.6.0.
		 *
		 * @ignore
		 * @since 5.6.0
		 *
		 * @global int  $wp_current_db_version The old (current) database version.
		 * @global wpdb $wpdb                  WordPress database abstraction object.
		 */
		function upgrade_560() {
			global $wp_current_db_version, $wpdb;

			return WP_Admin_Upgrade_Functions::upgrade_560( $wp_current_db_version, $wpdb );
		}

		/**
		 * Executes changes made in WordPress 5.9.0.
		 *
		 * @ignore
		 * @since 5.9.0
		 *
		 * @global int $wp_current_db_version The old (current) database version.
		 */
		function upgrade_590() {
			global $wp_current_db_version;

			return WP_Admin_Upgrade_Functions::upgrade_590( $wp_current_db_version );
		}

		/**
		 * Executes changes made in WordPress 6.0.0.
		 *
		 * @ignore
		 * @since 6.0.0
		 *
		 * @global int $wp_current_db_version The old (current) database version.
		 */
		function upgrade_600() {
			global $wp_current_db_version;

			return WP_Admin_Upgrade_Functions::upgrade_600( $wp_current_db_version );
		}

		/**
		 * Executes changes made in WordPress 6.3.0.
		 *
		 * @ignore
		 * @since 6.3.0
		 *
		 * @global int $wp_current_db_version The old (current) database version.
		 */
		function upgrade_630() {
			global $wp_current_db_version;

			return WP_Admin_Upgrade_Functions::upgrade_630( $wp_current_db_version );
		}

		/**
		 * Executes changes made in WordPress 6.4.0.
		 *
		 * @ignore
		 * @since 6.4.0
		 *
		 * @global int $wp_current_db_version The old (current) database version.
		 */
		function upgrade_640() {
			global $wp_current_db_version;

			return WP_Admin_Upgrade_Functions::upgrade_640( $wp_current_db_version );
		}

		/**
		 * Executes changes made in WordPress 6.5.0.
		 *
		 * @ignore
		 * @since 6.5.0
		 *
		 * @global int  $wp_current_db_version The old (current) database version.
		 * @global wpdb $wpdb                  WordPress database abstraction object.
		 */
		function upgrade_650() {
			global $wp_current_db_version, $wpdb;

			return WP_Admin_Upgrade_Functions::upgrade_650( $wp_current_db_version, $wpdb );
		}

		/**
		 * Executes changes made in WordPress 6.7.0.
		 *
		 * @ignore
		 * @since 6.7.0
		 *
		 * @global int  $wp_current_db_version The old (current) database version.
		 */
		function upgrade_670() {
			global $wp_current_db_version;

			return WP_Admin_Upgrade_Functions::upgrade_670( $wp_current_db_version );
		}

		/**
		 * Executes changes made in WordPress 6.8.2.
		 *
		 * @ignore
		 * @since 6.8.2
		 *
		 * @global int $wp_current_db_version The old (current) database version.
		 */
		function upgrade_682() {
			global $wp_current_db_version;

			return WP_Admin_Upgrade_Functions::upgrade_682( $wp_current_db_version );
		}

		/**
		 * Executes changes made in WordPress 7.0.
		 *
		 * @ignore
		 * @since 7.0.0
		 *
		 * @global int  $wp_current_db_version The old (current) database version.
		 * @global wpdb $wpdb                  WordPress database abstraction object.
		 */
		function upgrade_700() {
			global $wp_current_db_version, $wpdb;

			return WP_Admin_Upgrade_Functions::upgrade_700( $wp_current_db_version, $wpdb );
		}

		/**
		 * Executes network-level upgrade routines.
		 *
		 * @since 3.0.0
		 *
		 * @global int  $wp_current_db_version The old (current) database version.
		 * @global wpdb $wpdb                  WordPress database abstraction object.
		 */
		function upgrade_network() {
			global $wp_current_db_version, $wpdb;

			return WP_Admin_Upgrade_Functions::upgrade_network( $wp_current_db_version, $wpdb );
		}

		//
		// General functions we use to actually do stuff.
		//

		/**
		 * Creates a table in the database, if it doesn't already exist.
		 *
		 * This method checks for an existing database table and creates a new one if it's not
		 * already present. It doesn't rely on MySQL's "IF NOT EXISTS" statement, but chooses
		 * to query all tables first and then run the SQL statement creating the table.
		 *
		 * @since 1.0.0
		 *
		 * @global wpdb $wpdb WordPress database abstraction object.
		 *
		 * @param string $table_name Database table name.
		 * @param string $create_ddl SQL statement to create table.
		 * @return bool True on success or if the table already exists. False on failure.
		 */
		function maybe_create_table( $table_name, $create_ddl ) {
			global $wpdb;

			return WP_Admin_Upgrade_Functions::maybe_create_table( $wpdb, $table_name, $create_ddl );
		}

		/**
		 * Drops a specified index from a table.
		 *
		 * @since 1.0.1
		 *
		 * @global wpdb $wpdb WordPress database abstraction object.
		 *
		 * @param string $table Database table name.
		 * @param string $index Index name to drop.
		 * @return true True, when finished.
		 */
		function drop_index( $table, $index ) {
			global $wpdb;

			return WP_Admin_Upgrade_Functions::drop_index( $wpdb, $table, $index );
		}

		/**
		 * Adds an index to a specified table.
		 *
		 * @since 1.0.1
		 *
		 * @global wpdb $wpdb WordPress database abstraction object.
		 *
		 * @param string $table Database table name.
		 * @param string $index Database table index column.
		 * @return true True, when done with execution.
		 */
		function add_clean_index( $table, $index ) {
			global $wpdb;

			return WP_Admin_Upgrade_Functions::add_clean_index( $wpdb, $table, $index );
		}

		/**
		 * Adds column to a database table, if it doesn't already exist.
		 *
		 * @since 1.3.0
		 *
		 * @global wpdb $wpdb WordPress database abstraction object.
		 *
		 * @param string $table_name  Database table name.
		 * @param string $column_name Table column name.
		 * @param string $create_ddl  SQL statement to add column.
		 * @return bool True on success or if the column already exists. False on failure.
		 */
		function maybe_add_column( $table_name, $column_name, $create_ddl ) {
			global $wpdb;

			return WP_Admin_Upgrade_Functions::maybe_add_column( $wpdb, $table_name, $column_name, $create_ddl );
		}

		/**
		 * If a table only contains utf8 or utf8mb4 columns, convert it to utf8mb4.
		 *
		 * @since 4.2.0
		 *
		 * @global wpdb $wpdb WordPress database abstraction object.
		 *
		 * @param string $table The table to convert.
		 * @return bool True if the table was converted, false if it wasn't.
		 */
		function maybe_convert_table_to_utf8mb4( $table ) {
			global $wpdb;

			return WP_Admin_Upgrade_Functions::maybe_convert_table_to_utf8mb4( $wpdb, $table );
		}

		/**
		 * Retrieve all options as it was for 1.2.
		 *
		 * @since 1.2.0
		 *
		 * @global wpdb $wpdb WordPress database abstraction object.
		 *
		 * @return stdClass List of options.
		 */
		function get_alloptions_110() {
			global $wpdb;

			return WP_Admin_Upgrade_Functions::get_alloptions_110( $wpdb );
		}

		/**
		 * Utility version of get_option that is private to installation/upgrade.
		 *
		 * @ignore
		 * @since 1.5.1
		 * @access private
		 *
		 * @global wpdb $wpdb WordPress database abstraction object.
		 *
		 * @param string $setting Option name.
		 * @return mixed Option value.
		 */
		function __get_option( $setting ) {
			global $wpdb;

			return WP_Admin_Upgrade_Functions::__get_option( $wpdb, $setting );
		}

		/**
		 * Filters for content to remove unnecessary slashes.
		 *
		 * @since 1.5.0
		 *
		 * @param string $content The content to modify.
		 * @return string The de-slashed content.
		 */
		function deslash( $content ) {
			return WP_Admin_Upgrade_Functions::deslash( $content );
		}

		/**
		 * Modifies the database based on specified SQL statements.
		 *
		 * Useful for creating new tables and updating existing tables to a new structure.
		 *
		 * @since 1.5.0
		 * @since 6.1.0 Ignores display width for integer data types on MySQL 8.0.17 or later,
		 *              to match MySQL behavior. Note: This does not affect MariaDB.
		 *
		 * @global wpdb $wpdb WordPress database abstraction object.
		 *
		 * @param string[]|string $queries Optional. The query to run. Can be multiple queries
		 *                                 in an array, or a string of queries separated by
		 *                                 semicolons. Default empty string.
		 * @param bool            $execute Optional. Whether or not to execute the query right away.
		 *                                 Default true.
		 * @return string[] Strings containing the results of the various update queries.
		 */
		function dbDelta( $queries = '', $execute = true ) {
			global $wpdb;

			return WP_Admin_Upgrade_Functions::dbDelta( $wpdb, $queries, $execute );
		}

		/**
		 * Updates the database tables to a new schema.
		 *
		 * By default, updates all the tables to use the latest defined schema, but can also
		 * be used to update a specific set of tables in wp_get_db_schema().
		 *
		 * @since 1.5.0
		 *
		 * @uses dbDelta
		 *
		 * @param string $tables Optional. Which set of tables to update. Default is 'all'.
		 */
		function make_db_current( $tables = 'all' ) {
			return WP_Admin_Upgrade_Functions::make_db_current( $tables );
		}

		/**
		 * Updates the database tables to a new schema, but without displaying results.
		 *
		 * By default, updates all the tables to use the latest defined schema, but can
		 * also be used to update a specific set of tables in wp_get_db_schema().
		 *
		 * @since 1.5.0
		 *
		 * @see make_db_current()
		 *
		 * @param string $tables Optional. Which set of tables to update. Default is 'all'.
		 */
		function make_db_current_silent( $tables = 'all' ) {
			return WP_Admin_Upgrade_Functions::make_db_current_silent( $tables );
		}

		/**
		 * Creates a site theme from an existing theme.
		 *
		 * {@internal Missing Long Description}}
		 *
		 * @since 1.5.0
		 *
		 * @param string $theme_name The name of the theme.
		 * @param string $template   The directory name of the theme.
		 * @return bool True on success, false on failure.
		 */
		function make_site_theme_from_oldschool( $theme_name, $template ) {
			return WP_Admin_Upgrade_Functions::make_site_theme_from_oldschool( $theme_name, $template );
		}

		/**
		 * Creates a site theme from the default theme.
		 *
		 * {@internal Missing Long Description}}
		 *
		 * @since 1.5.0
		 *
		 * @param string $theme_name The name of the theme.
		 * @param string $template   The directory name of the theme.
		 * @return void|false
		 */
		function make_site_theme_from_default( $theme_name, $template ) {
			return WP_Admin_Upgrade_Functions::make_site_theme_from_default( $theme_name, $template );
		}

		/**
		 * Creates a site theme.
		 *
		 * {@internal Missing Long Description}}
		 *
		 * @since 1.5.0
		 *
		 * @return string|false
		 */
		function make_site_theme() {
			return WP_Admin_Upgrade_Functions::make_site_theme();
		}

		/**
		 * Translate user level to user role name.
		 *
		 * @since 2.0.0
		 *
		 * @param int $level User level.
		 * @return string User role name.
		 */
		function translate_level_to_role( $level ) {
			return WP_Admin_Upgrade_Functions::translate_level_to_role( $level );
		}

		/**
		 * Checks the version of the installed MySQL binary.
		 *
		 * @since 2.1.0
		 *
		 * @global wpdb $wpdb WordPress database abstraction object.
		 */
		function wp_check_mysql_version() {
			global $wpdb;

			return WP_Admin_Upgrade_Functions::wp_check_mysql_version( $wpdb );
		}

		/**
		 * Disables the Automattic widgets plugin, which was merged into core.
		 *
		 * @since 2.2.0
		 */
		function maybe_disable_automattic_widgets() {
			return WP_Admin_Upgrade_Functions::maybe_disable_automattic_widgets();
		}

		/**
		 * Disables the Link Manager on upgrade if, at the time of upgrade, no links exist in the DB.
		 *
		 * @since 3.5.0
		 *
		 * @global int  $wp_current_db_version The old (current) database version.
		 * @global wpdb $wpdb                  WordPress database abstraction object.
		 */
		function maybe_disable_link_manager() {
			global $wp_current_db_version, $wpdb;

			return WP_Admin_Upgrade_Functions::maybe_disable_link_manager( $wp_current_db_version, $wpdb );
		}

		/**
		 * Runs before the schema is upgraded.
		 *
		 * @since 2.9.0
		 *
		 * @global int  $wp_current_db_version The old (current) database version.
		 * @global wpdb $wpdb                  WordPress database abstraction object.
		 */
		function pre_schema_upgrade() {
			global $wp_current_db_version, $wpdb;

			return WP_Admin_Upgrade_Functions::pre_schema_upgrade( $wp_current_db_version, $wpdb );
		}

		/**
		 * Determine if global tables should be upgraded.
		 *
		 * This function performs a series of checks to ensure the environment allows
		 * for the safe upgrading of global WordPress database tables. It is necessary
		 * because global tables will commonly grow to millions of rows on large
		 * installations, and the ability to control their upgrade routines can be
		 * critical to the operation of large networks.
		 *
		 * In a future iteration, this function may use `wp_is_large_network()` to more-
		 * intelligently prevent global table upgrades. Until then, we make sure
		 * WordPress is on the main site of the main network, to avoid running queries
		 * more than once in multi-site or multi-network environments.
		 *
		 * @since 4.3.0
		 *
		 * @return bool Whether to run the upgrade routines on global tables.
		 */
		function wp_should_upgrade_global_tables() {
			return WP_Admin_Upgrade_Functions::wp_should_upgrade_global_tables();
		}
	}

	/** Registers defaults for installer functions with no drop-in implementation. */
	public static function register_legacy_pluggable_functions(): void {
		if ( ! function_exists( 'wp_install' ) ) :
			/**
			 * Installs the site.
			 *
			 * Runs the required functions to set up and populate the database,
			 * including primary admin user and initial options.
			 *
			 * @since 2.1.0
			 *
			 * @param string $blog_title    Site title.
			 * @param string $user_name     User's username.
			 * @param string $user_email    User's email.
			 * @param bool   $is_public     Whether the site is public.
			 * @param string $deprecated    Optional. Not used.
			 * @param string $user_password Optional. User's chosen password. Default empty (random password).
			 * @param string $language      Optional. Language chosen. Default empty.
			 * @return array {
			 *     Data for the newly installed site.
			 *
			 *     @type string $url              The URL of the site.
			 *     @type int    $user_id          The ID of the site owner.
			 *     @type string $password         The password of the site owner, if their user account didn't already exist.
			 *     @type string $password_message The explanatory message regarding the password.
			 * }
			 *
			 * @phpstan-param '' $deprecated
			 */
			function wp_install(
				$blog_title,
				$user_name,
				$user_email,
				$is_public,
				$deprecated = '',
				#[\SensitiveParameter]
				$user_password = '',
				$language = ''
			) {
				return WP_Admin_Upgrade_Functions::wp_install( $blog_title, $user_name, $user_email, $is_public, $deprecated, $user_password, $language );
			}
		endif;

		if ( ! function_exists( 'wp_install_defaults' ) ) :
			/**
			 * Creates the initial content for a newly-installed site.
			 *
			 * Adds the default "Uncategorized" category, the first post (with comment),
			 * first page, and default widgets for default theme for the current version.
			 *
			 * @since 2.1.0
			 *
			 * @global wpdb       $wpdb         WordPress database abstraction object.
			 * @global WP_Rewrite $wp_rewrite   WordPress rewrite component.
			 * @global string     $table_prefix The database table prefix.
			 *
			 * @param int $user_id User ID.
			 */
			function wp_install_defaults( $user_id ) {
				global $wpdb, $wp_rewrite, $table_prefix;

				return WP_Admin_Upgrade_Functions::wp_install_defaults( $wpdb, $wp_rewrite, $table_prefix, $user_id );
			}
		endif;

		if ( ! function_exists( 'wp_new_blog_notification' ) ) :
			/**
			 * Notifies the site admin that the installation of WordPress is complete.
			 *
			 * Sends an email to the new administrator that the installation is complete
			 * and provides them with a record of their login credentials.
			 *
			 * @since 2.1.0
			 *
			 * @param string $blog_title Site title.
			 * @param string $blog_url   Site URL.
			 * @param int    $user_id    Administrator's user ID.
			 * @param string $password   Administrator's password. Note that a placeholder message is
			 *                           usually passed instead of the actual password.
			 */
			function wp_new_blog_notification(
				$blog_title,
				$blog_url,
				$user_id,
				#[\SensitiveParameter]
				$password
			) {
				return WP_Admin_Upgrade_Functions::wp_new_blog_notification( $blog_title, $blog_url, $user_id, $password );
			}
		endif;

		if ( ! function_exists( 'wp_upgrade' ) ) :
			/**
			 * Runs WordPress Upgrade functions.
			 *
			 * Upgrades the database if needed during a site update.
			 *
			 * @since 2.1.0
			 *
			 * @global int $wp_current_db_version The old (current) database version.
			 * @global int $wp_db_version         The new database version.
			 */
			function wp_upgrade() {
				global $wp_current_db_version, $wp_db_version, $wpdb, $wp_registered_widgets, $sidebars_widgets;

				return WP_Admin_Upgrade_Functions::wp_upgrade( $wp_current_db_version, $wp_db_version, $wpdb, $wp_registered_widgets, $sidebars_widgets );
			}
		endif;
	}
}
