<?php
/**
 * Server-side rendering of the `core/comment-date` block.
 *
 * @package WordPress
 */

/**
 * Renders the `core/comment-date` block on the server.
 *
 * @since 6.0.0
 *
 * @param array    $attributes Block attributes.
 * @param string   $content    Block default content.
 * @param WP_Block $block      Block instance.
 * @return string Return the post comment's date.
 */
function render_block_core_comment_date( $attributes, $content, $block ) {
	return WP_Blocks_Comment_Date_Functions::render_block_core_comment_date( $attributes, $content, $block );
}

/**
 * Registers the `core/comment-date` block on the server.
 *
 * @since 6.0.0
 */
function register_block_core_comment_date() {
	return WP_Blocks_Comment_Date_Functions::register_block_core_comment_date();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_comment_date' );
