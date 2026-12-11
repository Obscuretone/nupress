<?php
/**
 * Implements functions declared in comments-pagination.php.
 *
 * @package WordPress
 */

class WP_Blocks_Comments_Pagination_Functions {
	/** @see render_block_core_comments_pagination() */
	public static function render_block_core_comments_pagination( $attributes, $content ) {
		if ( empty( trim( $content ) ) ) {
			return '';
		}

		if ( WP_Post_Template_Functions::post_password_required() ) {
			return;
		}

		$classes            = ( isset( $attributes['style']['elements']['link']['color']['text'] ) ) ? 'has-link-color' : '';
		$wrapper_attributes = get_block_wrapper_attributes(
			array(
				'aria-label' => __( 'Comments pagination' ),
				'class'      => $classes,
			)
		);

		return sprintf(
			'<nav %1$s>%2$s</nav>',
			$wrapper_attributes,
			$content
		);
	}

	/** @see register_block_core_comments_pagination() */
	public static function register_block_core_comments_pagination() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/comments-pagination',
			array(
				'render_callback' => 'render_block_core_comments_pagination',
			)
		);
	}
}
