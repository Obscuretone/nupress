<?php
/**
 * Constructs block template results and their query objects.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Block_Template_Factory {
	public static function create_template(): WP_Block_Template {
		return new WP_Block_Template();
	}

	public static function create_post_query( array $args ): WP_Query {
		return new WP_Query( $args, _wp_query_dependencies() );
	}

	public static function create_term_query(): WP_Term_Query {
		return new WP_Term_Query( '', '_wp_current_database' );
	}

	public static function create_post( object $data ): WP_Post {
		return new WP_Post( $data );
	}
}
