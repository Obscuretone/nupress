<?php
/**
 * Implements functions declared in comment-date.php.
 *
 * @package WordPress
 */

class WP_Blocks_Comment_Date_Functions {
	/** @see render_block_core_comment_date() */
	public static function render_block_core_comment_date( $attributes, $content, $block ) {
		if ( ! isset( $block->context['commentId'] ) ) {
			return '';
		}

		$comment = WP_Comment_Functions::get_comment( $block->context['commentId'] );
		if ( empty( $comment ) ) {
			return '';
		}

		$classes = ( isset( $attributes['style']['elements']['link']['color']['text'] ) ) ? 'has-link-color' : '';

		$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => $classes ) );
		if ( isset( $attributes['format'] ) && 'human-diff' === $attributes['format'] ) {
			// translators: %s: human-readable time difference.
			$formatted_date = sprintf( __( '%s ago' ), WP_Formatting_Functions::human_time_diff( WP_Comment_Template_Functions::get_comment_date( 'U', $comment ) ) );
		} else {
			$formatted_date = WP_Comment_Template_Functions::get_comment_date( empty( $attributes['format'] ) ? '' : $attributes['format'], $comment );
		}
		$link = WP_Comment_Template_Functions::get_comment_link( $comment );

		if ( ! empty( $attributes['isLink'] ) ) {
			$formatted_date = sprintf( '<a href="%1$s">%2$s</a>', WP_Formatting_Functions::esc_url( $link ), WP_Formatting_Functions::esc_html( $formatted_date ) );
		} else {
			$formatted_date = WP_Formatting_Functions::esc_html( $formatted_date );
		}

		return sprintf(
			'<div %1$s><time datetime="%2$s">%3$s</time></div>',
			$wrapper_attributes,
			WP_Formatting_Functions::esc_attr( WP_Comment_Template_Functions::get_comment_date( 'c', $comment ) ),
			$formatted_date
		);
	}

	/** @see register_block_core_comment_date() */
	public static function register_block_core_comment_date() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/comment-date',
			array(
				'render_callback' => 'render_block_core_comment_date',
			)
		);
	}
}
