<?php
/**
 * Server-side rendering of the `core/button` block.
 *
 * @package WordPress
 */

/**
 * Renders the `core/button` block on the server,
 *
 * @since 6.6.0
 *
 * @param array  $attributes The block attributes.
 * @param string $content    The block content.
 *
 * @return string The block content.
 */
function render_block_core_button( $attributes, $content ) {
	return WP_Blocks_Button_Functions::render_block_core_button( $attributes, $content );
}

/**
 * Registers the `core/button` block on server.
 *
 * @since 6.6.0
 */
function register_block_core_button() {
	return WP_Blocks_Button_Functions::register_block_core_button();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_button' );
