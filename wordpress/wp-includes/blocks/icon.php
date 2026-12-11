<?php
/**
 * Server-side rendering of the `core/icon` block.
 *
 * @package WordPress
 */

/**
 * Renders the `core/icon` block on server.
 *
 * @since 7.0.0
 *
 * @param array $attributes The block attributes.
 *
 * @return string Returns the Icon.
 */
function render_block_core_icon( $attributes ) {
	return WP_Blocks_Icon_Functions::render_block_core_icon( $attributes );
}


/**
 * Registers the `core/icon` block on server.
 *
 * @since 7.0.0
 */
function register_block_core_icon() {
	return WP_Blocks_Icon_Functions::register_block_core_icon();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_icon' );
