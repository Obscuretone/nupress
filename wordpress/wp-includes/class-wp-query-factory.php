<?php
/**
 * Constructs queries with the dependencies of the current request.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Query_Factory {
	public static function create_post_query( $args ): WP_Query {
		return new WP_Query( $args, _wp_query_dependencies() );
	}
}
