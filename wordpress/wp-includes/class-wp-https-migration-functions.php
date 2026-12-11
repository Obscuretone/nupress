<?php
/**
 * Implements the functions in https-migration.php.
 *
 * @package WordPress
 */

class WP_HTTPS_Migration_Functions {
	/** @see wp_should_replace_insecure_home_url() */
	public static function wp_should_replace_insecure_home_url() {
		$should_replace_insecure_home_url = WP_HTTPS_Detection_Functions::wp_is_using_https()
			&& WP_Option_Functions::get_option( 'https_migration_required' )
			// For automatic replacement, both 'home' and 'siteurl' need to not only use HTTPS, they also need to be using
			// the same domain.
			&& WP_HTTP_Functions::wp_parse_url( WP_Link_Template_Functions::home_url(), PHP_URL_HOST ) === WP_HTTP_Functions::wp_parse_url( WP_Link_Template_Functions::site_url(), PHP_URL_HOST );

		/**
		 * Filters whether WordPress should replace old HTTP URLs to the site with their HTTPS counterpart.
		 *
		 * If a WordPress site had its URL changed from HTTP to HTTPS, by default this will return `true`. This filter can
		 * be used to disable that behavior, e.g. after having replaced URLs manually in the database.
		 *
		 * @since 5.7.0
		 *
		 * @param bool $should_replace_insecure_home_url Whether insecure HTTP URLs to the site should be replaced.
		 */
		return apply_filters( 'wp_should_replace_insecure_home_url', $should_replace_insecure_home_url );
	}

	/** @see wp_replace_insecure_home_url() */
	public static function wp_replace_insecure_home_url( $content ) {
		if ( ! WP_HTTPS_Migration_Functions::wp_should_replace_insecure_home_url() ) {
			return $content;
		}

		$https_url = WP_Link_Template_Functions::home_url( '', 'https' );
		$http_url  = str_replace( 'https://', 'http://', $https_url );

		// Also replace potentially escaped URL.
		$escaped_https_url = str_replace( '/', '\/', $https_url );
		$escaped_http_url  = str_replace( '/', '\/', $http_url );

		return str_replace(
			array(
				$http_url,
				$escaped_http_url,
			),
			array(
				$https_url,
				$escaped_https_url,
			),
			$content
		);
	}

	/** @see wp_update_urls_to_https() */
	public static function wp_update_urls_to_https() {
		// Get current URL options.
		$orig_home    = WP_Option_Functions::get_option( 'home' );
		$orig_siteurl = WP_Option_Functions::get_option( 'siteurl' );

		// Get current URL options, replacing HTTP with HTTPS.
		$home    = str_replace( 'http://', 'https://', $orig_home );
		$siteurl = str_replace( 'http://', 'https://', $orig_siteurl );

		// Update the options.
		WP_Option_Functions::update_option( 'home', $home );
		WP_Option_Functions::update_option( 'siteurl', $siteurl );

		if ( ! WP_HTTPS_Detection_Functions::wp_is_using_https() ) {
			/*
			 * If this did not result in the site recognizing HTTPS as being used,
			 * revert the change and return false.
			 */
			WP_Option_Functions::update_option( 'home', $orig_home );
			WP_Option_Functions::update_option( 'siteurl', $orig_siteurl );
			return false;
		}

		// Otherwise the URLs were successfully changed to use HTTPS.
		return true;
	}

	/** @see wp_update_https_migration_required() */
	public static function wp_update_https_migration_required( $old_url, $new_url ) {
		// Do nothing if WordPress is being installed.
		if ( WP_Load_Functions::wp_installing() ) {
			return;
		}

		// Delete/reset the option if the new URL is not the HTTPS version of the old URL.
		if ( WP_Formatting_Functions::untrailingslashit( (string) $old_url ) !== str_replace( 'https://', 'http://', WP_Formatting_Functions::untrailingslashit( (string) $new_url ) ) ) {
			WP_Option_Functions::delete_option( 'https_migration_required' );
			return;
		}

		// If this is a fresh site, there is no content to migrate, so do not require migration.
		$https_migration_required = WP_Option_Functions::get_option( 'fresh_site' ) ? false : true;

		WP_Option_Functions::update_option( 'https_migration_required', $https_migration_required );
	}

	/** Registers the public functions declared by https-migration.php. */
	public static function register_legacy_functions(): void {
		static $registered = false;

		if ( $registered ) {
			return;
		}

		$registered = true;

		/**
		 * Checks whether WordPress should replace old HTTP URLs to the site with their HTTPS counterpart.
		 *
		 * If a WordPress site had its URL changed from HTTP to HTTPS, by default this will return `true`, causing WordPress to
		 * add frontend filters to replace insecure site URLs that may be present in older database content. The
		 * {@see 'wp_should_replace_insecure_home_url'} filter can be used to modify that behavior.
		 *
		 * @since 5.7.0
		 *
		 * @return bool True if insecure URLs should replaced, false otherwise.
		 */
		function wp_should_replace_insecure_home_url() {
			return WP_HTTPS_Migration_Functions::wp_should_replace_insecure_home_url();
		}

		/**
		 * Replaces insecure HTTP URLs to the site in the given content, if configured to do so.
		 *
		 * This function replaces all occurrences of the HTTP version of the site's URL with its HTTPS counterpart, if
		 * determined via {@see wp_should_replace_insecure_home_url()}.
		 *
		 * @since 5.7.0
		 *
		 * @param string $content Content to replace URLs in.
		 * @return string Filtered content.
		 */
		function wp_replace_insecure_home_url( $content ) {
			return WP_HTTPS_Migration_Functions::wp_replace_insecure_home_url( $content );
		}

		/**
		 * Update the 'home' and 'siteurl' option to use the HTTPS variant of their URL.
		 *
		 * If this update does not result in WordPress recognizing that the site is now using HTTPS (e.g. due to constants
		 * overriding the URLs used), the changes will be reverted. In such a case the function will return false.
		 *
		 * @since 5.7.0
		 *
		 * @return bool True on success, false on failure.
		 */
		function wp_update_urls_to_https() {
			return WP_HTTPS_Migration_Functions::wp_update_urls_to_https();
		}

		/**
		 * Updates the 'https_migration_required' option if needed when the given URL has been updated from HTTP to HTTPS.
		 *
		 * If this is a fresh site, a migration will not be required, so the option will be set as `false`.
		 *
		 * This is hooked into the {@see 'update_option_home'} action.
		 *
		 * @since 5.7.0
		 * @access private
		 *
		 * @param mixed $old_url Previous value of the URL option.
		 * @param mixed $new_url New value of the URL option.
		 */
		function wp_update_https_migration_required( $old_url, $new_url ) {
			return WP_HTTPS_Migration_Functions::wp_update_https_migration_required( $old_url, $new_url );
		}
	}
}
