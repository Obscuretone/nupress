<?php
/**
 * Server-side rendering of the `core/comments-pagination-next` block.
 *
 * @package WordPress
 */

/**
 * Renders the `core/comments-pagination-next` block on the server.
 *
 * @since 6.0.0
 *
 * @param array    $attributes Block attributes.
 * @param string   $content    Block default content.
 * @param WP_Block $block      Block instance.
 *
 * @return string Returns the next comments link for the query pagination.
 */
function render_block_core_comments_pagination_next( $attributes, $content, $block ) {
	return WP_Blocks_Comments_Pagination_Next_Functions::render_block_core_comments_pagination_next( $attributes, $content, $block );
}


/**
 * Registers the `core/comments-pagination-next` block on the server.
 *
 * @since 6.0.0
 */
function register_block_core_comments_pagination_next() {
	return WP_Blocks_Comments_Pagination_Next_Functions::register_block_core_comments_pagination_next();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_comments_pagination_next' );
