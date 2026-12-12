<?php
/**
 * Implements functions declared in update-core.php.
 *
 * @package WordPress
 */

class WP_Admin_Update_Core_Functions {
	/** @see _upgrade_422_remove_genericons() */
	public static function _upgrade_422_remove_genericons( &$wp_theme_directories, &$wp_filesystem ) {
		// A list of the affected files using the filesystem absolute paths.
		$affected_files = array();

		// Themes.
		foreach ( $wp_theme_directories as $directory ) {
			$affected_theme_files = WP_Admin_Update_Core_Functions::_upgrade_422_find_genericons_files_in_folder( $directory );
			$affected_files       = array_merge( $affected_files, $affected_theme_files );
		}

		// Plugins.
		$affected_plugin_files = WP_Admin_Update_Core_Functions::_upgrade_422_find_genericons_files_in_folder( WP_PLUGIN_DIR );
		$affected_files        = array_merge( $affected_files, $affected_plugin_files );

		foreach ( $affected_files as $file ) {
			$gen_dir = $wp_filesystem->find_folder( WP_Formatting_Functions::trailingslashit( dirname( $file ) ) );

			if ( empty( $gen_dir ) ) {
				continue;
			}

			// The path when the file is accessed via WP_Filesystem may differ in the case of FTP.
			$remote_file = $gen_dir . basename( $file );

			if ( ! $wp_filesystem->exists( $remote_file ) ) {
				continue;
			}

			if ( ! $wp_filesystem->delete( $remote_file, false, 'f' ) ) {
				$wp_filesystem->put_contents( $remote_file, '' );
			}
		}
	}

	/** @see _upgrade_422_find_genericons_files_in_folder() */
	public static function _upgrade_422_find_genericons_files_in_folder( $directory ) {
		$directory = WP_Formatting_Functions::trailingslashit( $directory );
		$files     = array();

		if ( file_exists( "{$directory}example.html" )
			/*
			 * Note: str_contains() is not used here, as this file is included
			 * when updating from older WordPress versions, in which case
			 * the polyfills from wp-includes/compat.php may not be available.
			 */
			&& false !== strpos( file_get_contents( "{$directory}example.html" ), '<title>Genericons</title>' )
		) {
			$files[] = "{$directory}example.html";
		}

		$dirs = glob( $directory . '*', GLOB_ONLYDIR );
		$dirs = array_filter(
			$dirs,
			static function ( $dir ) {
				/*
				 * Skip any node_modules directories.
				 *
				 * Note: str_contains() is not used here, as this file is included
				 * when updating from older WordPress versions, in which case
				 * the polyfills from wp-includes/compat.php may not be available.
				 */
				return false === strpos( $dir, 'node_modules' );
			}
		);

		if ( $dirs ) {
			foreach ( $dirs as $dir ) {
				$files = array_merge( $files, WP_Admin_Update_Core_Functions::_upgrade_422_find_genericons_files_in_folder( $dir ) );
			}
		}

		return $files;
	}

	/** @see _upgrade_440_force_deactivate_incompatible_plugins() */
	public static function _upgrade_440_force_deactivate_incompatible_plugins() {
		if ( defined( 'REST_API_VERSION' ) && version_compare( REST_API_VERSION, '2.0-beta4', '<=' ) ) {
			WP_Admin_Plugin_Functions::deactivate_plugins( array( 'rest-api/plugin.php' ), true );
		}
	}

	/** @see _upgrade_core_deactivate_incompatible_plugins() */
	public static function _upgrade_core_deactivate_incompatible_plugins() {
		if ( defined( 'GUTENBERG_VERSION' ) && version_compare( GUTENBERG_VERSION, '17.6', '<' ) ) {
			$deactivated_gutenberg['gutenberg'] = array(
				'plugin_name'         => 'Gutenberg',
				'version_deactivated' => GUTENBERG_VERSION,
				'version_compatible'  => '17.6',
			);
			if ( WP_Admin_Plugin_Functions::is_plugin_active_for_network( 'gutenberg/gutenberg.php' ) ) {
				$deactivated_plugins = WP_Option_Functions::get_site_option( 'wp_force_deactivated_plugins', array() );
				$deactivated_plugins = array_merge( $deactivated_plugins, $deactivated_gutenberg );
				WP_Option_Functions::update_site_option( 'wp_force_deactivated_plugins', $deactivated_plugins );
			} else {
				$deactivated_plugins = \get_option( 'wp_force_deactivated_plugins', array() );
				$deactivated_plugins = array_merge( $deactivated_plugins, $deactivated_gutenberg );
				\update_option( 'wp_force_deactivated_plugins', $deactivated_plugins, false );
			}
			WP_Admin_Plugin_Functions::deactivate_plugins( array( 'gutenberg/gutenberg.php' ), true );
		}
	}

	/** @see update_core() */
	public static function update_core( &$wp_filesystem, &$_old_files, &$_old_requests_files, &$_new_bundled_files, &$wpdb, &$wp_dependency_wp_version, &$wp_theme_directories, $from, $to, ?callable $create_error = null ) {
		$create_error ??= array( WP_Error_Factory::class, 'create' );

		/*
		 * Give core update script an additional 300 seconds (5 minutes)
		 * to finish updating large files when running on slower servers.
		 */
		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 300 );
		}

		/*
		 * Merge the old Requests files and directories into the `$_old_files`.
		 * Then preload these Requests files first, before the files are deleted
		 * and replaced to ensure the code is in memory if needed.
		 */
		$_old_files = array_merge( $_old_files, array_values( $_old_requests_files ) );
		\_preload_old_requests_classes_and_interfaces( $to );

		/**
		 * Filters feedback messages displayed during the core update process.
		 *
		 * The filter is first evaluated after the zip file for the latest version
		 * has been downloaded and unzipped. It is evaluated five more times during
		 * the process:
		 *
		 * 1. Before WordPress begins the core upgrade process.
		 * 2. Before Maintenance Mode is enabled.
		 * 3. Before WordPress begins copying over the necessary files.
		 * 4. Before Maintenance Mode is disabled.
		 * 5. Before the database is upgraded.
		 *
		 * @since 2.5.0
		 *
		 * @param string $feedback The core update feedback messages.
		 */
		apply_filters( 'update_feedback', __( 'Verifying the unpacked files&#8230;' ) );

		// Confidence check the unzipped distribution.
		$distro = '';
		$roots  = array( '/wordpress/', '/wordpress-mu/' );

		foreach ( $roots as $root ) {
			if ( $wp_filesystem->exists( $from . $root . 'readme.html' )
				&& $wp_filesystem->exists( $from . $root . 'wp-includes/version.php' )
			) {
				$distro = $root;
				break;
			}
		}

		if ( ! $distro ) {
			$wp_filesystem->delete( $from, true );

			return $create_error( 'insane_distro', __( 'The update could not be unpacked' ) );
		}

		/*
		 * Import $wp_version, $required_php_version, $required_php_extensions, and $required_mysql_version from the new version.
		 * DO NOT globalize any variables imported from `version-current.php` in this function.
		 *
		 * BC Note: $wp_filesystem->wp_content_dir() returned unslashed pre-2.8.
		 */
		$versions_file = WP_Formatting_Functions::trailingslashit( $wp_filesystem->wp_content_dir() ) . 'upgrade/version-current.php';

		if ( ! $wp_filesystem->copy( $from . $distro . 'wp-includes/version.php', $versions_file ) ) {
			$wp_filesystem->delete( $from, true );

			return $create_error(
				'copy_failed_for_version_file',
				__( 'The update cannot be installed because some files could not be copied. This is usually due to inconsistent file permissions.' ),
				'wp-includes/version.php'
			);
		}

		$wp_filesystem->chmod( $versions_file, FS_CHMOD_FILE );

		/*
		 * `wp_opcache_invalidate()` only exists in WordPress 5.5 or later,
		 * so don't run it when upgrading from older versions.
		 */
		if ( function_exists( 'wp_opcache_invalidate' ) ) {
			\wp_opcache_invalidate( $versions_file );
		}

		$release                   = _wp_read_release_metadata( WP_CONTENT_DIR . '/upgrade/version-current.php' );
		$wp_version               = $release['version'];
		$wp_local_package         = $release['locale'];
		$required_php_version     = $release['required_php_version'];
		$required_php_extensions  = $release['required_php_extensions'];
		$required_mysql_version   = $release['required_mysql_version'];
		$wp_filesystem->delete( $versions_file );

		$php_version    = PHP_VERSION;
		$mysql_version  = $wpdb->db_version();
		$old_wp_version = $wp_dependency_wp_version; // The version of WordPress we're updating from.
		/*
		 * Note: str_contains() is not used here, as this file is included
		 * when updating from older WordPress versions, in which case
		 * the polyfills from wp-includes/compat.php may not be available.
		 */
		$development_build = ( false !== strpos( $old_wp_version . $wp_version, '-' ) ); // A dash in the version indicates a development release.
		$php_compat        = version_compare( $php_version, $required_php_version, '>=' );

		if ( file_exists( WP_CONTENT_DIR . '/db.php' ) && empty( $wpdb->is_mysql ) ) {
			$mysql_compat = true;
		} else {
			$mysql_compat = version_compare( $mysql_version, $required_mysql_version, '>=' );
		}

		if ( ! $mysql_compat || ! $php_compat ) {
			$wp_filesystem->delete( $from, true );
		}

		$php_update_message = '';

		if ( function_exists( 'wp_get_update_php_url' ) ) {
			$php_update_message = '</p><p>' . sprintf(
				/* translators: %s: URL to Update PHP page. */
				__( '<a href="%s">Learn more about updating PHP</a>.' ),
				WP_Formatting_Functions::esc_url( WP_Functions_Functions::wp_get_update_php_url() )
			);

			if ( function_exists( 'wp_get_update_php_annotation' ) ) {
				$annotation = WP_Functions_Functions::wp_get_update_php_annotation();

				if ( $annotation ) {
					$php_update_message .= '</p><p><em>' . $annotation . '</em>';
				}
			}
		}

		if ( ! $mysql_compat && ! $php_compat ) {
			return $create_error(
				'php_mysql_not_compatible',
				sprintf(
					/* translators: 1: WordPress version number, 2: Minimum required PHP version number, 3: Minimum required MySQL version number, 4: Current PHP version number, 5: Current MySQL version number. */
					__( 'The update cannot be installed because WordPress %1$s requires PHP version %2$s or higher and MySQL version %3$s or higher. You are running PHP version %4$s and MySQL version %5$s.' ),
					$wp_version,
					$required_php_version,
					$required_mysql_version,
					$php_version,
					$mysql_version
				) . $php_update_message
			);
		} elseif ( ! $php_compat ) {
			return $create_error(
				'php_not_compatible',
				sprintf(
					/* translators: 1: WordPress version number, 2: Minimum required PHP version number, 3: Current PHP version number. */
					__( 'The update cannot be installed because WordPress %1$s requires PHP version %2$s or higher. You are running version %3$s.' ),
					$wp_version,
					$required_php_version,
					$php_version
				) . $php_update_message
			);
		} elseif ( ! $mysql_compat ) {
			return $create_error(
				'mysql_not_compatible',
				sprintf(
					/* translators: 1: WordPress version number, 2: Minimum required MySQL version number, 3: Current MySQL version number. */
					__( 'The update cannot be installed because WordPress %1$s requires MySQL version %2$s or higher. You are running version %3$s.' ),
					$wp_version,
					$required_mysql_version,
					$mysql_version
				)
			);
		}

		if ( isset( $required_php_extensions ) && is_array( $required_php_extensions ) ) {
			$missing_extensions = $create_error();

			foreach ( $required_php_extensions as $extension ) {
				if ( extension_loaded( $extension ) ) {
					continue;
				}

				$missing_extensions->add(
					"php_not_compatible_{$extension}",
					sprintf(
						/* translators: 1: WordPress version number, 2: The PHP extension name needed. */
						__( 'The update cannot be installed because WordPress %1$s requires the %2$s PHP extension.' ),
						$wp_version,
						$extension
					)
				);
			}

			// Add a warning when required PHP extensions are missing.
			if ( ! empty( $missing_extensions->errors ) ) {
				return $missing_extensions;
			}
		}

		/** This filter is documented in wp-admin/includes/update-core.php */
		apply_filters( 'update_feedback', __( 'Preparing to install the latest version&#8230;' ) );

		/*
		 * Don't copy wp-content, we'll deal with that below.
		 * We also copy version.php last so failed updates report their old version.
		 * Never copy a wp-config.php, which could have been written to the working directory.
		 */
		$skip              = array( 'wp-content', 'wp-includes/version.php', 'wp-config.php' );
		$check_is_writable = array();

		// Check to see which files don't really need updating - only available for 3.7 and higher.
		if ( function_exists( 'get_core_checksums' ) ) {
			// Find the local version of the working directory.
			$working_dir_local = WP_CONTENT_DIR . '/upgrade/' . basename( $from ) . $distro;

			$checksums = WP_Admin_Update_Functions::get_core_checksums( $wp_version, $wp_local_package ?? 'en_US' );

			if ( is_array( $checksums ) && isset( $checksums[ $wp_version ] ) ) {
				$checksums = $checksums[ $wp_version ]; // Compat code for 3.7-beta2.
			}

			if ( is_array( $checksums ) ) {
				foreach ( $checksums as $file => $checksum ) {
					/*
					 * Note: str_starts_with() is not used here, as this file is included
					 * when updating from older WordPress versions, in which case
					 * the polyfills from wp-includes/compat.php may not be available.
					 */
					if ( 'wp-content' === substr( $file, 0, 10 ) ) {
						continue;
					}

					if ( ! file_exists( ABSPATH . $file ) ) {
						continue;
					}

					if ( ! file_exists( $working_dir_local . $file ) ) {
						continue;
					}

					if ( '.' === dirname( $file )
						&& in_array( pathinfo( $file, PATHINFO_EXTENSION ), array( 'html', 'txt' ), true )
					) {
						continue;
					}

					if ( md5_file( ABSPATH . $file ) === $checksum ) {
						$skip[] = $file;
					} else {
						$check_is_writable[ $file ] = ABSPATH . $file;
					}
				}
			}
		}

		// If we're using the direct method, we can predict write failures that are due to permissions.
		if ( $check_is_writable && 'direct' === $wp_filesystem->method ) {
			$files_writable = array_filter( $check_is_writable, array( $wp_filesystem, 'is_writable' ) );

			if ( $files_writable !== $check_is_writable ) {
				$files_not_writable = array_diff_key( $check_is_writable, $files_writable );

				foreach ( $files_not_writable as $relative_file_not_writable => $file_not_writable ) {
					// If the writable check failed, chmod file to 0644 and try again, same as copy_dir().
					$wp_filesystem->chmod( $file_not_writable, FS_CHMOD_FILE );

					if ( $wp_filesystem->is_writable( $file_not_writable ) ) {
						unset( $files_not_writable[ $relative_file_not_writable ] );
					}
				}

				// Store package-relative paths (the key) of non-writable files in the WP_Error object.
				$error_data = version_compare( $old_wp_version, '3.7-beta2', '>' ) ? array_keys( $files_not_writable ) : '';

				if ( $files_not_writable ) {
					return $create_error(
						'files_not_writable',
						__( 'The update cannot be installed because your site is unable to copy some files. This is usually due to inconsistent file permissions.' ),
						implode( ', ', $error_data )
					);
				}
			}
		}

		/** This filter is documented in wp-admin/includes/update-core.php */
		apply_filters( 'update_feedback', __( 'Enabling Maintenance mode&#8230;' ) );

		// Create maintenance file to signal that we are upgrading.
		$maintenance_string = '<?php $upgrading = ' . time() . '; ?>';
		$maintenance_file   = $to . '.maintenance';
		$wp_filesystem->delete( $maintenance_file );
		$wp_filesystem->put_contents( $maintenance_file, $maintenance_string, FS_CHMOD_FILE );

		/** This filter is documented in wp-admin/includes/update-core.php */
		apply_filters( 'update_feedback', __( 'Copying the required files&#8230;' ) );

		// Copy new versions of WP files into place.
		$result = \copy_dir( $from . $distro, $to, $skip );

		if ( WP_Load_Functions::is_wp_error( $result ) ) {
			$result = $create_error(
				$result->get_error_code(),
				$result->get_error_message(),
				substr( $result->get_error_data(), strlen( $to ) )
			);
		}

		// Since we know the core files have copied over, we can now copy the version file.
		if ( ! WP_Load_Functions::is_wp_error( $result ) ) {
			if ( ! $wp_filesystem->copy( $from . $distro . 'wp-includes/version.php', $to . 'wp-includes/version.php', true /* overwrite */ ) ) {
				$wp_filesystem->delete( $from, true );
				$result = $create_error(
					'copy_failed_for_version_file',
					__( 'The update cannot be installed because your site is unable to copy some files. This is usually due to inconsistent file permissions.' ),
					'wp-includes/version.php'
				);
			}

			$wp_filesystem->chmod( $to . 'wp-includes/version.php', FS_CHMOD_FILE );

			/*
			 * `wp_opcache_invalidate()` only exists in WordPress 5.5 or later,
			 * so don't run it when upgrading from older versions.
			 */
			if ( function_exists( 'wp_opcache_invalidate' ) ) {
				\wp_opcache_invalidate( $to . 'wp-includes/version.php' );
			}
		}

		// Check to make sure everything copied correctly, ignoring the contents of wp-content.
		$skip   = array( 'wp-content' );
		$failed = array();

		if ( isset( $checksums ) && is_array( $checksums ) ) {
			foreach ( $checksums as $file => $checksum ) {
				/*
				 * Note: str_starts_with() is not used here, as this file is included
				 * when updating from older WordPress versions, in which case
				 * the polyfills from wp-includes/compat.php may not be available.
				 */
				if ( 'wp-content' === substr( $file, 0, 10 ) ) {
					continue;
				}

				if ( ! file_exists( $working_dir_local . $file ) ) {
					continue;
				}

				if ( '.' === dirname( $file )
					&& in_array( pathinfo( $file, PATHINFO_EXTENSION ), array( 'html', 'txt' ), true )
				) {
					$skip[] = $file;
					continue;
				}

				if ( file_exists( ABSPATH . $file ) && md5_file( ABSPATH . $file ) === $checksum ) {
					$skip[] = $file;
				} else {
					$failed[] = $file;
				}
			}
		}

		// Some files didn't copy properly.
		if ( ! empty( $failed ) ) {
			$total_size = 0;

			foreach ( $failed as $file ) {
				if ( file_exists( $working_dir_local . $file ) ) {
					$total_size += filesize( $working_dir_local . $file );
				}
			}

			/*
			 * If we don't have enough free space, it isn't worth trying again.
			 * Unlikely to be hit due to the check in unzip_file().
			 */
			$available_space = function_exists( 'disk_free_space' ) ? @disk_free_space( ABSPATH ) : false;

			if ( $available_space && $total_size >= $available_space ) {
				$result = $create_error( 'disk_full', __( 'There is not enough free disk space to complete the update.' ) );
			} else {
				$result = \copy_dir( $from . $distro, $to, $skip );

				if ( WP_Load_Functions::is_wp_error( $result ) ) {
					$result = $create_error(
						$result->get_error_code() . '_retry',
						$result->get_error_message(),
						substr( $result->get_error_data(), strlen( $to ) )
					);
				}
			}
		}

		/*
		 * Custom content directory needs updating now.
		 * Copy languages.
		 */
		if ( ! WP_Load_Functions::is_wp_error( $result ) && $wp_filesystem->is_dir( $from . $distro . 'wp-content/languages' ) ) {
			if ( WP_LANG_DIR !== ABSPATH . WPINC . '/languages' || @is_dir( WP_LANG_DIR ) ) {
				$lang_dir = WP_LANG_DIR;
			} else {
				$lang_dir = WP_CONTENT_DIR . '/languages';
			}
			/*
			 * Note: str_starts_with() is not used here, as this file is included
			 * when updating from older WordPress versions, in which case
			 * the polyfills from wp-includes/compat.php may not be available.
			 */
			// Check if the language directory exists first.
			if ( ! @is_dir( $lang_dir ) && 0 === strpos( $lang_dir, ABSPATH ) ) {
				// If it's within the ABSPATH we can handle it here, otherwise they're out of luck.
				$wp_filesystem->mkdir( $to . str_replace( ABSPATH, '', $lang_dir ), FS_CHMOD_DIR );
				clearstatcache(); // For FTP, need to clear the stat cache.
			}

			if ( @is_dir( $lang_dir ) ) {
				$wp_lang_dir = $wp_filesystem->find_folder( $lang_dir );

				if ( $wp_lang_dir ) {
					$result = \copy_dir( $from . $distro . 'wp-content/languages/', $wp_lang_dir );

					if ( WP_Load_Functions::is_wp_error( $result ) ) {
						$result = $create_error(
							$result->get_error_code() . '_languages',
							$result->get_error_message(),
							substr( $result->get_error_data(), strlen( $wp_lang_dir ) )
						);
					}
				}
			}
		}

		/** This filter is documented in wp-admin/includes/update-core.php */
		apply_filters( 'update_feedback', __( 'Disabling Maintenance mode&#8230;' ) );

		// Remove maintenance file, we're done with potential site-breaking changes.
		$wp_filesystem->delete( $maintenance_file );

		/*
		 * 3.5 -> 3.5+ - an empty twentytwelve directory was created upon upgrade to 3.5 for some users,
		 * preventing installation of Twenty Twelve.
		 */
		if ( '3.5' === $old_wp_version ) {
			if ( is_dir( WP_CONTENT_DIR . '/themes/twentytwelve' )
				&& ! file_exists( WP_CONTENT_DIR . '/themes/twentytwelve/style.css' )
			) {
				$wp_filesystem->delete( $wp_filesystem->wp_themes_dir() . 'twentytwelve/' );
			}
		}

		/*
		 * Copy new bundled plugins & themes.
		 * This gives us the ability to install new plugins & themes bundled with
		 * future versions of WordPress whilst avoiding the re-install upon upgrade issue.
		 * $development_build controls us overwriting bundled themes and plugins when a non-stable release is being updated.
		 */
		if ( ! WP_Load_Functions::is_wp_error( $result )
			&& ( ! defined( 'CORE_UPGRADE_SKIP_NEW_BUNDLED' ) || ! CORE_UPGRADE_SKIP_NEW_BUNDLED )
		) {
			foreach ( (array) $_new_bundled_files as $file => $introduced_version ) {
				// If a $development_build or if $introduced version is greater than what the site was previously running.
				if ( $development_build || version_compare( $introduced_version, $old_wp_version, '>' ) ) {
					$directory = ( '/' === $file[ strlen( $file ) - 1 ] );

					list( $type, $filename ) = explode( '/', $file, 2 );

					// Check to see if the bundled items exist before attempting to copy them.
					if ( ! $wp_filesystem->exists( $from . $distro . 'wp-content/' . $file ) ) {
						continue;
					}

					if ( 'plugins' === $type ) {
						$dest = $wp_filesystem->wp_plugins_dir();
					} elseif ( 'themes' === $type ) {
						// Back-compat, ::wp_themes_dir() did not return trailingslash'd pre-3.2.
						$dest = WP_Formatting_Functions::trailingslashit( $wp_filesystem->wp_themes_dir() );
					} else {
						continue;
					}

					if ( ! $directory ) {
						if ( ! $development_build && $wp_filesystem->exists( $dest . $filename ) ) {
							continue;
						}

						if ( ! $wp_filesystem->copy( $from . $distro . 'wp-content/' . $file, $dest . $filename, FS_CHMOD_FILE ) ) {
							$result = $create_error( "copy_failed_for_new_bundled_$type", __( 'Could not copy file.' ), $dest . $filename );
						}
					} else {
						if ( ! $development_build && $wp_filesystem->is_dir( $dest . $filename ) ) {
							continue;
						}

						$wp_filesystem->mkdir( $dest . $filename, FS_CHMOD_DIR );
						$_result = \copy_dir( $from . $distro . 'wp-content/' . $file, $dest . $filename );

						/*
						 * If an error occurs partway through this final step,
						 * keep the error flowing through, but keep the process going.
						 */
						if ( WP_Load_Functions::is_wp_error( $_result ) ) {
							if ( ! WP_Load_Functions::is_wp_error( $result ) ) {
								$result = $create_error();
							}

							$result->add(
								$_result->get_error_code() . "_$type",
								$_result->get_error_message(),
								substr( $_result->get_error_data(), strlen( $dest ) )
							);
						}
					}
				}
			} // End foreach.
		}

		// Handle $result error from the above blocks.
		if ( WP_Load_Functions::is_wp_error( $result ) ) {
			$wp_filesystem->delete( $from, true );

			return $result;
		}

		// Remove old files.
		foreach ( $_old_files as $old_file ) {
			$old_file = $to . $old_file;

			if ( ! $wp_filesystem->exists( $old_file ) ) {
				continue;
			}

			// If the file isn't deleted, try writing an empty string to the file instead.
			if ( ! $wp_filesystem->delete( $old_file, true ) && $wp_filesystem->is_file( $old_file ) ) {
				$wp_filesystem->put_contents( $old_file, '' );
			}
		}

		// Remove any Genericons example.html's from the filesystem.
		WP_Admin_Update_Core_Functions::_upgrade_422_remove_genericons( $wp_theme_directories, $wp_filesystem );

		// Deactivate the REST API plugin if its version is 2.0 Beta 4 or lower.
		WP_Admin_Update_Core_Functions::_upgrade_440_force_deactivate_incompatible_plugins();

		// Deactivate incompatible plugins.
		WP_Admin_Update_Core_Functions::_upgrade_core_deactivate_incompatible_plugins();

		// Upgrade DB with separate request.
		/** This filter is documented in wp-admin/includes/update-core.php */
		apply_filters( 'update_feedback', __( 'Upgrading database&#8230;' ) );

		$db_upgrade_url = WP_Link_Template_Functions::admin_url( 'upgrade.php?step=upgrade_db' );
		WP_HTTP_Functions::wp_remote_post( $db_upgrade_url, array( 'timeout' => 60 ) );

		// Clear the cache to prevent an update_option() from saving a stale db_version to the cache.
		wp_cache_flush();
		// Not all cache back ends listen to 'flush'.
		wp_cache_delete( 'alloptions', 'options' );

		// Remove working directory.
		$wp_filesystem->delete( $from, true );

		// Force refresh of update information.
		if ( function_exists( 'delete_site_transient' ) ) {
			WP_Option_Functions::delete_site_transient( 'update_core' );
		} else {
			\delete_option( 'update_core' );
		}

		/**
		 * Fires after WordPress core has been successfully updated.
		 *
		 * @since 3.3.0
		 *
		 * @param string $wp_version The current WordPress version.
		 */
		do_action( '_core_updated_successfully', $wp_version );

		// Clear the option that blocks auto-updates after failures, now that we've been successful.
		if ( function_exists( 'delete_site_option' ) ) {
			WP_Option_Functions::delete_site_option( 'auto_core_update_failed' );
		}

		return $wp_version;
	}

	/** @see _preload_old_requests_classes_and_interfaces() */
	public static function _preload_old_requests_classes_and_interfaces( &$_old_requests_files, &$wp_filesystem, &$wp_version, $to ) {
		/*
		 * Requests was introduced in WordPress 4.6.
		 *
		 * Skip preloading if the website was previously using
		 * an earlier version of WordPress.
		 */
		if ( version_compare( $wp_version, '4.6', '<' ) ) {
			return;
		}

		if ( ! defined( 'REQUESTS_SILENCE_PSR0_DEPRECATIONS' ) ) {
			define( 'REQUESTS_SILENCE_PSR0_DEPRECATIONS', true );
		}

		foreach ( $_old_requests_files as $name => $file ) {
			// Skip files that aren't interfaces or classes.
			if ( is_int( $name ) ) {
				continue;
			}

			// Skip if it's already loaded.
			if ( class_exists( $name ) || interface_exists( $name ) ) {
				continue;
			}

			// Skip if the file is missing.
			if ( ! $wp_filesystem->is_file( $to . $file ) ) {
				continue;
			}

			\_wp_load_old_requests_file( $to . $file );
		}
	}

	/** @see _redirect_to_about_wordpress() */
	public static function _redirect_to_about_wordpress( &$wp_version, &$pagenow, &$action, $new_version ) {
		if ( version_compare( $wp_version, '3.4-RC1', '>=' ) ) {
			return;
		}

		// Ensure we only run this on the update-core.php page. The Core_Upgrader may be used in other contexts.
		if ( 'update-core.php' !== $pagenow ) {
			return;
		}

		if ( 'do-core-upgrade' !== $action && 'do-core-reinstall' !== $action ) {
			return;
		}

		// Load the updated default text localization domain for new strings.
		WP_L10n_Functions::load_default_textdomain();

		// See do_core_upgrade().
		WP_Admin_Misc_Functions::show_message( __( 'WordPress updated successfully.' ) );

		// self_admin_url() won't exist when upgrading from <= 3.0, so relative URLs are intentional.
		WP_Admin_Misc_Functions::show_message(
			'<span class="hide-if-no-js">' . sprintf(
				/* translators: 1: WordPress version, 2: URL to About screen. */
				__( 'Welcome to WordPress %1$s. You will be redirected to the About WordPress screen. If not, click <a href="%2$s">here</a>.' ),
				$new_version,
				'about.php?updated'
			) . '</span>'
		);
		WP_Admin_Misc_Functions::show_message(
			'<span class="hide-if-js">' . sprintf(
				/* translators: 1: WordPress version, 2: URL to About screen. */
				__( 'Welcome to WordPress %1$s. <a href="%2$s">Learn more</a>.' ),
				$new_version,
				'about.php?updated'
			) . '</span>'
		);
		echo '</div>';
		?>
<script>
window.location = 'about.php?updated';
</script>
	<?php

		// Render the admin footer and exit.
		WP_Admin_Template_Functions::render_admin_footer( _wp_instance_global_reference( 'hook_suffix' ) );
		exit;
	}
}
