<?php
/**
 * Implements functions declared in post-excerpt.php.
 *
 * @package WordPress
 */

class WP_Blocks_Post_Excerpt_Functions {
	/** @see render_block_core_post_excerpt() */
	public static function render_block_core_post_excerpt( $attributes, $content, $block ) {
		if ( ! isset( $block->context['postId'] ) ) {
			return '';
		}

		$more_text           = ! empty( $attributes['moreText'] ) ? '<a class="wp-block-post-excerpt__more-link" href="' . WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::get_the_permalink( $block->context['postId'] ) ) . '">' . WP_Kses_Functions::wp_kses_post( $attributes['moreText'] ) . '</a>' : '';
		$filter_excerpt_more = static function ( $more ) use ( $more_text ) {
			return empty( $more_text ) ? $more : '';
		};
		/**
		 * Some themes might use `excerpt_more` filter to handle the
		 * `more` link displayed after a trimmed excerpt. Since the
		 * block has a `more text` attribute we have to check and
		 * override if needed the return value from this filter.
		 * So if the block's attribute is not empty override the
		 * `excerpt_more` filter and return nothing. This will
		 * result in showing only one `read more` link at a time.
		 *
		 * This hook needs to be applied before the excerpt is retrieved with get_the_excerpt.
		 * Otherwise, the read more link filter from the theme is not removed.
		 */
		WP_Plugin_Functions::add_filter( 'excerpt_more', $filter_excerpt_more );

		/*
		 * The purpose of the excerpt length setting is to limit the length of both
		 * automatically generated and user-created excerpts.
		 * Because the excerpt_length filter only applies to auto generated excerpts,
		 * wp_trim_words is used instead.
		 *
		 * To ensure the block's excerptLength setting works correctly for auto-generated
		 * excerpts, we temporarily override excerpt_length to 101 (the max block setting)
		 * so that wp_trim_excerpt doesn't pre-trim the content before wp_trim_words can
		 * apply the user's desired length.
		 */
		$excerpt_length = $attributes['excerptLength'];
		WP_Plugin_Functions::add_filter( 'excerpt_length', 'block_core_post_excerpt_excerpt_length', PHP_INT_MAX );

		$excerpt = WP_Post_Template_Functions::get_the_excerpt( $block->context['postId'] );

		WP_Plugin_Functions::remove_filter( 'excerpt_length', 'block_core_post_excerpt_excerpt_length', PHP_INT_MAX );

		if ( isset( $excerpt_length ) ) {
			$excerpt = WP_Formatting_Functions::wp_trim_words( $excerpt, $excerpt_length );
		}

		$classes = array();
		if ( isset( $attributes['textAlign'] ) ) {
			$classes[] = 'has-text-align-' . $attributes['textAlign'];
		}
		if ( isset( $attributes['style']['elements']['link']['color']['text'] ) ) {
			$classes[] = 'has-link-color';
		}
		$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => implode( ' ', $classes ) ) );

		$content               = '<p class="wp-block-post-excerpt__excerpt">' . $excerpt;
		$show_more_on_new_line = ! isset( $attributes['showMoreOnNewLine'] ) || $attributes['showMoreOnNewLine'];
		if ( $show_more_on_new_line && ! empty( $more_text ) ) {
			$content .= '</p><p class="wp-block-post-excerpt__more-text">' . $more_text . '</p>';
		} elseif ( empty( $more_text ) ) {
			$content .= '</p>';
		} else {
			$separator = '' === $excerpt ? '' : ' ';
			$content  .= $separator . $more_text . '</p>';
		}
		WP_Plugin_Functions::remove_filter( 'excerpt_more', $filter_excerpt_more );
		return sprintf( '<div %1$s>%2$s</div>', $wrapper_attributes, $content );
	}

	/** @see register_block_core_post_excerpt() */
	public static function register_block_core_post_excerpt() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/post-excerpt',
			array(
				'render_callback' => 'render_block_core_post_excerpt',
			)
		);
	}

	/** @see block_core_post_excerpt_excerpt_length() */
	public static function block_core_post_excerpt_excerpt_length() {
		return 101;
	}
}
