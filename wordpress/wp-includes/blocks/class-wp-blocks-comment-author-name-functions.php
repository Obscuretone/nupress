<?php
/**
 * Implements functions declared in comment-author-name.php.
 *
 * @package WordPress
 */

class WP_Blocks_Comment_Author_Name_Functions {
	/** @see render_block_core_comment_author_name() */
	public static function render_block_core_comment_author_name( $attributes, $content, $block ) {
		if ( ! isset( $block->context['commentId'] ) ) {
			return '';
		}

		$comment            = WP_Comment_Functions::get_comment( $block->context['commentId'] );
		$commenter          = WP_Comment_Functions::wp_get_current_commenter();
		$show_pending_links = isset( $commenter['comment_author'] ) && $commenter['comment_author'];
		if ( empty( $comment ) ) {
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
		$comment_author     = WP_Comment_Template_Functions::get_comment_author( $comment );
		$link               = WP_Comment_Template_Functions::get_comment_author_url( $comment );

		if ( ! empty( $link ) && ! empty( $attributes['isLink'] ) && ! empty( $attributes['linkTarget'] ) ) {
			$comment_author = sprintf( '<a rel="external nofollow ugc" href="%1$s" target="%2$s" >%3$s</a>', WP_Formatting_Functions::esc_url( $link ), WP_Formatting_Functions::esc_attr( $attributes['linkTarget'] ), $comment_author );
		}
		if ( '0' === $comment->comment_approved && ! $show_pending_links ) {
			$comment_author = WP_Kses_Functions::wp_kses( $comment_author, array() );
		}

		return sprintf(
			'<div %1$s>%2$s</div>',
			$wrapper_attributes,
			$comment_author
		);
	}

	/** @see register_block_core_comment_author_name() */
	public static function register_block_core_comment_author_name() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/comment-author-name',
			array(
				'render_callback' => 'render_block_core_comment_author_name',
			)
		);
	}
}
