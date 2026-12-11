<?php
/**
 * Implements functions declared in post-comments-count.php.
 *
 * @package WordPress
 */

class WP_Blocks_Post_Comments_Count_Functions {
	/** @see render_block_core_post_comments_count() */
	public static function render_block_core_post_comments_count( $attributes, $content, $block ) {
		if ( ! isset( $block->context['postId'] ) ) {
			return '';
		}

		$classes = '';
		if ( isset( $attributes['textAlign'] ) ) {
			$classes .= 'has-text-align-' . $attributes['textAlign'];
		}

		$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => $classes ) );
		return sprintf(
			'<div %1$s>%2$s</div>',
			$wrapper_attributes,
			WP_Comment_Template_Functions::get_comments_number( $block->context['postId'] )
		);
	}

	/** @see register_block_core_post_comments_count() */
	public static function register_block_core_post_comments_count() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/post-comments-count',
			array(
				'render_callback' => 'render_block_core_post_comments_count',
			)
		);
	}
}
