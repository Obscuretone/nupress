<?php
/**
 * Server-side rendering of the `core/comment-edit-link` block.
 *
 * @package WordPress
 */

/**
 * Renders the `core/comment-edit-link` block on the server.
 *
 * @since 6.0.0
 *
 * @param array    $attributes Block attributes.
 * @param string   $content    Block default content.
 * @param WP_Block $block      Block instance.
 *
 * @return string Return the post comment's date.
 */
function render_block_core_comment_edit_link( $attributes, $content, $block ) {
	return WP_Blocks_Comment_Edit_Link_Functions::render_block_core_comment_edit_link( $attributes, $content, $block );
}

/**
 * Registers the `core/comment-edit-link` block on the server.
 *
 * @since 6.0.0
 */
function register_block_core_comment_edit_link() {
	return WP_Blocks_Comment_Edit_Link_Functions::register_block_core_comment_edit_link();
}

WP_Plugin_Functions::add_action( 'init', 'register_block_core_comment_edit_link' );
