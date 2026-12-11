<?php
/**
 * Implements the functions in sitemaps.php.
 *
 * @package WordPress
 */

class WP_Sitemaps_Functions {
	/** @see wp_sitemaps_get_server() */
	public static function wp_sitemaps_get_server( &$wp_sitemaps, callable $using_permalinks, callable $current_query, ?callable $create_server = null ) {
		// If there isn't a global instance, set and bootstrap the sitemaps system.
		if ( empty( $wp_sitemaps ) ) {
			$wp_sitemaps = ( $create_server ?? array( WP_Sitemaps_Factory::class, 'create' ) )( $using_permalinks, $current_query );
			$wp_sitemaps->init();

			/**
			 * Fires when initializing the Sitemaps object.
			 *
			 * Additional sitemaps should be registered on this hook.
			 *
			 * @since 5.5.0
			 *
			 * @param WP_Sitemaps $wp_sitemaps Sitemaps object.
			 */
			do_action( 'wp_sitemaps_init', $wp_sitemaps );
		}

		return $wp_sitemaps;
	}

	/** @see wp_get_sitemap_providers() */
	public static function wp_get_sitemap_providers( $sitemaps ) {
		return $sitemaps->registry->get_providers();
	}

	/** @see wp_register_sitemap_provider() */
	public static function wp_register_sitemap_provider( $sitemaps, $name, WP_Sitemaps_Provider $provider ) {
		return $sitemaps->registry->add_provider( $name, $provider );
	}

	/** @see wp_sitemaps_get_max_urls() */
	public static function wp_sitemaps_get_max_urls( $object_type ) {
		/**
		 * Filters the maximum number of URLs displayed on a sitemap.
		 *
		 * @since 5.5.0
		 *
		 * @param int    $max_urls    The maximum number of URLs included in a sitemap. Default 2000.
		 * @param string $object_type Object type for sitemap to be filtered (e.g. 'post', 'term', 'user').
		 */
		return apply_filters( 'wp_sitemaps_max_urls', 2000, $object_type );
	}

	/** @see get_sitemap_url() */
	public static function get_sitemap_url( $sitemaps, $name, $subtype_name = '', $page = 1 ) {
		if ( ! $sitemaps ) {
			return false;
		}

		if ( 'index' === $name ) {
			return $sitemaps->index->get_index_url();
		}

		$provider = $sitemaps->registry->get_provider( $name );
		if ( ! $provider ) {
			return false;
		}

		if ( $subtype_name ) {
			$object_subtypes = $provider->get_object_subtypes();

			if ( ! isset( $object_subtypes[ $subtype_name ] ) ) {
				return false;
			}
		}

		$page = WP_Load_Functions::absint( $page );
		if ( 0 >= $page ) {
			$page = 1;
		}

		return $provider->get_sitemap_url( $subtype_name, $page );
	}

	/** Registers the public functions declared by sitemaps.php. */
	public static function register_legacy_functions(): void {
		static $registered = false;

		if ( $registered ) {
			return;
		}

		$registered = true;

		/**
		 * Gets an array of sitemap providers.
		 *
		 * @since 5.5.0
		 *
		 * @return WP_Sitemaps_Provider[] Array of sitemap providers.
		 */
		function wp_get_sitemap_providers() {
			return WP_Sitemaps_Functions::wp_get_sitemap_providers( wp_sitemaps_get_server() );
		}

		/**
		 * Registers a new sitemap provider.
		 *
		 * @since 5.5.0
		 *
		 * @param string               $name     Unique name for the sitemap provider.
		 * @param WP_Sitemaps_Provider $provider The `Sitemaps_Provider` instance implementing the sitemap.
		 * @return bool Whether the sitemap was added.
		 */
		function wp_register_sitemap_provider( $name, WP_Sitemaps_Provider $provider ) {
			return WP_Sitemaps_Functions::wp_register_sitemap_provider( wp_sitemaps_get_server(), $name, $provider );
		}

		/**
		 * Gets the maximum number of URLs for a sitemap.
		 *
		 * @since 5.5.0
		 *
		 * @param string $object_type Object type for sitemap to be filtered (e.g. 'post', 'term', 'user').
		 * @return int The maximum number of URLs.
		 */
		function wp_sitemaps_get_max_urls( $object_type ) {
			return WP_Sitemaps_Functions::wp_sitemaps_get_max_urls( $object_type );
		}

		/**
		 * Retrieves the full URL for a sitemap.
		 *
		 * @since 5.5.1
		 *
		 * @param string $name         The sitemap name.
		 * @param string $subtype_name The sitemap subtype name. Default empty string.
		 * @param int    $page         The page of the sitemap. Default 1.
		 * @return string|false The sitemap URL or false if the sitemap doesn't exist.
		 */
		function get_sitemap_url( $name, $subtype_name = '', $page = 1 ) {
			return WP_Sitemaps_Functions::get_sitemap_url( wp_sitemaps_get_server(), $name, $subtype_name, $page );
		}
	}
}
