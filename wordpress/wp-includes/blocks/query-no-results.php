<?php
/**
 * Server-side rendering of the `core/query-no-results` block.
 *
 * @package WordPress
 */

/**
 * Renders the `core/query-no-results` block on the server.
 *
 * @since 6.0.0
 *
 * @global WP_Query $wp_query WordPress Query object.
 *
 * @param array    $attributes Block attributes.
 * @param string   $content    Block default content.
 * @param WP_Block $block      Block instance.
 *
 * @return string Returns the wrapper for the no results block.
 */
function render_block_core_query_no_results( $attributes, $content, $block ) {
	global $wp_query;

	return WP_Blocks_Query_No_Results_Functions::render_block_core_query_no_results( $wp_query, $_GET, $attributes, $content, $block );
}

/**
 * Registers the `core/query-no-results` block on the server.
 *
 * @since 6.0.0
 */
function register_block_core_query_no_results() {
	return WP_Blocks_Query_No_Results_Functions::register_block_core_query_no_results();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_query_no_results' );
