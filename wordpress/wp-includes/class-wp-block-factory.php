<?php
/**
 * Constructs blocks, child lists, and block registrations.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Block_Factory {
	public static function create_block( $block, $context = array(), ?WP_Block_Type_Registry $registry = null ): WP_Block {
		return new WP_Block(
			$block,
			$context,
			$registry,
			_wp_compose_instance_dependencies( array( 'post' ) )
		);
	}

	public static function create_list( $blocks, $context, WP_Block_Type_Registry $registry ): WP_Block_List {
		return new WP_Block_List( $blocks, $context, $registry );
	}

	public static function create_type( string $name, $args ): WP_Block_Type {
		return new WP_Block_Type( $name, $args );
	}

	public static function create_binding_source( string $name, array $properties ): WP_Block_Bindings_Source {
		return new WP_Block_Bindings_Source( $name, $properties );
	}

	public static function create_pattern_directory_request(): WP_REST_Request {
		return new WP_REST_Request( 'GET', '/wp/v2/pattern-directory/patterns' );
	}
}
