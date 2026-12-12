<?php
/**
 * Constructs registered content types and taxonomies.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Content_Registration_Factory {
	public static function create_post_type( $post_type, $args ): WP_Post_Type {
		return new WP_Post_Type( $post_type, $args, _wp_compose_instance_dependencies( array( '_wp_post_type_features', 'wp', 'wp_rewrite' ) ) );
	}

	public static function create_taxonomy( $taxonomy, $object_type, $args ): WP_Taxonomy {
		return new WP_Taxonomy( $taxonomy, $object_type, $args, _wp_compose_instance_dependencies( array( 'wp' ) ) );
	}
}
