<?php
/**
 * Server-side rendering of the `core/query-pagination-previous` block.
 *
 * @package WordPress
 */

/**
 * Renders the `core/query-pagination-previous` block on the server.
 *
 * @since 5.8.0
 *
 * @param array    $attributes Block attributes.
 * @param string   $content    Block default content.
 * @param WP_Block $block      Block instance.
 *
 * @return string Returns the previous posts link for the query.
 */
function render_block_core_query_pagination_previous( $attributes, $content, $block ) {
	return WP_Blocks_Query_Pagination_Previous_Functions::render_block_core_query_pagination_previous( $_GET, $attributes, $content, $block );
}

/**
 * Registers the `core/query-pagination-previous` block on the server.
 *
 * @since 5.8.0
 */
function register_block_core_query_pagination_previous() {
	return WP_Blocks_Query_Pagination_Previous_Functions::register_block_core_query_pagination_previous();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_query_pagination_previous' );
