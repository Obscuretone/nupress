<?php
/**
 * Server-side rendering of the `core/pattern` block.
 *
 * @package WordPress
 */

/**
 *  Registers the `core/pattern` block on the server.
 *
 * @since 5.9.0
 */
function register_block_core_pattern() {
	return WP_Blocks_Pattern_Functions::register_block_core_pattern();
}

/**
 * Renders the `core/pattern` block on the server.
 *
 * @since 6.3.0 Backwards compatibility: blocks with no `syncStatus` attribute do not receive block wrapper.
 *
 * @global WP_Embed $wp_embed Used to process embedded content within patterns
 *
 * @param array $attributes Block attributes.
 *
 * @return string Returns the output of the pattern.
 */
function render_block_core_pattern( $attributes ) {
	global $wp_embed;

	return WP_Blocks_Pattern_Functions::render_block_core_pattern( $wp_embed, $attributes );
}

WP_Plugin_Functions::add_action( 'init', 'register_block_core_pattern' );
