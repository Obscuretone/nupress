<?php
/**
 * Implements functions declared in ms-blogs.php.
 *
 * @package WordPress
 */

class WP_MS_Blogs_Functions {
	/** @see wpmu_update_blogs_date() */
	public static function wpmu_update_blogs_date() {
		$site_id = WP_Load_Functions::get_current_blog_id();

		WP_MS_Blogs_Functions::update_blog_details( $site_id, array( 'last_updated' => WP_Functions_Functions::current_time( 'mysql', true ) ) );
		/**
		 * Fires after the blog details are updated.
		 *
		 * @since MU (3.0.0)
		 *
		 * @param int $blog_id Site ID.
		 */
		do_action( 'wpmu_blog_updated', $site_id );
	}

	/** @see get_blogaddress_by_id() */
	public static function get_blogaddress_by_id( $blog_id ) {
		$bloginfo = WP_MS_Site_Functions::get_site( (int) $blog_id );

		if ( empty( $bloginfo ) ) {
			return '';
		}

		$scheme = parse_url( $bloginfo->home, PHP_URL_SCHEME );
		$scheme = empty( $scheme ) ? 'http' : $scheme;

		return WP_Formatting_Functions::esc_url( $scheme . '://' . $bloginfo->domain . $bloginfo->path );
	}

	/** @see get_blogaddress_by_name() */
	public static function get_blogaddress_by_name( $blogname ) {
		if ( WP_MS_Load_Functions::is_subdomain_install() ) {
			if ( 'main' === $blogname ) {
				$blogname = 'www';
			}
			$url = rtrim( WP_Link_Template_Functions::network_home_url(), '/' );
			if ( ! empty( $blogname ) ) {
				$url = preg_replace( '|^([^\.]+://)|', '${1}' . $blogname . '.', $url );
			}
		} else {
			$url = WP_Link_Template_Functions::network_home_url( $blogname );
		}
		return WP_Formatting_Functions::esc_url( $url . '/' );
	}

	/** @see get_id_from_blogname() */
	public static function get_id_from_blogname( $slug ) {
		$current_network = WP_MS_Network_Functions::get_network();
		$slug            = trim( $slug, '/' );

		if ( WP_MS_Load_Functions::is_subdomain_install() ) {
			$domain = $slug . '.' . preg_replace( '|^www\.|', '', $current_network->domain );
			$path   = $current_network->path;
		} else {
			$domain = $current_network->domain;
			$path   = $current_network->path . $slug . '/';
		}

		$site_ids = WP_MS_Site_Functions::get_sites(
			array(
				'number'                 => 1,
				'fields'                 => 'ids',
				'domain'                 => $domain,
				'path'                   => $path,
				'update_site_meta_cache' => false,
			)
		);

		if ( empty( $site_ids ) ) {
			return null;
		}

		return array_shift( $site_ids );
	}

	/** @see get_blog_details() */
	public static function get_blog_details( &$wpdb, &$wp_dependency__wp_switched_stack, &$wp_dependency_switched, &$wp_dependency_table_prefix, &$wp_dependency_blog_id, $fields = null, $get_all = true ) {
		if ( is_array( $fields ) ) {
			if ( isset( $fields['blog_id'] ) ) {
				$blog_id = $fields['blog_id'];
			} elseif ( isset( $fields['domain'] ) && isset( $fields['path'] ) ) {
				$key  = md5( $fields['domain'] . $fields['path'] );
				$blog = wp_cache_get( $key, 'blog-lookup' );
				if ( false !== $blog ) {
					return $blog;
				}
				if ( str_starts_with( $fields['domain'], 'www.' ) ) {
					$nowww = substr( $fields['domain'], 4 );
					$blog  = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $wpdb->blogs WHERE domain IN (%s,%s) AND path = %s ORDER BY CHAR_LENGTH(domain) DESC", $nowww, $fields['domain'], $fields['path'] ) );
				} else {
					$blog = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $wpdb->blogs WHERE domain = %s AND path = %s", $fields['domain'], $fields['path'] ) );
				}
				if ( $blog ) {
					wp_cache_set( $blog->blog_id . 'short', $blog, 'blog-details' );
					$blog_id = $blog->blog_id;
				} else {
					return false;
				}
			} elseif ( isset( $fields['domain'] ) && WP_MS_Load_Functions::is_subdomain_install() ) {
				$key  = md5( $fields['domain'] );
				$blog = wp_cache_get( $key, 'blog-lookup' );
				if ( false !== $blog ) {
					return $blog;
				}
				if ( str_starts_with( $fields['domain'], 'www.' ) ) {
					$nowww = substr( $fields['domain'], 4 );
					$blog  = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $wpdb->blogs WHERE domain IN (%s,%s) ORDER BY CHAR_LENGTH(domain) DESC", $nowww, $fields['domain'] ) );
				} else {
					$blog = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $wpdb->blogs WHERE domain = %s", $fields['domain'] ) );
				}
				if ( $blog ) {
					wp_cache_set( $blog->blog_id . 'short', $blog, 'blog-details' );
					$blog_id = $blog->blog_id;
				} else {
					return false;
				}
			} else {
				return false;
			}
		} else {
			if ( ! $fields ) {
				$blog_id = WP_Load_Functions::get_current_blog_id();
			} elseif ( ! is_numeric( $fields ) ) {
				$blog_id = WP_MS_Blogs_Functions::get_id_from_blogname( $fields );
			} else {
				$blog_id = $fields;
			}
		}

		$blog_id = (int) $blog_id;

		$all     = $get_all ? '' : 'short';
		$details = wp_cache_get( $blog_id . $all, 'blog-details' );

		if ( $details ) {
			if ( ! is_object( $details ) ) {
				if ( -1 === $details ) {
					return false;
				} else {
					// Clear old pre-serialized objects. Cache clients do better with that.
					wp_cache_delete( $blog_id . $all, 'blog-details' );
					unset( $details );
				}
			} else {
				return $details;
			}
		}

		// Try the other cache.
		if ( $get_all ) {
			$details = wp_cache_get( $blog_id . 'short', 'blog-details' );
		} else {
			$details = wp_cache_get( $blog_id, 'blog-details' );
			// If short was requested and full cache is set, we can return.
			if ( $details ) {
				if ( ! is_object( $details ) ) {
					if ( -1 === $details ) {
						return false;
					} else {
						// Clear old pre-serialized objects. Cache clients do better with that.
						wp_cache_delete( $blog_id, 'blog-details' );
						unset( $details );
					}
				} else {
					return $details;
				}
			}
		}

		if ( empty( $details ) ) {
			$details = WP_Site::get_instance( $blog_id );
			if ( ! $details ) {
				// Set the full cache.
				wp_cache_set( $blog_id, -1, 'blog-details' );
				return false;
			}
		}

		if ( ! $details instanceof WP_Site ) {
			$details = new WP_Site( $details );
		}

		if ( ! $get_all ) {
			wp_cache_set( $blog_id . $all, $details, 'blog-details' );
			return $details;
		}

		$switched_blog = false;

		if ( WP_Load_Functions::get_current_blog_id() !== $blog_id ) {
			WP_MS_Blogs_Functions::switch_to_blog( $wpdb, $wp_dependency__wp_switched_stack, $wp_dependency_switched, $wp_dependency_table_prefix, $wp_dependency_blog_id, $blog_id );
			$switched_blog = true;
		}

		$details->blogname   = WP_Option_Functions::get_option( 'blogname' );
		$details->siteurl    = WP_Option_Functions::get_option( 'siteurl' );
		$details->post_count = WP_Option_Functions::get_option( 'post_count' );
		$details->home       = WP_Option_Functions::get_option( 'home' );

		if ( $switched_blog ) {
			WP_MS_Blogs_Functions::restore_current_blog( $wpdb, $wp_dependency__wp_switched_stack, $wp_dependency_switched, $wp_dependency_blog_id, $wp_dependency_table_prefix );
		}

		/**
		 * Filters a blog's details.
		 *
		 * @since MU (3.0.0)
		 * @deprecated 4.7.0 Use {@see 'site_details'} instead.
		 *
		 * @param WP_Site $details The blog details.
		 */
		$details = WP_Plugin_Functions::apply_filters_deprecated( 'blog_details', array( $details ), '4.7.0', 'site_details' );

		wp_cache_set( $blog_id . $all, $details, 'blog-details' );

		$key = md5( $details->domain . $details->path );
		wp_cache_set( $key, $details, 'blog-lookup' );

		return $details;
	}

	/** @see refresh_blog_details() */
	public static function refresh_blog_details( $blog_id = 0 ) {
		$blog_id = (int) $blog_id;
		if ( ! $blog_id ) {
			$blog_id = WP_Load_Functions::get_current_blog_id();
		}

		WP_MS_Site_Functions::clean_blog_cache( $blog_id );
	}

	/** @see update_blog_details() */
	public static function update_blog_details( $blog_id, $details = array() ) {
		if ( empty( $details ) ) {
			return false;
		}

		if ( is_object( $details ) ) {
			$details = get_object_vars( $details );
		}

		$site = WP_MS_Site_Functions::wp_update_site( $blog_id, $details );

		if ( WP_Load_Functions::is_wp_error( $site ) ) {
			return false;
		}

		return true;
	}

	/** @see clean_site_details_cache() */
	public static function clean_site_details_cache( $site_id = 0 ) {
		$site_id = (int) $site_id;
		if ( ! $site_id ) {
			$site_id = WP_Load_Functions::get_current_blog_id();
		}

		wp_cache_delete( $site_id, 'site-details' );
		wp_cache_delete( $site_id, 'blog-details' );
	}

	/** @see get_blog_option() */
	public static function get_blog_option( $id, $option, $default_value = false ) {
		$id = (int) $id;

		if ( empty( $id ) ) {
			$id = WP_Load_Functions::get_current_blog_id();
		}

		if ( WP_Load_Functions::get_current_blog_id() === $id ) {
			return WP_Option_Functions::get_option( $option, $default_value );
		}

		\switch_to_blog( $id );
		$value = WP_Option_Functions::get_option( $option, $default_value );
		\restore_current_blog();

		/**
		 * Filters a blog option value.
		 *
		 * The dynamic portion of the hook name, `$option`, refers to the blog option name.
		 *
		 * @since 3.5.0
		 *
		 * @param string  $value The option value.
		 * @param int     $id    Blog ID.
		 */
		return apply_filters( "blog_option_{$option}", $value, $id );
	}

	/** @see add_blog_option() */
	public static function add_blog_option( $id, $option, $value ) {
		$id = (int) $id;

		if ( empty( $id ) ) {
			$id = WP_Load_Functions::get_current_blog_id();
		}

		if ( WP_Load_Functions::get_current_blog_id() === $id ) {
			return WP_Option_Functions::add_option( $option, $value );
		}

		\switch_to_blog( $id );
		$return = WP_Option_Functions::add_option( $option, $value );
		\restore_current_blog();

		return $return;
	}

	/** @see delete_blog_option() */
	public static function delete_blog_option( $id, $option ) {
		$id = (int) $id;

		if ( empty( $id ) ) {
			$id = WP_Load_Functions::get_current_blog_id();
		}

		if ( WP_Load_Functions::get_current_blog_id() === $id ) {
			return WP_Option_Functions::delete_option( $option );
		}

		\switch_to_blog( $id );
		$return = WP_Option_Functions::delete_option( $option );
		\restore_current_blog();

		return $return;
	}

	/** @see switch_to_blog() */
	public static function switch_to_blog( &$wpdb, &$wp_dependency__wp_switched_stack, &$wp_dependency_switched, &$wp_dependency_table_prefix, &$wp_dependency_blog_id, $new_blog_id, $deprecated = null ) {
		$prev_blog_id = WP_Load_Functions::get_current_blog_id();
		if ( empty( $new_blog_id ) ) {
			$new_blog_id = $prev_blog_id;
		}

		$wp_dependency__wp_switched_stack[] = $prev_blog_id;

		/*
		 * If we're switching to the same blog id that we're on,
		 * set the right vars, do the associated actions, but skip
		 * the extra unnecessary work
		 */
		if ( $new_blog_id === $prev_blog_id ) {
			/**
			 * Fires when the blog is switched.
			 *
			 * @since MU (3.0.0)
			 * @since 5.4.0 The `$context` parameter was added.
			 *
			 * @param int    $new_blog_id  New blog ID.
			 * @param int    $prev_blog_id Previous blog ID.
			 * @param string $context      Additional context. Accepts 'switch' when called from switch_to_blog()
			 *                             or 'restore' when called from restore_current_blog().
			 */
			do_action( 'switch_blog', $new_blog_id, $prev_blog_id, 'switch' );

			$wp_dependency_switched = true;

			return true;
		}

		$wpdb->set_blog_id( $new_blog_id );
		$wp_dependency_table_prefix = $wpdb->get_blog_prefix();
		$wp_dependency_blog_id      = $new_blog_id;

		wp_cache_switch_to_blog( $new_blog_id );

		/** This filter is documented in wp-includes/ms-blogs.php */
		do_action( 'switch_blog', $new_blog_id, $prev_blog_id, 'switch' );

		$wp_dependency_switched = true;

		return true;
	}

	/** @see restore_current_blog() */
	public static function restore_current_blog( &$wpdb, &$wp_dependency__wp_switched_stack, &$wp_dependency_switched, &$wp_dependency_blog_id, &$wp_dependency_table_prefix ) {
		if ( empty( $wp_dependency__wp_switched_stack ) ) {
			return false;
		}

		$new_blog_id  = array_pop( $wp_dependency__wp_switched_stack );
		$prev_blog_id = WP_Load_Functions::get_current_blog_id();

		if ( $new_blog_id === $prev_blog_id ) {
			/** This filter is documented in wp-includes/ms-blogs.php */
			do_action( 'switch_blog', $new_blog_id, $prev_blog_id, 'restore' );

			// If we still have items in the switched stack, consider ourselves still 'switched'.
			$wp_dependency_switched = ! empty( $wp_dependency__wp_switched_stack );

			return true;
		}

		$wpdb->set_blog_id( $new_blog_id );
		$wp_dependency_blog_id      = $new_blog_id;
		$wp_dependency_table_prefix = $wpdb->get_blog_prefix();

		wp_cache_switch_to_blog( $new_blog_id );

		/** This filter is documented in wp-includes/ms-blogs.php */
		do_action( 'switch_blog', $new_blog_id, $prev_blog_id, 'restore' );

		// If we still have items in the switched stack, consider ourselves still 'switched'.
		$wp_dependency_switched = ! empty( $wp_dependency__wp_switched_stack );

		return true;
	}

	/** @see wp_cache_switch_to_blog_fallback() */
	public static function wp_cache_switch_to_blog_fallback( &$wp_object_cache ) {
		$global_groups         = false;
		$non_persistent_groups = false;

		if ( is_object( $wp_object_cache ) && isset( $wp_object_cache->global_groups ) && is_array( $wp_object_cache->global_groups ) ) {

			// Get the global groups as they are.
			$group_names = $wp_object_cache->global_groups;

			// Get global group keys if non-numeric array.
			if ( ! WP_Functions_Functions::wp_is_numeric_array( $group_names ) ) {
				$group_names = array_keys( $group_names );
			}

			$global_groups = $group_names;

			/*
			 * Non-persistent groups: Check for no_mc_groups first (memcached drop-in).
			 * Fall back to cache structure (default cache).
			 */
			if ( isset( $wp_object_cache->no_mc_groups ) && is_array( $wp_object_cache->no_mc_groups ) && ! empty( $wp_object_cache->no_mc_groups ) ) {
				$non_persistent_groups = $wp_object_cache->no_mc_groups;
			} elseif ( isset( $wp_object_cache->cache ) && is_array( $wp_object_cache->cache ) ) {
				$all_groups            = array_keys( $wp_object_cache->cache );
				$non_persistent_groups = array_values( array_diff( $all_groups, $global_groups ) );
			}
		}

		wp_cache_init();

		if ( function_exists( 'wp_cache_add_global_groups' ) ) {
			if ( ! is_array( $global_groups ) || empty( $global_groups ) ) {
				$global_groups = array(
					'blog-details',
					'blog-id-cache',
					'blog-lookup',
					'blog_meta',
					'global-posts',
					'image_editor',
					'networks',
					'network-queries',
					'sites',
					'site-details',
					'site-options',
					'site-queries',
					'site-transient',
					'theme_files',
					'translation_files',
					'rss',
					'users',
					'user-queries',
					'user_meta',
					'useremail',
					'userlogins',
					'userslugs',
				);
			}

			wp_cache_add_global_groups( $global_groups );
		}

		if ( function_exists( 'wp_cache_add_non_persistent_groups' ) ) {
			if ( ! is_array( $non_persistent_groups ) || empty( $non_persistent_groups ) ) {
				$non_persistent_groups = array(
					'counts',
					'plugins',
					'theme_json',
				);
			}

			wp_cache_add_non_persistent_groups( $non_persistent_groups );
		}
	}

	/** @see wp_switch_roles_and_user() */
	public static function wp_switch_roles_and_user( $new_site_id, $old_site_id ) {
		if ( $new_site_id === $old_site_id ) {
			return;
		}

		if ( ! WP_Plugin_Functions::did_action( 'init' ) ) {
			return;
		}

		WP_Capabilities_Functions::wp_roles()->for_site( $new_site_id );
		wp_get_current_user()->for_site( $new_site_id );
	}

	/** @see ms_is_switched() */
	public static function ms_is_switched( &$wp_dependency__wp_switched_stack ) {
		return ! empty( $wp_dependency__wp_switched_stack );
	}

	/** @see is_archived() */
	public static function is_archived( $id ) {
		return \get_blog_status( $id, 'archived' );
	}

	/** @see update_archived() */
	public static function update_archived( $id, $archived ) {
		\update_blog_status( $id, 'archived', $archived );
		return $archived;
	}

	/** @see get_blog_status() */
	public static function get_blog_status( &$wpdb, $id, $pref ) {
		$details = WP_MS_Site_Functions::get_site( $id );
		if ( $details ) {
			return $details->$pref;
		}

		return $wpdb->get_var( $wpdb->prepare( "SELECT %s FROM {$wpdb->blogs} WHERE blog_id = %d", $pref, $id ) );
	}

	/** @see _update_blog_date_on_post_publish() */
	public static function _update_blog_date_on_post_publish( $new_status, $old_status, $post ) {
		$post_type_obj = WP_Post_Functions::get_post_type_object( $post->post_type );
		if ( ! $post_type_obj || ! $post_type_obj->public ) {
			return;
		}

		if ( 'publish' !== $new_status && 'publish' !== $old_status ) {
			return;
		}

		// Post was freshly published, published post was saved, or published post was unpublished.

		WP_MS_Blogs_Functions::wpmu_update_blogs_date();
	}

	/** @see _update_blog_date_on_post_delete() */
	public static function _update_blog_date_on_post_delete( $post_id ) {
		$post = WP_Post_Functions::get_post( $post_id );

		$post_type_obj = WP_Post_Functions::get_post_type_object( $post->post_type );
		if ( ! $post_type_obj || ! $post_type_obj->public ) {
			return;
		}

		if ( 'publish' !== $post->post_status ) {
			return;
		}

		WP_MS_Blogs_Functions::wpmu_update_blogs_date();
	}

	/** @see _update_posts_count_on_delete() */
	public static function _update_posts_count_on_delete( $post_id, $post = null ) {
		if ( ! $post instanceof WP_Post || 'publish' !== $post->post_status || 'post' !== $post->post_type ) {
			return;
		}

		WP_MS_Functions_Functions::update_posts_count();
	}

	/** @see _update_posts_count_on_transition_post_status() */
	public static function _update_posts_count_on_transition_post_status( $new_status, $old_status, $post = null ) {
		if ( $new_status === $old_status ) {
			return;
		}

		if ( 'post' !== WP_Post_Functions::get_post_type( $post ) ) {
			return;
		}

		if ( 'publish' !== $new_status && 'publish' !== $old_status ) {
			return;
		}

		WP_MS_Functions_Functions::update_posts_count();
	}

	/** @see wp_count_sites() */
	public static function wp_count_sites( $network_id = null ) {
		if ( empty( $network_id ) ) {
			$network_id = WP_Load_Functions::get_current_network_id();
		}

		$counts = array();
		$args   = array(
			'network_id'    => $network_id,
			'number'        => 1,
			'fields'        => 'ids',
			'no_found_rows' => false,
		);

		$q             = new WP_Site_Query( $args );
		$counts['all'] = $q->found_sites;

		$_args    = $args;
		$statuses = array( 'public', 'archived', 'mature', 'spam', 'deleted' );

		foreach ( $statuses as $status ) {
			$_args            = $args;
			$_args[ $status ] = 1;

			$q                 = new WP_Site_Query( $_args );
			$counts[ $status ] = $q->found_sites;
		}

		return $counts;
	}

	/** @see update_blog_option() */
	public static function update_blog_option( $id, $option, $value, $deprecated = null ) {
		$id = (int) $id;

		if ( null !== $deprecated ) {
			WP_Functions_Functions::_deprecated_argument( 'update_blog_option', '3.1.0' );
		}

		if ( WP_Load_Functions::get_current_blog_id() === $id ) {
			return WP_Option_Functions::update_option( $option, $value );
		}

		\switch_to_blog( $id );
		$return = WP_Option_Functions::update_option( $option, $value );
		\restore_current_blog();

		return $return;
	}

	/** @see update_blog_status() */
	public static function update_blog_status( &$wpdb, $blog_id, $pref, $value, $deprecated = null ) {
		if ( null !== $deprecated ) {
			WP_Functions_Functions::_deprecated_argument( 'update_blog_status', '3.1.0' );
		}

		$allowed_field_names = array( 'site_id', 'domain', 'path', 'registered', 'last_updated', 'public', 'archived', 'mature', 'spam', 'deleted', 'lang_id' );

		if ( ! in_array( $pref, $allowed_field_names, true ) ) {
			return $value;
		}

		$result = WP_MS_Site_Functions::wp_update_site(
			$blog_id,
			array(
				$pref => $value,
			)
		);

		if ( WP_Load_Functions::is_wp_error( $result ) ) {
			return false;
		}

		return $value;
	}

	/** @see get_last_updated() */
	public static function get_last_updated( &$wpdb, $deprecated = '', $start = 0, $quantity = 40 ) {
		if ( ! empty( $deprecated ) ) {
			WP_Functions_Functions::_deprecated_argument( 'get_last_updated', 'MU' ); // Never used.
		}

		return $wpdb->get_results( $wpdb->prepare( "SELECT blog_id, domain, path FROM $wpdb->blogs WHERE site_id = %d AND public = '1' AND archived = '0' AND mature = '0' AND spam = '0' AND deleted = '0' AND last_updated != '0000-00-00 00:00:00' ORDER BY last_updated DESC limit %d, %d", WP_Load_Functions::get_current_network_id(), $start, $quantity ), ARRAY_A );
	}
}
