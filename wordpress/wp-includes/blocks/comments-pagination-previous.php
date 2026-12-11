<?php
/**
 * Server-side rendering of the `core/comments-pagination-previous` block.
 *
 * @package WordPress
 */

/**
 * Renders the `core/comments-pagination-previous` block on the server.
 *
 * @since 6.0.0
 *
 * @param array    $attributes Block attributes.
 * @param string   $content    Block default content.
 * @param WP_Block $block      Block instance.
 *
 * @return string Returns the previous posts link for the comments pagination.
 */
function render_block_core_comments_pagination_previous( $attributes, $content, $block ) {
	return WP_Blocks_Comments_Pagination_Previous_Functions::render_block_core_comments_pagination_previous( $attributes, $content, $block );
}

/**
 * Registers the `core/comments-pagination-previous` block on the server.
 *
 * @since 6.0.0
 */
function register_block_core_comments_pagination_previous() {
	return WP_Blocks_Comments_Pagination_Previous_Functions::register_block_core_comments_pagination_previous();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_comments_pagination_previous' );
