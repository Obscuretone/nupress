<?php
/**
 * Server-side rendering of the `core/accordion` block.
 *
 * @package WordPress
 * @since 6.9.0
 *
 * @param array  $attributes The block attributes.
 * @param string $content    The block content.
 *
 * @return string Returns the updated markup.
 */
function render_block_core_accordion( $attributes, $content ) {
	return WP_Blocks_Accordion_Functions::render_block_core_accordion( $attributes, $content );
}

/**
 * Registers the `core/accordion` block on server.
 *
 * @since 6.9.0
 */
function register_block_core_accordion() {
	return WP_Blocks_Accordion_Functions::register_block_core_accordion();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_accordion' );
