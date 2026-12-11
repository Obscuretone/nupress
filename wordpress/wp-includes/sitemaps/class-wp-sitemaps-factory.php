<?php
/**
 * Constructs the sitemap server and its bundled providers.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Sitemaps_Factory {
	public static function create( callable $using_permalinks, callable $current_query ): WP_Sitemaps {
		return new WP_Sitemaps(
			$using_permalinks,
			$current_query,
			self::create_components( $using_permalinks ),
			array( self::class, 'create_providers' )
		);
	}

	/** @return array{WP_Sitemaps_Registry, WP_Sitemaps_Renderer, WP_Sitemaps_Index} */
	public static function create_components( callable $using_permalinks ): array {
		$registry = new WP_Sitemaps_Registry();

		return array( $registry, new WP_Sitemaps_Renderer(), new WP_Sitemaps_Index( $registry, $using_permalinks ) );
	}

	/** @return array<string, WP_Sitemaps_Provider> */
	public static function create_providers( callable $using_permalinks ): array {
		return array(
			'posts'      => new WP_Sitemaps_Posts( $using_permalinks, array( self::class, 'create_post_query' ) ),
			'taxonomies' => new WP_Sitemaps_Taxonomies( $using_permalinks, array( self::class, 'create_term_query' ) ),
			'users'      => new WP_Sitemaps_Users( $using_permalinks, array( self::class, 'create_user_query' ) ),
		);
	}

	public static function create_post_query( $args ): WP_Query {
		return new WP_Query( $args, _wp_query_dependencies() );
	}

	public static function create_term_query( $args ): WP_Term_Query {
		return new WP_Term_Query( $args, '_wp_current_database' );
	}

	public static function create_user_query( $args ): WP_User_Query {
		return new WP_User_Query( $args, '_wp_current_database', '_wp_current_role_manager' );
	}
}
