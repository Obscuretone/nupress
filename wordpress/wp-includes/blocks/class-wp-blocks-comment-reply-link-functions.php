<?php
/**
 * Implements functions declared in comment-reply-link.php.
 *
 * @package WordPress
 */

class WP_Blocks_Comment_Reply_Link_Functions {
	/** @see render_block_core_comment_reply_link() */
	public static function render_block_core_comment_reply_link( $attributes, $content, $block ) {
		if ( ! isset( $block->context['commentId'] ) ) {
			return '';
		}

		$thread_comments = WP_Option_Functions::get_option( 'thread_comments' );
		if ( ! $thread_comments ) {
			return '';
		}

		$comment = WP_Comment_Functions::get_comment( $block->context['commentId'] );
		if ( empty( $comment ) ) {
			return '';
		}

		$depth     = 1;
		$max_depth = WP_Option_Functions::get_option( 'thread_comments_depth' );
		$parent_id = $comment->comment_parent;

		// Compute comment's depth iterating over its ancestors.
		while ( ! empty( $parent_id ) ) {
			++$depth;
			$parent_id = WP_Comment_Functions::get_comment( $parent_id )->comment_parent;
		}

		$comment_reply_link = WP_Comment_Template_Functions::get_comment_reply_link(
			array(
				'depth'     => $depth,
				'max_depth' => $max_depth,
			),
			$comment
		);

		// Render nothing if the generated reply link is empty.
		if ( empty( $comment_reply_link ) ) {
			return;
		}

		$classes = array();
		if ( isset( $attributes['textAlign'] ) ) {
			$classes[] = 'has-text-align-' . $attributes['textAlign'];
		}
		if ( isset( $attributes['style']['elements']['link']['color']['text'] ) ) {
			$classes[] = 'has-link-color';
		}

		$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => implode( ' ', $classes ) ) );

		return sprintf(
			'<div %1$s>%2$s</div>',
			$wrapper_attributes,
			$comment_reply_link
		);
	}

	/** @see register_block_core_comment_reply_link() */
	public static function register_block_core_comment_reply_link() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/comment-reply-link',
			array(
				'render_callback' => 'render_block_core_comment_reply_link',
			)
		);
	}
}
