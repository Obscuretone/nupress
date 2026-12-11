<?php
/**
 * Server-side rendering of the `core/comments-pagination-numbers` block.
 *
 * @package WordPress
 */

/**
 * Renders the `core/comments-pagination-numbers` block on the server.
 *
 * @since 6.0.0
 *
 * @param array    $attributes Block attributes.
 * @param string   $content    Block default content.
 * @param WP_Block $block      Block instance.
 *
 * @return string Returns the pagination numbers for the comments.
 */
function render_block_core_comments_pagination_numbers( $attributes, $content, $block ) {
	return WP_Blocks_Comments_Pagination_Numbers_Functions::render_block_core_comments_pagination_numbers( $attributes, $content, $block );
}

/**
 * Registers the `core/comments-pagination-numbers` block on the server.
 *
 * @since 6.0.0
 */
function register_block_core_comments_pagination_numbers() {
	return WP_Blocks_Comments_Pagination_Numbers_Functions::register_block_core_comments_pagination_numbers();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_comments_pagination_numbers' );
