<?php
/**
 * Server-side rendering of the `core/site-title` block.
 *
 * @package WordPress
 */

/**
 * Renders the `core/site-title` block on the server.
 *
 * @since 5.8.0
 *
 * @param array $attributes The block attributes.
 *
 * @return string The render.
 */
function render_block_core_site_title( $attributes ) {
	return WP_Blocks_Site_Title_Functions::render_block_core_site_title( $attributes );
}

/**
 * Registers the `core/site-title` block on the server.
 *
 * @since 5.8.0
 */
function register_block_core_site_title() {
	return WP_Blocks_Site_Title_Functions::register_block_core_site_title();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_site_title' );
