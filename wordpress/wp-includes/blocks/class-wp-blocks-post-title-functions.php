<?php
/**
 * Implements functions declared in post-title.php.
 *
 * @package WordPress
 */

class WP_Blocks_Post_Title_Functions {
	/** @see render_block_core_post_title() */
	public static function render_block_core_post_title( $attributes, $content, $block ) {
		if ( ! isset( $block->context['postId'] ) ) {
			return '';
		}

		/**
		 * The `$post` argument is intentionally omitted so that changes are reflected when previewing a post.
		 * See: https://github.com/WordPress/gutenberg/pull/37622#issuecomment-1000932816.
		 */
		$title = WP_Post_Template_Functions::get_the_title();

		if ( ! $title ) {
			return '';
		}

		$tag_name = 'h2';
		if ( isset( $attributes['level'] ) ) {
			$tag_name = 0 === $attributes['level'] ? 'p' : 'h' . (int) $attributes['level'];
		}

		if ( isset( $attributes['isLink'] ) && $attributes['isLink'] ) {
			$rel   = ! empty( $attributes['rel'] ) ? 'rel="' . WP_Formatting_Functions::esc_attr( $attributes['rel'] ) . '"' : '';
			$title = sprintf( '<a href="%1$s" target="%2$s" %3$s>%4$s</a>', WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::get_the_permalink( $block->context['postId'] ) ), WP_Formatting_Functions::esc_attr( $attributes['linkTarget'] ), $rel, $title );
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
			'<%1$s %2$s>%3$s</%1$s>',
			$tag_name,
			$wrapper_attributes,
			$title
		);
	}

	/** @see register_block_core_post_title() */
	public static function register_block_core_post_title() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/post-title',
			array(
				'render_callback' => 'render_block_core_post_title',
			)
		);
	}
}
