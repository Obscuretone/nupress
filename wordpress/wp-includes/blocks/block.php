<?php
/**
 * Server-side rendering of the `core/block` block.
 *
 * @package WordPress
 */

/**
 * Renders the `core/block` block on server.
 *
 * @since 5.0.0
 *
 * @global WP_Embed $wp_embed
 *
 * @param array $attributes The block attributes.
 *
 * @return string Rendered HTML of the referenced block.
 */
function render_block_core_block( $attributes, $content, $block_instance ) {
	global $wp_embed;

	return WP_Blocks_Block_Functions::render_block_core_block( $wp_embed, $attributes, $content, $block_instance );
}

/**
 * Registers the `core/block` block.
 *
 * @since 5.3.0
 */
function register_block_core_block() {
	return WP_Blocks_Block_Functions::register_block_core_block();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_block' );
