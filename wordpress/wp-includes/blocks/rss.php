<?php
/**
 * Server-side rendering of the `core/rss` block.
 *
 * @package WordPress
 */

/**
 * Renders the `core/rss` block on server.
 *
 * @since 5.2.0
 *
 * @param array $attributes The block attributes.
 *
 * @return string Returns the block content with received rss items.
 */
function render_block_core_rss( $attributes ) {
	return WP_Blocks_Rss_Functions::render_block_core_rss( $attributes );
}

/**
 * Registers the `core/rss` block on server.
 *
 * @since 5.2.0
 */
function register_block_core_rss() {
	return WP_Blocks_Rss_Functions::register_block_core_rss();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_rss' );
