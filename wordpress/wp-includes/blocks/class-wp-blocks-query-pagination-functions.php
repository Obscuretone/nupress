<?php
/**
 * Implements functions declared in query-pagination.php.
 *
 * @package WordPress
 */

class WP_Blocks_Query_Pagination_Functions {
	/** @see render_block_core_query_pagination() */
	public static function render_block_core_query_pagination( $attributes, $content ) {
		if ( empty( trim( $content ) ) ) {
			return '';
		}

		$classes            = ( isset( $attributes['style']['elements']['link']['color']['text'] ) ) ? 'has-link-color' : '';
		$wrapper_attributes = get_block_wrapper_attributes(
			array(
				'aria-label' => __( 'Pagination' ),
				'class'      => $classes,
			)
		);

		return sprintf(
			'<nav %1$s>%2$s</nav>',
			$wrapper_attributes,
			$content
		);
	}

	/** @see register_block_core_query_pagination() */
	public static function register_block_core_query_pagination() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/query-pagination',
			array(
				'render_callback' => 'render_block_core_query_pagination',
			)
		);
	}
}
