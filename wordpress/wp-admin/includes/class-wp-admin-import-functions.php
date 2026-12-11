<?php
/**
 * Implements functions declared in import.php.
 *
 * @package WordPress
 */

class WP_Admin_Import_Functions {
	/** @see get_importers() */
	public static function get_importers( &$wp_importers ) {
		if ( is_array( $wp_importers ) ) {
			uasort( $wp_importers, '_usort_by_first_member' );
		}
		return $wp_importers;
	}

	/** @see _usort_by_first_member() */
	public static function _usort_by_first_member( $a, $b ) {
		return strnatcasecmp( $a[0], $b[0] );
	}

	/** @see register_importer() */
	public static function register_importer( &$wp_importers, $id, $name, $description, $callback ) {
		if ( WP_Load_Functions::is_wp_error( $callback ) ) {
			return $callback;
		}
		$wp_importers[ $id ] = array( $name, $description, $callback );
	}

	/** @see wp_import_cleanup() */
	public static function wp_import_cleanup( $id ) {
		\wp_delete_attachment( $id );
	}

	/** @see wp_import_handle_upload() */
	public static function wp_import_handle_upload( &$request_files ) {
		if ( ! isset( $request_files['import'] ) ) {
			return array(
				'error' => sprintf(
					/* translators: 1: php.ini, 2: post_max_size, 3: upload_max_filesize */
					__( 'File is empty. Please upload something more substantial. This error could also be caused by uploads being disabled in your %1$s file or by %2$s being defined as smaller than %3$s in %1$s.' ),
					'php.ini',
					'post_max_size',
					'upload_max_filesize'
				),
			);
		}

		$overrides                 = array(
			'test_form' => false,
			'test_type' => false,
		);
		$request_files['import']['name'] .= '.txt';
		$upload                    = WP_Admin_File_Functions::wp_handle_upload( $request_files['import'], $overrides );

		if ( isset( $upload['error'] ) ) {
			return $upload;
		}

		// Construct the attachment array.
		$attachment = array(
			'post_title'     => WP_Formatting_Functions::wp_basename( $upload['file'] ),
			'post_content'   => $upload['url'],
			'post_mime_type' => $upload['type'],
			'guid'           => $upload['url'],
			'context'        => 'import',
			'post_status'    => 'private',
		);

		// Save the data.
		$id = WP_Post_Functions::wp_insert_attachment( $attachment, $upload['file'] );

		/*
		 * Schedule a cleanup for one day from now in case of failed
		 * import or missing wp_import_cleanup() call.
		 */
		WP_Cron_Functions::wp_schedule_single_event( time() + DAY_IN_SECONDS, 'importer_scheduled_cleanup', array( $id ) );

		return array(
			'file' => $upload['file'],
			'id'   => $id,
		);
	}

	/** @see wp_get_popular_importers() */
	public static function wp_get_popular_importers() {
		$locale            = WP_L10n_Functions::get_user_locale();
		$cache_key         = 'popular_importers_' . md5( $locale . WP_Functions_Functions::wp_get_wp_version() );
		$popular_importers = WP_Option_Functions::get_site_transient( $cache_key );

		if ( ! $popular_importers ) {
			$url     = \add_query_arg(
				array(
					'locale'  => $locale,
					'version' => WP_Functions_Functions::wp_get_wp_version(),
				),
				'http://api.wordpress.org/core/importers/1.1/'
			);
			$options = array( 'user-agent' => 'WordPress/' . WP_Functions_Functions::wp_get_wp_version() . '; ' . WP_Link_Template_Functions::home_url( '/' ) );

			if ( WP_HTTP_Functions::wp_http_supports( array( 'ssl' ) ) ) {
				$url = WP_Link_Template_Functions::set_url_scheme( $url, 'https' );
			}

			$response          = WP_HTTP_Functions::wp_remote_get( $url, $options );
			$popular_importers = json_decode( WP_HTTP_Functions::wp_remote_retrieve_body( $response ), true );

			if ( is_array( $popular_importers ) ) {
				WP_Option_Functions::set_site_transient( $cache_key, $popular_importers, 2 * DAY_IN_SECONDS );
			} else {
				$popular_importers = false;
			}
		}

		if ( is_array( $popular_importers ) ) {
			// If the data was received as translated, return it as-is.
			if ( $popular_importers['translated'] ) {
				return $popular_importers['importers'];
			}

			foreach ( $popular_importers['importers'] as &$importer ) {
				// phpcs:ignore WordPress.WP.I18n.LowLevelTranslationFunction,WordPress.WP.I18n.NonSingularStringLiteralText
				$importer['description'] = WP_L10n_Functions::translate( $importer['description'] );
				if ( 'WordPress' !== $importer['name'] ) {
					// phpcs:ignore WordPress.WP.I18n.LowLevelTranslationFunction,WordPress.WP.I18n.NonSingularStringLiteralText
					$importer['name'] = WP_L10n_Functions::translate( $importer['name'] );
				}
			}
			return $popular_importers['importers'];
		}

		return array(
			// slug => name, description, plugin slug, and register_importer() slug.
			'blogger'     => array(
				'name'        => __( 'Blogger' ),
				'description' => __( 'Import posts, comments, and users from a Blogger blog.' ),
				'plugin-slug' => 'blogger-importer',
				'importer-id' => 'blogger',
			),
			'wpcat2tag'   => array(
				'name'        => __( 'Categories and Tags Converter' ),
				'description' => __( 'Convert existing categories to tags or tags to categories, selectively.' ),
				'plugin-slug' => 'wpcat2tag-importer',
				'importer-id' => 'wp-cat2tag',
			),
			'livejournal' => array(
				'name'        => __( 'LiveJournal' ),
				'description' => __( 'Import posts from LiveJournal using their API.' ),
				'plugin-slug' => 'livejournal-importer',
				'importer-id' => 'livejournal',
			),
			'movabletype' => array(
				'name'        => __( 'Movable Type and TypePad' ),
				'description' => __( 'Import posts and comments from a Movable Type or TypePad blog.' ),
				'plugin-slug' => 'movabletype-importer',
				'importer-id' => 'mt',
			),
			'rss'         => array(
				'name'        => __( 'RSS' ),
				'description' => __( 'Import posts from an RSS feed.' ),
				'plugin-slug' => 'rss-importer',
				'importer-id' => 'rss',
			),
			'tumblr'      => array(
				'name'        => __( 'Tumblr' ),
				'description' => __( 'Import posts &amp; media from Tumblr using their API.' ),
				'plugin-slug' => 'tumblr-importer',
				'importer-id' => 'tumblr',
			),
			'wordpress'   => array(
				'name'        => 'WordPress',
				'description' => __( 'Import posts, pages, comments, custom fields, categories, and tags from a WordPress export file.' ),
				'plugin-slug' => 'wordpress-importer',
				'importer-id' => 'wordpress',
			),
		);
	}

	/** Registers the public functions declared by import.php. */
	public static function register_legacy_functions(): void {
		static $registered = false;

		if ( $registered ) {
			return;
		}

		$registered = true;

		/**
		 * Retrieves the list of importers.
		 *
		 * @since 2.0.0
		 *
		 * @global array $wp_importers
		 * @return array
		 */
		function get_importers() {
			global $wp_importers;

			return WP_Admin_Import_Functions::get_importers( $wp_importers );
		}

		/**
		 * Sorts a multidimensional array by first member of each top level member.
		 *
		 * Used by uasort() as a callback, should not be used directly.
		 *
		 * @since 2.9.0
		 * @access private
		 *
		 * @param array $a
		 * @param array $b
		 * @return int
		 */
		function _usort_by_first_member( $a, $b ) {
			return WP_Admin_Import_Functions::_usort_by_first_member( $a, $b );
		}

		/**
		 * Registers importer for WordPress.
		 *
		 * @since 2.0.0
		 *
		 * @global array $wp_importers
		 *
		 * @param string   $id          Importer tag. Used to uniquely identify importer.
		 * @param string   $name        Importer name and title.
		 * @param string   $description Importer description.
		 * @param callable $callback    Callback to run.
		 * @return void|WP_Error Void on success. WP_Error when $callback is WP_Error.
		 */
		function register_importer( $id, $name, $description, $callback ) {
			global $wp_importers;

			return WP_Admin_Import_Functions::register_importer( $wp_importers, $id, $name, $description, $callback );
		}

		/**
		 * Cleanup importer.
		 *
		 * Removes attachment based on ID.
		 *
		 * @since 2.0.0
		 *
		 * @param string $id Importer ID.
		 */
		function wp_import_cleanup( $id ) {
			return WP_Admin_Import_Functions::wp_import_cleanup( $id );
		}

		/**
		 * Handles importer uploading and adds attachment.
		 *
		 * @since 2.0.0
		 *
		 * @return array Uploaded file's details on success, error message on failure.
		 */
		function wp_import_handle_upload() {
			return WP_Admin_Import_Functions::wp_import_handle_upload( $_FILES );
		}

		/**
		 * Returns a list from WordPress.org of popular importer plugins.
		 *
		 * @since 3.5.0
		 *
		 * @return array Importers with metadata for each.
		 */
		function wp_get_popular_importers() {
			return WP_Admin_Import_Functions::wp_get_popular_importers();
		}
	}
}
