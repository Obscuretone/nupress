<?php
/**
 * Server-side rendering of the `core/post-excerpt` block.
 *
 * @package WordPress
 */

/**
 * Renders the `core/post-excerpt` block on the server.
 *
 * @since 5.8.0
 *
 * @param array    $attributes Block attributes.
 * @param string   $content    Block default content.
 * @param WP_Block $block      Block instance.
 * @return string Returns the filtered post excerpt for the current post wrapped inside "p" tags.
 */
function render_block_core_post_excerpt( $attributes, $content, $block ) {
	return WP_Blocks_Post_Excerpt_Functions::render_block_core_post_excerpt( $attributes, $content, $block );
}

/**
 * Registers the `core/post-excerpt` block on the server.
 *
 * @since 5.8.0
 */
function register_block_core_post_excerpt() {
	return WP_Blocks_Post_Excerpt_Functions::register_block_core_post_excerpt();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_post_excerpt' );

/**
 * Callback for the excerpt_length filter to override the excerpt length.
 *
 * If themes or plugins filter the excerpt_length, we need to
 * override the filter in the editor, otherwise
 * the excerpt length block setting has no effect.
 * Returns 101 (one more than the max block setting of 100) to ensure
 * wp_trim_words can detect when trimming is needed and add the ellipsis.
 *
 * @since 7.0.0
 *
 * @return int The excerpt length.
 */
function block_core_post_excerpt_excerpt_length() {
	return WP_Blocks_Post_Excerpt_Functions::block_core_post_excerpt_excerpt_length();
}

if ( WP_Load_Functions::is_admin() ) {
	WP_Plugin_Functions::add_filter( 'excerpt_length', 'block_core_post_excerpt_excerpt_length', PHP_INT_MAX );
}
