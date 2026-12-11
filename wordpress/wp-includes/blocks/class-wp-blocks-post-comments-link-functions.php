<?php
/**
 * Implements functions declared in post-comments-link.php.
 *
 * @package WordPress
 */

class WP_Blocks_Post_Comments_Link_Functions {
	/** @see render_block_core_post_comments_link() */
	public static function render_block_core_post_comments_link( $attributes, $content, $block ) {
		if (
			! isset( $block->context['postId'] ) ||
			isset( $block->context['postId'] ) &&
			! WP_Comment_Template_Functions::comments_open( $block->context['postId'] )
		) {
			return '';
		}

		$classes = array();
		if ( isset( $attributes['textAlign'] ) ) {
			$classes[] = 'has-text-align-' . $attributes['textAlign'];
		}
		if ( isset( $attributes['style']['elements']['link']['color']['text'] ) ) {
			$classes[] = 'has-link-color';
		}
		$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => implode( ' ', $classes ) ) );
		$comments_number    = (int) WP_Comment_Template_Functions::get_comments_number( $block->context['postId'] );
		$comments_link      = WP_Comment_Template_Functions::get_comments_link( $block->context['postId'] );
		$post_title         = WP_Post_Template_Functions::get_the_title( $block->context['postId'] );
		$comment_html       = '';

		if ( 0 === $comments_number ) {
			$comment_html = sprintf(
				/* translators: %s post title */
				__( 'No comments<span class="screen-reader-text"> on %s</span>' ),
				$post_title
			);
		} else {
			$comment_html = sprintf(
				/* translators: 1: Number of comments, 2: post title */
				_n(
					'%1$s comment<span class="screen-reader-text"> on %2$s</span>',
					'%1$s comments<span class="screen-reader-text"> on %2$s</span>',
					$comments_number
				),
				WP_Formatting_Functions::esc_html( WP_Functions_Functions::number_format_i18n( $comments_number ) ),
				$post_title
			);
		}

		return '<div ' . $wrapper_attributes . '><a href=' . WP_Formatting_Functions::esc_url( $comments_link ) . '>' . $comment_html . '</a></div>';
	}

	/** @see register_block_core_post_comments_link() */
	public static function register_block_core_post_comments_link() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/post-comments-link',
			array(
				'render_callback' => 'render_block_core_post_comments_link',
			)
		);
	}
}
