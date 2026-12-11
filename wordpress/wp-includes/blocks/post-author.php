<?php
/**
 * Server-side rendering of the `core/post-author` block.
 *
 * @package WordPress
 */

/**
 * Renders the `core/post-author` block on the server.
 *
 * @since 5.9.0
 *
 * @param array    $attributes Block attributes.
 * @param string   $content    Block default content.
 * @param WP_Block $block      Block instance.
 * @return string Returns the rendered author block.
 */
function render_block_core_post_author( $attributes, $content, $block ) {
	return WP_Blocks_Post_Author_Functions::render_block_core_post_author( $attributes, $content, $block );
}

/**
 * Registers the `core/post-author` block on the server.
 *
 * @since 5.9.0
 */
function register_block_core_post_author() {
	return WP_Blocks_Post_Author_Functions::register_block_core_post_author();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_post_author' );
