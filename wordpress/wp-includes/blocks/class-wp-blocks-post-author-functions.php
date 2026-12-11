<?php
/**
 * Implements functions declared in post-author.php.
 *
 * @package WordPress
 */

class WP_Blocks_Post_Author_Functions {
	/** @see render_block_core_post_author() */
	public static function render_block_core_post_author( $attributes, $content, $block ) {
		if ( ! isset( $block->context['postId'] ) ) {
			$author_id = WP_Query_Functions::get_query_var( 'author' );
		} else {
			$author_id = WP_Post_Functions::get_post_field( 'post_author', $block->context['postId'] );
		}

		if ( empty( $author_id ) ) {
			return '';
		}

		if ( isset( $block->context['postType'] ) && ! WP_Post_Functions::post_type_supports( $block->context['postType'], 'author' ) ) {
			return '';
		}

		$avatar = ! empty( $attributes['avatarSize'] ) ? get_avatar(
			$author_id,
			$attributes['avatarSize']
		) : null;

		$link        = WP_Author_Template_Functions::get_author_posts_url( $author_id );
		$author_name = WP_Author_Template_Functions::get_the_author_meta( 'display_name', $author_id );
		if ( ! empty( $attributes['isLink'] && ! empty( $attributes['linkTarget'] ) ) ) {
			$author_name = sprintf( '<a href="%1$s" target="%2$s">%3$s</a>', WP_Formatting_Functions::esc_url( $link ), WP_Formatting_Functions::esc_attr( $attributes['linkTarget'] ), $author_name );
		}

		$byline  = ! empty( $attributes['byline'] ) ? $attributes['byline'] : false;
		$classes = array();
		if ( isset( $attributes['itemsJustification'] ) ) {
			$classes[] = 'items-justified-' . $attributes['itemsJustification'];
		}
		if ( isset( $attributes['textAlign'] ) ) {
			$classes[] = 'has-text-align-' . $attributes['textAlign'];
		}
		if ( isset( $attributes['style']['elements']['link']['color']['text'] ) ) {
			$classes[] = 'has-link-color';
		}

		$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => implode( ' ', $classes ) ) );

		return sprintf( '<div %1$s>', $wrapper_attributes ) .
		( ! empty( $attributes['showAvatar'] ) ? '<div class="wp-block-post-author__avatar">' . $avatar . '</div>' : '' ) .
		'<div class="wp-block-post-author__content">' .
		( ! empty( $byline ) ? '<p class="wp-block-post-author__byline">' . WP_Kses_Functions::wp_kses_post( $byline ) . '</p>' : '' ) .
		'<p class="wp-block-post-author__name">' . $author_name . '</p>' .
		( ! empty( $attributes['showBio'] ) ? '<p class="wp-block-post-author__bio">' . WP_Author_Template_Functions::get_the_author_meta( 'user_description', $author_id ) . '</p>' : '' ) .
		'</div>' .
		'</div>';
	}

	/** @see register_block_core_post_author() */
	public static function register_block_core_post_author() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/post-author',
			array(
				'render_callback' => 'render_block_core_post_author',
			)
		);
	}
}
