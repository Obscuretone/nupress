<?php
/**
 * Implements functions declared in term-data.php.
 *
 * @package WordPress
 */

class WP_Block_Bindings_Term_Data_Functions {
	/** @see _block_bindings_term_data_get_value() */
	public static function _block_bindings_term_data_get_value( array $source_args, $block_instance ) {
		if ( empty( $source_args['field'] ) ) {
			return null;
		}

		/*
		 * BACKWARDS COMPATIBILITY: Hardcoded exception for navigation blocks.
		 * Required for WordPress 6.9+ navigation blocks. DO NOT REMOVE.
		 */
		$block_name          = $block_instance->name ?? '';
		$is_navigation_block = in_array(
			$block_name,
			array( 'core/navigation-link', 'core/navigation-submenu' ),
			true
		);

		if ( $is_navigation_block ) {
			// Navigation blocks: read from block attributes.
			$term_id = $block_instance->attributes['id'] ?? null;
			$type    = $block_instance->attributes['type'] ?? '';
			// Map UI shorthand to taxonomy slug when using attributes.
			$taxonomy = ( 'tag' === $type ) ? 'post_tag' : $type;
		} else {
			// All other blocks: use context
			$term_id  = $block_instance->context['termId'] ?? null;
			$taxonomy = $block_instance->context['taxonomy'] ?? '';
		}

		// If we don't have required identifiers, bail early.
		if ( empty( $term_id ) || empty( $taxonomy ) ) {
			return null;
		}

		// Get the term data.
		$term = WP_Taxonomy_Functions::get_term( $term_id, $taxonomy );
		if ( WP_Load_Functions::is_wp_error( $term ) || ! $term ) {
			return null;
		}

		// Check if taxonomy exists and is publicly queryable.
		$taxonomy_object = WP_Taxonomy_Functions::get_taxonomy( $taxonomy );
		if ( ! $taxonomy_object || ! $taxonomy_object->publicly_queryable ) {
			if ( ! WP_Capabilities_Functions::current_user_can( 'read' ) ) {
				return null;
			}
		}

		switch ( $source_args['field'] ) {
			case 'id':
				return WP_Formatting_Functions::esc_html( (string) $term_id );

			case 'name':
				return WP_Formatting_Functions::esc_html( $term->name );

			case 'link':
				// Only taxonomy entities are supported by Term Data.
				$term_link = WP_Taxonomy_Functions::get_term_link( $term );
				return WP_Load_Functions::is_wp_error( $term_link ) ? null : WP_Formatting_Functions::esc_url( $term_link );

			case 'slug':
				return WP_Formatting_Functions::esc_html( $term->slug );

			case 'description':
				return WP_Kses_Functions::wp_kses_post( $term->description );

			case 'parent':
				return WP_Formatting_Functions::esc_html( (string) $term->parent );

			case 'count':
				return WP_Formatting_Functions::esc_html( (string) $term->count );

			default:
				return null;
		}
	}

	/** @see _register_block_bindings_term_data_source() */
	public static function _register_block_bindings_term_data_source() {
		if ( WP_Block_Bindings_Functions::get_block_bindings_source( 'core/term-data' ) ) {
			// The source is already registered.
			return;
		}

		WP_Block_Bindings_Functions::register_block_bindings_source(
			'core/term-data',
			array(
				'label'              => _x( 'Term Data', 'block bindings source' ),
				'get_value_callback' => '_block_bindings_term_data_get_value',
				'uses_context'       => array( 'termId', 'taxonomy' ),
			)
		);
	}
}
