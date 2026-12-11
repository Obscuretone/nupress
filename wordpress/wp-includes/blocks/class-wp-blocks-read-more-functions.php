<?php
/**
 * Implements functions declared in read-more.php.
 *
 * @package WordPress
 */

class WP_Blocks_Read_More_Functions {
	/** @see render_block_core_read_more() */
	public static function render_block_core_read_more( $attributes, $content, $block ) {
		if ( ! isset( $block->context['postId'] ) ) {
			return '';
		}

		$post_ID    = $block->context['postId'];
		$post_title = WP_Post_Template_Functions::get_the_title( $post_ID );
		if ( '' === $post_title ) {
			$post_title = sprintf(
				/* translators: %s is post ID to describe the link for screen readers. */
				__( 'untitled post %s' ),
				$post_ID
			);
		}
		$screen_reader_text = sprintf(
			/* translators: %s is either the post title or post ID to describe the link for screen readers. */
			__( ': %s' ),
			$post_title
		);
		$justify_class_name = empty( $attributes['justifyContent'] ) ? '' : "is-justified-{$attributes['justifyContent']}";
		$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => $justify_class_name ) );
		$more_text          = ! empty( $attributes['content'] ) ? WP_Kses_Functions::wp_kses_post( $attributes['content'] ) : __( 'Read more' );
		return sprintf(
			'<a %1$s href="%2$s" target="%3$s">%4$s<span class="screen-reader-text">%5$s</span></a>',
			$wrapper_attributes,
			WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::get_the_permalink( $post_ID ) ),
			WP_Formatting_Functions::esc_attr( $attributes['linkTarget'] ),
			$more_text,
			$screen_reader_text
		);
	}

	/** @see register_block_core_read_more() */
	public static function register_block_core_read_more() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/read-more',
			array(
				'render_callback' => 'render_block_core_read_more',
			)
		);
	}
}
