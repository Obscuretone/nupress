<?php
/**
 * Server-side rendering of the `core/query-pagination` block.
 *
 * @package WordPress
 */

/**
 * Renders the `core/query-pagination` block on the server.
 *
 * @since 5.9.0
 *
 * @param array  $attributes Block attributes.
 * @param string $content    Block default content.
 *
 * @return string Returns the wrapper for the Query pagination.
 */
function render_block_core_query_pagination( $attributes, $content ) {
	return WP_Blocks_Query_Pagination_Functions::render_block_core_query_pagination( $attributes, $content );
}

/**
 * Registers the `core/query-pagination` block on the server.
 *
 * @since 5.8.0
 */
function register_block_core_query_pagination() {
	return WP_Blocks_Query_Pagination_Functions::register_block_core_query_pagination();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_query_pagination' );
