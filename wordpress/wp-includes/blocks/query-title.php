<?php
/**
 * Server-side rendering of the `core/query-title` block.
 *
 * @package WordPress
 */

/**
 * Renders the `core/query-title` block on the server.
 * For now it supports Archive title, Search title, and Post Type Label,
 * using queried object information
 *
 * @since 5.8.0
 *
 * @param array  $attributes Block attributes.
 * @param array  $content    Block content.
 * @param object $block      Block instance.
 *
 * @return string Returns the query title based on the queried object.
 */
function render_block_core_query_title( $attributes, $content, $block ) {
	return WP_Blocks_Query_Title_Functions::render_block_core_query_title( $attributes, $content, $block );
}

/**
 * Registers the `core/query-title` block on the server.
 *
 * @since 5.8.0
 */
function register_block_core_query_title() {
	return WP_Blocks_Query_Title_Functions::register_block_core_query_title();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_query_title' );
