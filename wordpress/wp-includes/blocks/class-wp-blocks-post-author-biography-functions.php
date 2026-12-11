<?php
/**
 * Implements functions declared in post-author-biography.php.
 *
 * @package WordPress
 */

class WP_Blocks_Post_Author_Biography_Functions {
	/** @see render_block_core_post_author_biography() */
	public static function render_block_core_post_author_biography( $attributes, $content, $block ) {
		if ( isset( $block->context['postId'] ) ) {
			$author_id = WP_Post_Functions::get_post_field( 'post_author', $block->context['postId'] );
		} else {
			$author_id = WP_Query_Functions::get_query_var( 'author' );
		}

		if ( empty( $author_id ) ) {
			return '';
		}

		$author_biography = WP_Author_Template_Functions::get_the_author_meta( 'description', $author_id );
		if ( empty( $author_biography ) ) {
			return '';
		}

		$align_class_name   = empty( $attributes['textAlign'] ) ? '' : "has-text-align-{$attributes['textAlign']}";
		$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => $align_class_name ) );

		return sprintf( '<div %1$s>', $wrapper_attributes ) . $author_biography . '</div>';
	}

	/** @see register_block_core_post_author_biography() */
	public static function register_block_core_post_author_biography() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/post-author-biography',
			array(
				'render_callback' => 'render_block_core_post_author_biography',
			)
		);
	}
}
