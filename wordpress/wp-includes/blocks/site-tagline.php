<?php
/**
 * Server-side rendering of the `core/site-tagline` block.
 *
 * @package WordPress
 */

/**
 * Renders the `core/site-tagline` block on the server.
 *
 * @since 5.8.0
 *
 * @param array $attributes The block attributes.
 *
 * @return string The render.
 */
function render_block_core_site_tagline( $attributes ) {
	return WP_Blocks_Site_Tagline_Functions::render_block_core_site_tagline( $attributes );
}

/**
 * Registers the `core/site-tagline` block on the server.
 *
 * @since 5.8.0
 */
function register_block_core_site_tagline() {
	return WP_Blocks_Site_Tagline_Functions::register_block_core_site_tagline();
}

WP_Plugin_Functions::add_action( 'init', 'register_block_core_site_tagline' );
