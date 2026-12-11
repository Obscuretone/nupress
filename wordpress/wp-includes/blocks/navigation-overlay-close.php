<?php
/**
 * Server-side registering of the `core/navigation-overlay-close` block.
 *
 * @package WordPress
 */

/**
 * Renders the `core/navigation-overlay-close` block on server.
 *
 * @since 7.0.0
 *
 * @param array $attributes The block attributes.
 *
 * @return string Returns the block content.
 */
function render_block_core_navigation_overlay_close( $attributes ) {
	return WP_Blocks_Navigation_Overlay_Close_Functions::render_block_core_navigation_overlay_close( $attributes );
}

/**
 * Registers the navigation overlay close block.
 *
 * @since 7.0.0
 */
function register_block_core_navigation_overlay_close() {
	return WP_Blocks_Navigation_Overlay_Close_Functions::register_block_core_navigation_overlay_close();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_navigation_overlay_close' );
