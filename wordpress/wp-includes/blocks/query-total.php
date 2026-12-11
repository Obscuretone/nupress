<?php
/**
 * Server-side rendering of the `core/query-total` block.
 *
 * @package WordPress
 */

/**
 * Renders the `query-total` block on the server.
 *
 * @since 6.8.0
 *
 * @global WP_Query $wp_query WordPress Query object.
 *
 * @param array    $attributes Block attributes.
 * @param string   $content    Block default content.
 * @param WP_Block $block      Block instance.
 *
 * @return string The rendered block content.
 */
function render_block_core_query_total( $attributes, $content, $block ) {
	global $wp_query;

	return WP_Blocks_Query_Total_Functions::render_block_core_query_total( $wp_query, $_GET, $attributes, $content, $block );
}

/**
 * Registers the `query-total` block.
 *
 * @since 6.8.0
 */
function register_block_core_query_total() {
	return WP_Blocks_Query_Total_Functions::register_block_core_query_total();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_query_total' );
