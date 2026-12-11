<?php
/**
 * Server-side rendering of the `core/comment-author-name` block.
 *
 * @package WordPress
 */

/**
 * Renders the `core/comment-author-name` block on the server.
 *
 * @since 6.0.0
 *
 * @param array    $attributes Block attributes.
 * @param string   $content    Block default content.
 * @param WP_Block $block      Block instance.
 * @return string Return the post comment's author.
 */
function render_block_core_comment_author_name( $attributes, $content, $block ) {
	return WP_Blocks_Comment_Author_Name_Functions::render_block_core_comment_author_name( $attributes, $content, $block );
}

/**
 * Registers the `core/comment-author-name` block on the server.
 *
 * @since 6.0.0
 */
function register_block_core_comment_author_name() {
	return WP_Blocks_Comment_Author_Name_Functions::register_block_core_comment_author_name();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_comment_author_name' );
