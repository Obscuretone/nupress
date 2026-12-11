<?php
/**
 * Server-side rendering of the `core/term-description` block.
 *
 * @package WordPress
 */

/**
 * Renders the `core/term-description` block on the server.
 *
 * @since 5.9.0
 *
 * @param array    $attributes Block attributes.
 * @param string   $content    Block default content.
 * @param WP_Block $block      Block instance.
 *
 * @return string Returns the description of the current taxonomy term, if available
 */
function render_block_core_term_description( $attributes, $content, $block ) {
	return WP_Blocks_Term_Description_Functions::render_block_core_term_description( $attributes, $content, $block );
}

/**
 * Registers the `core/term-description` block on the server.
 *
 * @since 5.9.0
 */
function register_block_core_term_description() {
	return WP_Blocks_Term_Description_Functions::register_block_core_term_description();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_term_description' );
