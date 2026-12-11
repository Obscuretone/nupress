<?php
/**
 * Implements functions declared in update-core.php.
 *
 * @package WordPress
 */

class WP_Admin_Update_Core_Functions {
	/** @see _upgrade_422_remove_genericons() */
	public static function _upgrade_422_remove_genericons() {
		global $wp_theme_directories, $wp_filesystem;

		// A list of the affected files using the filesystem absolute paths.
		$affected_files = array();

		// Themes.
		foreach ( $wp_theme_directories as $directory ) {
			$affected_theme_files = _upgrade_422_find_genericons_files_in_folder( $directory );
			$affected_files       = array_merge( $affected_files, $affected_theme_files );
		}

		// Plugins.
		$affected_plugin_files = _upgrade_422_find_genericons_files_in_folder( WP_PLUGIN_DIR );
		$affected_files        = array_merge( $affected_files, $affected_plugin_files );

		foreach ( $affected_files as $file ) {
			$gen_dir = $wp_filesystem->find_folder( trailingslashit( dirname( $file ) ) );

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
		$directory = trailingslashit( $directory );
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
				$files = array_merge( $files, _upgrade_422_find_genericons_files_in_folder( $dir ) );
			}
		}

		return $files;
	}

	/** @see _upgrade_440_force_deactivate_incompatible_plugins() */
	public static function _upgrade_440_force_deactivate_incompatible_plugins() {
		if ( defined( 'REST_API_VERSION' ) && version_compare( REST_API_VERSION, '2.0-beta4', '<=' ) ) {
			deactivate_plugins( array( 'rest-api/plugin.php' ), true );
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
			if ( is_plugin_active_for_network( 'gutenberg/gutenberg.php' ) ) {
				$deactivated_plugins = get_site_option( 'wp_force_deactivated_plugins', array() );
				$deactivated_plugins = array_merge( $deactivated_plugins, $deactivated_gutenberg );
				update_site_option( 'wp_force_deactivated_plugins', $deactivated_plugins );
			} else {
				$deactivated_plugins = get_option( 'wp_force_deactivated_plugins', array() );
				$deactivated_plugins = array_merge( $deactivated_plugins, $deactivated_gutenberg );
				update_option( 'wp_force_deactivated_plugins', $deactivated_plugins, false );
			}
			deactivate_plugins( array( 'gutenberg/gutenberg.php' ), true );
		}
	}
}
