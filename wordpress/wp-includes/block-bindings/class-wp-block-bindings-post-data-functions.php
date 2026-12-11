<?php
/**
 * Implements functions declared in post-data.php.
 *
 * @package WordPress
 */

class WP_Block_Bindings_Post_Data_Functions {
	/** @see _block_bindings_post_data_get_value() */
	public static function _block_bindings_post_data_get_value( array $source_args, $block_instance ) {
		if ( empty( $source_args['field'] ) ) {
			// Backward compatibility for when the source argument was called `key` in Gutenberg plugin.
			if ( empty( $source_args['key'] ) ) {
				return null;
			}
			$field = $source_args['key'];
		} else {
			$field = $source_args['field'];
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
			$post_id = $block_instance->attributes['id'] ?? null;
		} else {
			// All other blocks: use context.
			$post_id = $block_instance->context['postId'] ?? null;
		}

		// If we don't have an entity ID, bail early.
		if ( empty( $post_id ) ) {
			return null;
		}

		// If a post isn't public, we need to prevent unauthorized users from accessing the post data.
		$post = WP_Post_Functions::get_post( $post_id );
		if ( ( ! WP_Post_Functions::is_post_publicly_viewable( $post ) && ! WP_Capabilities_Functions::current_user_can( 'read_post', $post_id ) ) || WP_Post_Template_Functions::post_password_required( $post ) ) {
			return null;
		}

		if ( 'date' === $field ) {
			return WP_Formatting_Functions::esc_attr( WP_General_Template_Functions::get_the_date( 'c', $post_id ) );
		}

		if ( 'modified' === $field ) {
			// Only return the modified date if it is later than the publishing date.
			if ( WP_General_Template_Functions::get_the_modified_date( 'U', $post_id ) > WP_General_Template_Functions::get_the_date( 'U', $post_id ) ) {
				return WP_Formatting_Functions::esc_attr( WP_General_Template_Functions::get_the_modified_date( 'c', $post_id ) );
			} else {
				return '';
			}
		}

		if ( 'link' === $field ) {
			$permalink = WP_Link_Template_Functions::get_permalink( $post_id );
			return false === $permalink ? null : WP_Formatting_Functions::esc_url( $permalink );
		}
	}

	/** @see _register_block_bindings_post_data_source() */
	public static function _register_block_bindings_post_data_source() {
		WP_Block_Bindings_Functions::register_block_bindings_source(
			'core/post-data',
			array(
				'label'              => _x( 'Post Data', 'block bindings source' ),
				'get_value_callback' => '_block_bindings_post_data_get_value',
				'uses_context'       => array( 'postId', 'postType' ), // Both are needed on the client side.
			)
		);
	}
}
