<?php
/**
 * Server-side rendering of the `core/read-more` block.
 *
 * @package WordPress
 */

/**
 * Renders the `core/read-more` block on the server.
 *
 * @since 6.0.0
 *
 * @param array    $attributes Block attributes.
 * @param string   $content    Block default content.
 * @param WP_Block $block      Block instance.
 * @return string Returns the post link.
 */
function render_block_core_read_more( $attributes, $content, $block ) {
	return WP_Blocks_Read_More_Functions::render_block_core_read_more( $attributes, $content, $block );
}

/**
 * Registers the `core/read-more` block on the server.
 *
 * @since 6.0.0
 */
function register_block_core_read_more() {
	return WP_Blocks_Read_More_Functions::register_block_core_read_more();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_read_more' );
