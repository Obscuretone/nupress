<?php
/**
 * Implements functions declared in comment-edit-link.php.
 *
 * @package WordPress
 */

class WP_Blocks_Comment_Edit_Link_Functions {
	/** @see render_block_core_comment_edit_link() */
	public static function render_block_core_comment_edit_link( $attributes, $content, $block ) {
		if ( ! isset( $block->context['commentId'] ) || ! WP_Capabilities_Functions::current_user_can( 'edit_comment', $block->context['commentId'] ) ) {
			return '';
		}

		$edit_comment_link = WP_Link_Template_Functions::get_edit_comment_link( $block->context['commentId'] );

		$link_atts = '';

		if ( ! empty( $attributes['linkTarget'] ) ) {
			$link_atts .= sprintf( 'target="%s"', WP_Formatting_Functions::esc_attr( $attributes['linkTarget'] ) );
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
			'<div %1$s><a href="%2$s" %3$s>%4$s</a></div>',
			$wrapper_attributes,
			WP_Formatting_Functions::esc_url( $edit_comment_link ),
			$link_atts,
			esc_html__( 'Edit' )
		);
	}

	/** @see register_block_core_comment_edit_link() */
	public static function register_block_core_comment_edit_link() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/comment-edit-link',
			array(
				'render_callback' => 'render_block_core_comment_edit_link',
			)
		);
	}
}
