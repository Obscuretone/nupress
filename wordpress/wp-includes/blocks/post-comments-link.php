<?php
/**
 * Server-side rendering of the `core/post-comments-link` block.
 *
 * @package WordPress
 */

/**
 * Renders the `core/post-comments-link` block on the server.
 *
 * @since 6.9.0
 *
 * @param array    $attributes Block attributes.
 * @param string   $content    Block default content.
 * @param WP_Block $block      Block instance.
 * @return string Returns the rendered link.
 */
function render_block_core_post_comments_link( $attributes, $content, $block ) {
	return WP_Blocks_Post_Comments_Link_Functions::render_block_core_post_comments_link( $attributes, $content, $block );
}

/**
 * Registers the `core/post-comments-link` block on the server.
 *
 * @since 6.9.0
 */
function register_block_core_post_comments_link() {
	return WP_Blocks_Post_Comments_Link_Functions::register_block_core_post_comments_link();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_post_comments_link' );
