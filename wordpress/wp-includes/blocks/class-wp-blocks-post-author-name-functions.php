<?php
/**
 * Implements functions declared in post-author-name.php.
 *
 * @package WordPress
 */

class WP_Blocks_Post_Author_Name_Functions {
	/** @see render_block_core_post_author_name() */
	public static function render_block_core_post_author_name( $attributes, $content, $block ) {
		if ( isset( $block->context['postId'] ) ) {
			$author_id = WP_Post_Functions::get_post_field( 'post_author', $block->context['postId'] );
		} else {
			$author_id = WP_Query_Functions::get_query_var( 'author' );
		}

		if ( empty( $author_id ) ) {
			return '';
		}

		if ( isset( $block->context['postType'] ) && ! WP_Post_Functions::post_type_supports( $block->context['postType'], 'author' ) ) {
			return '';
		}

		$author_name = WP_Author_Template_Functions::get_the_author_meta( 'display_name', $author_id );
		if ( isset( $attributes['isLink'] ) && $attributes['isLink'] ) {
			$author_name = sprintf( '<a href="%1$s" target="%2$s" class="wp-block-post-author-name__link">%3$s</a>', WP_Formatting_Functions::esc_url( WP_Author_Template_Functions::get_author_posts_url( $author_id ) ), WP_Formatting_Functions::esc_attr( $attributes['linkTarget'] ), $author_name );
		}

		$classes = array();
		if ( isset( $attributes['textAlign'] ) ) {
			$classes[] = 'has-text-align-' . $attributes['textAlign'];
		}
		if ( isset( $attributes['style']['elements']['link']['color']['text'] ) ) {
			$classes[] = 'has-link-color';
		}
		$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => implode( ' ', $classes ) ) );

		return sprintf( '<div %1$s>%2$s</div>', $wrapper_attributes, $author_name );
	}

	/** @see register_block_core_post_author_name() */
	public static function register_block_core_post_author_name() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/post-author-name',
			array(
				'render_callback' => 'render_block_core_post_author_name',
			)
		);
	}
}
