<?php
/**
 * Server-side rendering of the `core/term-count` block.
 *
 * @package WordPress
 */

/**
 * Renders the `core/term-count` block on the server.
 *
 * @since 6.9.0
 *
 * @param array    $attributes Block attributes.
 * @param string   $content    Block default content.
 * @param WP_Block $block      Block instance.
 *
 * @return string Returns the count of the current taxonomy term wrapped inside a heading tag.
 */
function render_block_core_term_count( $attributes, $content, $block ) {
	return WP_Blocks_Term_Count_Functions::render_block_core_term_count( $attributes, $content, $block );
}

/**
 * Registers the `core/term-count` block on the server.
 *
 * @since 6.9.0
 */
function register_block_core_term_count() {
	return WP_Blocks_Term_Count_Functions::register_block_core_term_count();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_term_count' );
