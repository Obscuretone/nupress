<?php
/**
 * Multisite site creation, updates, initialization, and removal workflows.
 *
 * @package WordPress
 */

class WP_Site_Lifecycle_Transaction {
	public static function insert( &$wpdb, &$_wp_suspend_cache_invalidation, array $data, ?callable $create_error = null ) {
		$create_error ??= array( WP_Error_Factory::class, 'create' );

		$now = WP_Functions_Functions::current_time( 'mysql', true );

		$defaults = array(
			'domain'       => '',
			'path'         => '/',
			'network_id'   => WP_Load_Functions::get_current_network_id(),
			'registered'   => $now,
			'last_updated' => $now,
			'public'       => 1,
			'archived'     => 0,
			'mature'       => 0,
			'spam'         => 0,
			'deleted'      => 0,
			'lang_id'      => 0,
		);

		$prepared_data = WP_MS_Site_Functions::wp_prepare_site_data( $data, $defaults, create_error: $create_error );
		if ( WP_Load_Functions::is_wp_error( $prepared_data ) ) {
			return $prepared_data;
		}

		if ( false === WP_Site_Gateway::insert( $wpdb, $prepared_data ) ) {
			return $create_error( 'db_insert_error', __( 'Could not insert site into the database.' ), $wpdb->last_error );
		}

		$site_id = (int) $wpdb->insert_id;

		WP_MS_Site_Functions::clean_blog_cache( $_wp_suspend_cache_invalidation, $site_id );

		$new_site = WP_MS_Site_Functions::get_site( $site_id );

		if ( ! $new_site ) {
			return $create_error( 'get_site_error', __( 'Could not retrieve site data.' ) );
		}

		/**
		 * Fires once a site has been inserted into the database.
		 *
		 * @since 5.1.0
		 *
		 * @param WP_Site $new_site New site object.
		 */
		do_action( 'wp_insert_site', $new_site );

		// Extract the passed arguments that may be relevant for site initialization.
		$args = array_diff_key( $data, $defaults );
		if ( isset( $args['site_id'] ) ) {
			unset( $args['site_id'] );
		}

		/**
		 * Fires when a site's initialization routine should be executed.
		 *
		 * @since 5.1.0
		 *
		 * @param WP_Site $new_site New site object.
		 * @param array   $args     Arguments for the initialization.
		 */
		do_action( 'wp_initialize_site', $new_site, $args );

		// Only compute extra hook parameters if the deprecated hook is actually in use.
		if ( WP_Plugin_Functions::has_action( 'wpmu_new_blog' ) ) {
			$user_id = ! empty( $args['user_id'] ) ? $args['user_id'] : 0;
			$meta    = ! empty( $args['options'] ) ? $args['options'] : array();

			// WPLANG was passed with `$meta` to the `wpmu_new_blog` hook prior to 5.1.0.
			if ( ! array_key_exists( 'WPLANG', $meta ) ) {
				$meta['WPLANG'] = \get_network_option( $new_site->network_id, 'WPLANG' );
			}

			/*
			 * Rebuild the data expected by the `wpmu_new_blog` hook prior to 5.1.0 using allowed keys.
			 * The `$allowed_data_fields` matches the one used in `wpmu_create_blog()`.
			 */
			$allowed_data_fields = array( 'public', 'archived', 'mature', 'spam', 'deleted', 'lang_id' );
			$meta                = array_merge( array_intersect_key( $data, array_flip( $allowed_data_fields ) ), $meta );

			/**
			 * Fires immediately after a new site is created.
			 *
			 * @since MU (3.0.0)
			 * @deprecated 5.1.0 Use {@see 'wp_initialize_site'} instead.
			 *
			 * @param int    $site_id    Site ID.
			 * @param int    $user_id    User ID.
			 * @param string $domain     Site domain.
			 * @param string $path       Site path.
			 * @param int    $network_id Network ID. Only relevant on multi-network installations.
			 * @param array  $meta       Meta data. Used to set initial site options.
			 */
			WP_Plugin_Functions::do_action_deprecated(
				'wpmu_new_blog',
				array( $new_site->id, $user_id, $new_site->domain, $new_site->path, $new_site->network_id, $meta ),
				'5.1.0',
				'wp_initialize_site'
			);
		}

		return (int) $new_site->id;
	}

	public static function update( &$wpdb, &$_wp_suspend_cache_invalidation, $site_id, array $data, ?callable $create_error = null ) {
		$create_error ??= array( WP_Error_Factory::class, 'create' );

		if ( empty( $site_id ) ) {
			return $create_error( 'site_empty_id', __( 'Site ID must not be empty.' ) );
		}

		$old_site = WP_MS_Site_Functions::get_site( $site_id );
		if ( ! $old_site ) {
			return $create_error( 'site_not_exist', __( 'Site does not exist.' ) );
		}

		$defaults                 = $old_site->to_array();
		$defaults['network_id']   = (int) $defaults['site_id'];
		$defaults['last_updated'] = WP_Functions_Functions::current_time( 'mysql', true );
		unset( $defaults['blog_id'], $defaults['site_id'] );

		$data = WP_MS_Site_Functions::wp_prepare_site_data( $data, $defaults, $old_site, create_error: $create_error );
		if ( WP_Load_Functions::is_wp_error( $data ) ) {
			return $data;
		}

		if ( false === WP_Site_Gateway::update( $wpdb, $old_site->id, $data ) ) {
			return $create_error( 'db_update_error', __( 'Could not update site in the database.' ), $wpdb->last_error );
		}

		WP_MS_Site_Functions::clean_blog_cache( $_wp_suspend_cache_invalidation, $old_site );

		$new_site = WP_MS_Site_Functions::get_site( $old_site->id );

		/**
		 * Fires once a site has been updated in the database.
		 *
		 * @since 5.1.0
		 *
		 * @param WP_Site $new_site New site object.
		 * @param WP_Site $old_site Old site object.
		 */
		do_action( 'wp_update_site', $new_site, $old_site );

		return (int) $new_site->id;
	}

	public static function delete( &$wpdb, &$_wp_suspend_cache_invalidation, $site_id, ?callable $create_error = null ) {
		$create_error ??= array( WP_Error_Factory::class, 'create' );

		if ( empty( $site_id ) ) {
			return $create_error( 'site_empty_id', __( 'Site ID must not be empty.' ) );
		}

		$old_site = WP_MS_Site_Functions::get_site( $site_id );
		if ( ! $old_site ) {
			return $create_error( 'site_not_exist', __( 'Site does not exist.' ) );
		}

		$errors = $create_error();

		/**
		 * Fires before a site should be deleted from the database.
		 *
		 * Plugins should amend the `$errors` object via its `WP_Error::add()` method. If any errors
		 * are present, the site will not be deleted.
		 *
		 * @since 5.1.0
		 *
		 * @param WP_Error $errors   Error object to add validation errors to.
		 * @param WP_Site  $old_site The site object to be deleted.
		 */
		do_action( 'wp_validate_site_deletion', $errors, $old_site );

		if ( ! empty( $errors->errors ) ) {
			return $errors;
		}

		/**
		 * Fires before a site is deleted.
		 *
		 * @since MU (3.0.0)
		 * @deprecated 5.1.0
		 *
		 * @param int  $site_id The site ID.
		 * @param bool $drop    True if site's table should be dropped. Default false.
		 */
		WP_Plugin_Functions::do_action_deprecated( 'delete_blog', array( $old_site->id, true ), '5.1.0' );

		/**
		 * Fires when a site's uninitialization routine should be executed.
		 *
		 * @since 5.1.0
		 *
		 * @param WP_Site $old_site Deleted site object.
		 */
		do_action( 'wp_uninitialize_site', $old_site );

		if ( \is_site_meta_supported() ) {
			$blog_meta_ids = WP_Site_Gateway::find_metadata_ids( $wpdb, $old_site->id );
			foreach ( $blog_meta_ids as $mid ) {
				\delete_metadata_by_mid( 'blog', $mid );
			}
		}

		if ( false === WP_Site_Gateway::delete( $wpdb, $old_site->id ) ) {
			return $create_error( 'db_delete_error', __( 'Could not delete site from the database.' ), $wpdb->last_error );
		}

		WP_MS_Site_Functions::clean_blog_cache( $_wp_suspend_cache_invalidation, $old_site );

		/**
		 * Fires once a site has been deleted from the database.
		 *
		 * @since 5.1.0
		 *
		 * @param WP_Site $old_site Deleted site object.
		 */
		do_action( 'wp_delete_site', $old_site );

		/**
		 * Fires after the site is deleted from the network.
		 *
		 * @since 4.8.0
		 * @deprecated 5.1.0
		 *
		 * @param int  $site_id The site ID.
		 * @param bool $drop    True if site's tables should be dropped. Default false.
		 */
		WP_Plugin_Functions::do_action_deprecated( 'deleted_blog', array( $old_site->id, true ), '5.1.0' );

		return $old_site;
	}

	public static function initialize( &$wpdb, &$wp_roles, &$_wp_suspend_cache_invalidation, $site_id, array $args = array(), ?callable $create_roles = null, ?callable $create_error = null ) {
		$create_error ??= array( WP_Error_Factory::class, 'create' );

		$create_roles ??= array( WP_Role_Factory::class, 'create_roles' );

		if ( empty( $site_id ) ) {
			return $create_error( 'site_empty_id', __( 'Site ID must not be empty.' ) );
		}

		$site = WP_MS_Site_Functions::get_site( $site_id );
		if ( ! $site ) {
			return $create_error( 'site_invalid_id', __( 'Site with the ID does not exist.' ) );
		}

		if ( WP_MS_Site_Functions::wp_is_site_initialized( $wpdb, $site ) ) {
			return $create_error( 'site_already_initialized', __( 'The site appears to be already initialized.' ) );
		}

		$network = \get_network( $site->network_id );
		if ( ! $network ) {
			$network = \get_network();
		}

		$args = WP_Functions_Functions::wp_parse_args(
			$args,
			array(
				'user_id' => 0,
				/* translators: %d: Site ID. */
				'title'   => sprintf( __( 'Site %d' ), $site->id ),
				'options' => array(),
				'meta'    => array(),
			)
		);

		/**
		 * Filters the arguments for initializing a site.
		 *
		 * @since 5.1.0
		 *
		 * @param array      $args    Arguments to modify the initialization behavior.
		 * @param WP_Site    $site    Site that is being initialized.
		 * @param WP_Network $network Network that the site belongs to.
		 */
		$args = apply_filters( 'wp_initialize_site_args', $args, $site, $network );

		$orig_installing = WP_Load_Functions::wp_installing();
		if ( ! $orig_installing ) {
			WP_Load_Functions::wp_installing( true );
		}

		$switch = false;
		if ( \get_current_blog_id() !== $site->id ) {
			$switch = true;
			\switch_to_blog( $site->id );
		}

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		// Set up the database tables.
		WP_Admin_Upgrade_Functions::make_db_current_silent( 'blog' );

		$home_scheme    = 'http';
		$siteurl_scheme = 'http';
		if ( ! WP_MS_Load_Functions::is_subdomain_install() ) {
			if ( 'https' === parse_url( WP_Link_Template_Functions::get_home_url( $network->site_id ), PHP_URL_SCHEME ) ) {
				$home_scheme = 'https';
			}
			if ( 'https' === parse_url( \get_network_option( $network->id, 'siteurl' ), PHP_URL_SCHEME ) ) {
				$siteurl_scheme = 'https';
			}
		}

		// Populate the site's options.
		\populate_options(
			array_merge(
				array(
					'home'        => WP_Formatting_Functions::untrailingslashit( $home_scheme . '://' . $site->domain . $site->path ),
					'siteurl'     => WP_Formatting_Functions::untrailingslashit( $siteurl_scheme . '://' . $site->domain . $site->path ),
					'blogname'    => WP_Formatting_Functions::wp_unslash( $args['title'] ),
					'admin_email' => '',
					'upload_path' => \get_network_option( $network->id, 'ms_files_rewriting' ) ? UPLOADBLOGSDIR . "/{$site->id}/files" : WP_MS_Blogs_Functions::get_blog_option( $network->site_id, 'upload_path' ),
					'blog_public' => (int) $site->public,
					'WPLANG'      => \get_network_option( $network->id, 'WPLANG' ),
				),
				$args['options']
			)
		);

		// Clean blog cache after populating options.
		WP_MS_Site_Functions::clean_blog_cache( $_wp_suspend_cache_invalidation, $site );

		// Populate the site's roles.
		WP_Admin_Schema_Functions::populate_roles();
		$wp_roles = $create_roles();

		// Populate metadata for the site.
		\populate_site_meta( $site->id, $args['meta'] );

		// Remove all permissions that may exist for the site.
		$table_prefix = $wpdb->get_blog_prefix();
		\delete_metadata( 'user', 0, $table_prefix . 'user_level', null, true );   // Delete all.
		\delete_metadata( 'user', 0, $table_prefix . 'capabilities', null, true ); // Delete all.

		// Install default site content.
		wp_install_defaults( $args['user_id'] );

		// Set the site administrator.
		WP_MS_Functions_Functions::add_user_to_blog( $site->id, $args['user_id'], 'administrator' );
		if ( ! WP_Capabilities_Functions::user_can( $args['user_id'], 'manage_network' ) && ! WP_User_Functions::get_user_meta( $args['user_id'], 'primary_blog', true ) ) {
			WP_User_Functions::update_user_meta( $args['user_id'], 'primary_blog', $site->id );
		}

		if ( $switch ) {
			\restore_current_blog();
		}

		WP_Load_Functions::wp_installing( $orig_installing );

		return true;
	}

	public static function uninitialize( &$wpdb, $site_id, ?callable $create_error = null ) {
		$create_error ??= array( WP_Error_Factory::class, 'create' );

		if ( empty( $site_id ) ) {
			return $create_error( 'site_empty_id', __( 'Site ID must not be empty.' ) );
		}

		$site = WP_MS_Site_Functions::get_site( $site_id );
		if ( ! $site ) {
			return $create_error( 'site_invalid_id', __( 'Site with the ID does not exist.' ) );
		}

		if ( ! WP_MS_Site_Functions::wp_is_site_initialized( $wpdb, $site ) ) {
			return $create_error( 'site_already_uninitialized', __( 'The site appears to be already uninitialized.' ) );
		}

		$users = WP_User_Functions::get_users(
			array(
				'blog_id' => $site->id,
				'fields'  => 'ids',
			)
		);

		// Remove users from the site.
		if ( ! empty( $users ) ) {
			foreach ( $users as $user_id ) {
				\remove_user_from_blog( $user_id, $site->id );
			}
		}

		$switch = false;
		if ( \get_current_blog_id() !== $site->id ) {
			$switch = true;
			\switch_to_blog( $site->id );
		}

		$uploads = WP_Functions_Functions::wp_get_upload_dir();

		$tables = $wpdb->tables( 'blog' );

		/**
		 * Filters the tables to drop when the site is deleted.
		 *
		 * @since MU (3.0.0)
		 *
		 * @param string[] $tables  Array of names of the site tables to be dropped.
		 * @param int      $site_id The ID of the site to drop tables for.
		 */
		$drop_tables = apply_filters( 'wpmu_drop_tables', $tables, $site->id );

		foreach ( (array) $drop_tables as $table ) {
			WP_Schema_Gateway::drop_table_if_exists( $wpdb, $table );
		}

		/**
		 * Filters the upload base directory to delete when the site is deleted.
		 *
		 * @since MU (3.0.0)
		 *
		 * @param string $basedir Uploads path without subdirectory. See {@see wp_upload_dir()}.
		 * @param int    $site_id The site ID.
		 */
		$dir     = apply_filters( 'wpmu_delete_blog_upload_dir', $uploads['basedir'], $site->id );
		$dir     = rtrim( $dir, DIRECTORY_SEPARATOR );
		$top_dir = $dir;
		$stack   = array( $dir );
		$index   = 0;

		while ( $index < count( $stack ) ) {
			// Get indexed directory from stack.
			$dir = $stack[ $index ];

			// phpcs:disable WordPress.PHP.NoSilencedErrors.Discouraged
			$dh = @opendir( $dir );
			if ( $dh ) {
				$file = @readdir( $dh );
				while ( false !== $file ) {
					if ( '.' === $file || '..' === $file ) {
						$file = @readdir( $dh );
						continue;
					}

					if ( @is_dir( $dir . DIRECTORY_SEPARATOR . $file ) ) {
						$stack[] = $dir . DIRECTORY_SEPARATOR . $file;
					} elseif ( @is_file( $dir . DIRECTORY_SEPARATOR . $file ) ) {
						@unlink( $dir . DIRECTORY_SEPARATOR . $file );
					}

					$file = @readdir( $dh );
				}
				@closedir( $dh );
			}
			++$index;
		}

		$stack = array_reverse( $stack ); // Last added directories are deepest.
		foreach ( (array) $stack as $dir ) {
			if ( $dir !== $top_dir ) {
				@rmdir( $dir );
			}
		}

		// phpcs:enable WordPress.PHP.NoSilencedErrors.Discouraged
		if ( $switch ) {
			\restore_current_blog();
		}

		return true;
	}
}
