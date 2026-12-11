<?php
/**
 * Server-side rendering of the `core/post-author-biography` block.
 *
 * @package WordPress
 */

/**
 * Renders the `core/post-author-biography` block on the server.
 *
 * @since 6.0.0
 *
 * @param array    $attributes Block attributes.
 * @param string   $content    Block default content.
 * @param WP_Block $block      Block instance.
 * @return string Returns the rendered post author biography block.
 */
function render_block_core_post_author_biography( $attributes, $content, $block ) {
	return WP_Blocks_Post_Author_Biography_Functions::render_block_core_post_author_biography( $attributes, $content, $block );
}

/**
 * Registers the `core/post-author-biography` block on the server.
 *
 * @since 6.0.0
 */
function register_block_core_post_author_biography() {
	return WP_Blocks_Post_Author_Biography_Functions::register_block_core_post_author_biography();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_post_author_biography' );
