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

	public static function create_term_query( $args = '' ): WP_Term_Query {
		return new WP_Term_Query( $args, '_wp_current_database' );
	}

	public static function create_user_query( $args = '' ): WP_User_Query {
		return new WP_User_Query( $args, '_wp_current_database', '_wp_current_role_manager' );
	}

	public static function create_comment_query( $args = '' ): WP_Comment_Query {
		return new WP_Comment_Query( $args, '_wp_current_database', '_wp_current_query_parameters' );
	}

	public static function create_site_query( $args = '' ): WP_Site_Query {
		return new WP_Site_Query( $args, '_wp_current_database' );
	}

	public static function create_network_query( $args = '' ): WP_Network_Query {
		return new WP_Network_Query( $args, '_wp_current_database' );
	}

	public static function create_meta_query( $args, ?callable $database ): WP_Meta_Query {
		return new WP_Meta_Query( $args, $database );
	}

	public static function create_tax_query( $args, ?callable $database ): WP_Tax_Query {
		return new WP_Tax_Query( $args, $database );
	}

	public static function create_date_query( $args, $column, ?callable $database ): WP_Date_Query {
		return new WP_Date_Query( $args, $column, $database );
	}
}
