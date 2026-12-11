<?php
/**
 * Sitemaps: Public functions
 *
 * This file contains a variety of public functions developers can use to interact with
 * the XML Sitemaps API.
 *
 * @package WordPress
 * @subpackage Sitemaps
 * @since 5.5.0
 */

require_once __DIR__ . '/autoload.php';

if ( ! function_exists( '_wp_sitemaps_current_query' ) ) {
	/**
	 * Retrieves the current Sitemaps server instance.
	 *
	 * @since 5.5.0
	 * @return WP_Sitemaps Sitemaps instance.
	 */
	function wp_sitemaps_get_server() {
		global $wp_sitemaps;

		return WP_Sitemaps_Functions::wp_sitemaps_get_server( $wp_sitemaps, '_wp_sitemaps_using_permalinks', '_wp_sitemaps_current_query', array( WP_Sitemaps_Factory::class, 'create' ) );
	}

	/** @internal Supplies the current permalink mode to the sitemap classes. */
	function _wp_sitemaps_using_permalinks(): bool {
		global $wp_rewrite;

		return $wp_rewrite->using_permalinks();
	}

	/** @internal Supplies the active query to the sitemap renderer. */
	function _wp_sitemaps_current_query(): WP_Query {
		global $wp_query;

		return $wp_query;
	}
}

WP_Sitemaps_Functions::register_legacy_functions();
