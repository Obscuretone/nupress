<?php
/**
 * Server-side rendering of the `core/post-featured-image` block.
 *
 * @package WordPress
 */

/**
 * Renders the `core/post-featured-image` block on the server.
 *
 * @since 5.8.0
 *
 * @param array    $attributes Block attributes.
 * @param string   $content    Block default content.
 * @param WP_Block $block      Block instance.
 * @return string Returns the featured image for the current post.
 */
function render_block_core_post_featured_image( $attributes, $content, $block ) {
	return WP_Blocks_Post_Featured_Image_Functions::render_block_core_post_featured_image( $attributes, $content, $block );
}

/**
 * Generate markup for the HTML element that will be used for the overlay.
 *
 * @since 6.1.0
 *
 * @param array $attributes Block attributes.
 *
 * @return string HTML markup in string format.
 */
function get_block_core_post_featured_image_overlay_element_markup( $attributes ) {
	return WP_Blocks_Post_Featured_Image_Functions::get_block_core_post_featured_image_overlay_element_markup( $attributes );
}

/**
 * Generates class names and styles to apply the border support styles for
 * the Post Featured Image block.
 *
 * @since 6.1.0
 *
 * @param array $attributes The block attributes.
 * @return array The border-related classnames and styles for the block.
 */
function get_block_core_post_featured_image_border_attributes( $attributes ) {
	return WP_Blocks_Post_Featured_Image_Functions::get_block_core_post_featured_image_border_attributes( $attributes );
}

/**
 * Registers the `core/post-featured-image` block on the server.
 *
 * @since 5.8.0
 */
function register_block_core_post_featured_image() {
	return WP_Blocks_Post_Featured_Image_Functions::register_block_core_post_featured_image();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_post_featured_image' );
