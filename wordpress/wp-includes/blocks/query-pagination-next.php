<?php
/**
 * Server-side rendering of the `core/query-pagination-next` block.
 *
 * @package WordPress
 */

/**
 * Renders the `core/query-pagination-next` block on the server.
 *
 * @since 5.8.0
 *
 * @global WP_Query $wp_query WordPress Query object.
 *
 * @param array    $attributes Block attributes.
 * @param string   $content    Block default content.
 * @param WP_Block $block      Block instance.
 *
 * @return string Returns the next posts link for the query pagination.
 */
function render_block_core_query_pagination_next( $attributes, $content, $block ) {
	global $wp_query;

	return WP_Blocks_Query_Pagination_Next_Functions::render_block_core_query_pagination_next( $wp_query, $_GET, $attributes, $content, $block );
}

/**
 * Registers the `core/query-pagination-next` block on the server.
 *
 * @since 5.8.0
 */
function register_block_core_query_pagination_next() {
	return WP_Blocks_Query_Pagination_Next_Functions::register_block_core_query_pagination_next();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_query_pagination_next' );
