<?php
/**
 * Server-side rendering of the `core/comments-title` block.
 *
 * @package WordPress
 */

/**
 * Renders the `core/comments-title` block on the server.
 *
 * @since 6.0.0
 *
 * @param array $attributes Block attributes.
 *
 * @return string Return the post comments title.
 */
function render_block_core_comments_title( $attributes ) {
	return WP_Blocks_Comments_Title_Functions::render_block_core_comments_title( $attributes );
}

/**
 * Registers the `core/comments-title` block on the server.
 *
 * @since 6.0.0
 */
function register_block_core_comments_title() {
	return WP_Blocks_Comments_Title_Functions::register_block_core_comments_title();
}

WP_Plugin_Functions::add_action( 'init', 'register_block_core_comments_title' );
