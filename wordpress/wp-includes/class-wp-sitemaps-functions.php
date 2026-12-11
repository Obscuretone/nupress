<?php
/**
 * Implements the functions in sitemaps.php.
 *
 * @package WordPress
 */

class WP_Sitemaps_Functions {
	/** @see wp_sitemaps_get_server() */
	public static function wp_sitemaps_get_server() {
		global $wp_sitemaps;

		// If there isn't a global instance, set and bootstrap the sitemaps system.
		if ( empty( $wp_sitemaps ) ) {
			$wp_sitemaps = new WP_Sitemaps();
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
	public static function wp_get_sitemap_providers() {
		$sitemaps = wp_sitemaps_get_server();

		return $sitemaps->registry->get_providers();
	}

	/** @see wp_register_sitemap_provider() */
	public static function wp_register_sitemap_provider( $name, WP_Sitemaps_Provider $provider ) {
		$sitemaps = wp_sitemaps_get_server();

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
	public static function get_sitemap_url( $name, $subtype_name = '', $page = 1 ) {
		$sitemaps = wp_sitemaps_get_server();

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

		$page = absint( $page );
		if ( 0 >= $page ) {
			$page = 1;
		}

		return $provider->get_sitemap_url( $subtype_name, $page );
	}
}
