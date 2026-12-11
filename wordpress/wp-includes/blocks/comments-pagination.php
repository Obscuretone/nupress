<?php
/**
 * Server-side rendering of the `core/comments-pagination` block.
 *
 * @package WordPress
 */

/**
 * Renders the `core/comments-pagination` block on the server.
 *
 * @since 6.0.0
 *
 * @param array  $attributes Block attributes.
 * @param string $content    Block default content.
 *
 * @return string Returns the wrapper for the Comments pagination.
 */
function render_block_core_comments_pagination( $attributes, $content ) {
	return WP_Blocks_Comments_Pagination_Functions::render_block_core_comments_pagination( $attributes, $content );
}

/**
 * Registers the `core/comments-pagination` block on the server.
 *
 * @since 6.0.0
 */
function register_block_core_comments_pagination() {
	return WP_Blocks_Comments_Pagination_Functions::register_block_core_comments_pagination();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_comments_pagination' );
