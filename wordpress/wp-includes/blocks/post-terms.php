<?php
/**
 * Server-side rendering of the `core/post-terms` block.
 *
 * @package WordPress
 */

/**
 * Renders the `core/post-terms` block on the server.
 *
 * @since 5.8.0
 *
 * @param array    $attributes Block attributes.
 * @param string   $content    Block default content.
 * @param WP_Block $block      Block instance.
 * @return string Returns the filtered post terms for the current post wrapped inside "a" tags.
 */
function render_block_core_post_terms( $attributes, $content, $block ) {
	return WP_Blocks_Post_Terms_Functions::render_block_core_post_terms( $attributes, $content, $block );
}

/**
 * Returns the available variations for the `core/post-terms` block.
 *
 * @since 6.5.0
 *
 * @return array The available variations for the block.
 */
function block_core_post_terms_build_variations() {
	return WP_Blocks_Post_Terms_Functions::block_core_post_terms_build_variations();
}

/**
 * Registers the `core/post-terms` block on the server.
 *
 * @since 5.8.0
 */
function register_block_core_post_terms() {
	return WP_Blocks_Post_Terms_Functions::register_block_core_post_terms();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_post_terms' );
