<?php
/**
 * Server-side rendering of the `core/post-content` block.
 *
 * @package WordPress
 */

/**
 * Renders the `core/post-content` block on the server.
 *
 * @since 5.8.0
 *
 * @param array    $attributes Block attributes.
 * @param string   $content    Block default content.
 * @param WP_Block $block      Block instance.
 * @return string Returns the filtered post content of the current post.
 */
function render_block_core_post_content( $attributes, $content, $block ) {
	return WP_Blocks_Post_Content_Functions::render_block_core_post_content( $attributes, $content, $block );
}

/**
 * Registers the `core/post-content` block on the server.
 *
 * @since 5.8.0
 */
function register_block_core_post_content() {
	return WP_Blocks_Post_Content_Functions::register_block_core_post_content();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_post_content' );
