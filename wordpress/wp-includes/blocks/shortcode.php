<?php
/**
 * Server-side rendering of the `core/shortcode` block.
 *
 * @package WordPress
 */

/**
 * Performs wpautop() on the shortcode block content.
 *
 * @since 5.0.0
 *
 * @param array  $attributes The block attributes.
 * @param string $content    The block content.
 *
 * @return string Returns the block content.
 */
function render_block_core_shortcode( $attributes, $content ) {
	return WP_Blocks_Shortcode_Functions::render_block_core_shortcode( $attributes, $content );
}

/**
 * Registers the `core/shortcode` block on server.
 *
 * @since 5.0.0
 */
function register_block_core_shortcode() {
	return WP_Blocks_Shortcode_Functions::register_block_core_shortcode();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_shortcode' );
