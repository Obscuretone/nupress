<?php
/**
 * Implements functions declared in post-meta.php.
 *
 * @package WordPress
 */

class WP_Block_Bindings_Post_Meta_Functions {
	/** @see _block_bindings_post_meta_get_value() */
	public static function _block_bindings_post_meta_get_value( array $source_args, $block_instance ) {
		if ( empty( $source_args['key'] ) ) {
			return null;
		}

		if ( empty( $block_instance->context['postId'] ) ) {
			return null;
		}
		$post_id = $block_instance->context['postId'];

		// If a post isn't public, we need to prevent unauthorized users from accessing the post meta.
		$post = WP_Post_Functions::get_post( $post_id );
		if ( ( ! WP_Post_Functions::is_post_publicly_viewable( $post ) && ! WP_Capabilities_Functions::current_user_can( 'read_post', $post_id ) ) || WP_Post_Template_Functions::post_password_required( $post ) ) {
			return null;
		}

		// Check if the meta field is protected.
		if ( WP_Meta_Functions::is_protected_meta( $source_args['key'], 'post' ) ) {
			return null;
		}

		// Check if the meta field is registered to be shown in REST.
		$meta_keys = WP_Meta_Functions::get_registered_meta_keys( 'post', $block_instance->context['postType'] );
		// Add fields registered for all subtypes.
		$meta_keys = array_merge( $meta_keys, WP_Meta_Functions::get_registered_meta_keys( 'post', '' ) );
		if ( empty( $meta_keys[ $source_args['key'] ]['show_in_rest'] ) ) {
			return null;
		}

		return WP_Post_Functions::get_post_meta( $post_id, $source_args['key'], true );
	}

	/** @see _register_block_bindings_post_meta_source() */
	public static function _register_block_bindings_post_meta_source() {
		WP_Block_Bindings_Functions::register_block_bindings_source(
			'core/post-meta',
			array(
				'label'              => _x( 'Post Meta', 'block bindings source' ),
				'get_value_callback' => '_block_bindings_post_meta_get_value',
				'uses_context'       => array( 'postId', 'postType' ),
			)
		);
	}
}
