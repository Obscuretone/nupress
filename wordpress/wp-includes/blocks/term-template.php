<?php
/**
 * Server-side rendering of the `core/term-template` block.
 *
 * @package WordPress
 */

/**
 * Renders the `core/term-template` block on the server.
 *
 * @since 6.9.0
 *
 * @param array    $attributes Block attributes.
 * @param string   $content    Block default content.
 * @param WP_Block $block      Block instance.
 *
 * @return string Returns the output of the term template.
 */
function render_block_core_term_template( $attributes, $content, $block ) {
	return WP_Blocks_Term_Template_Functions::render_block_core_term_template( $attributes, $content, $block );
}

/**
 * Registers the `core/term-template` block on the server.
 *
 * @since 6.9.0
 */
function register_block_core_term_template() {
	return WP_Blocks_Term_Template_Functions::register_block_core_term_template();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_term_template' );
