<?php
/**
 * Server-side rendering of the `core/comment-reply-link` block.
 *
 * @package WordPress
 */

/**
 * Renders the `core/comment-reply-link` block on the server.
 *
 * @since 6.0.0
 *
 * @param array    $attributes Block attributes.
 * @param string   $content    Block default content.
 * @param WP_Block $block      Block instance.
 * @return string Return the post comment's reply link.
 */
function render_block_core_comment_reply_link( $attributes, $content, $block ) {
	return WP_Blocks_Comment_Reply_Link_Functions::render_block_core_comment_reply_link( $attributes, $content, $block );
}

/**
 * Registers the `core/comment-reply-link` block on the server.
 *
 * @since 6.0.0
 */
function register_block_core_comment_reply_link() {
	return WP_Blocks_Comment_Reply_Link_Functions::register_block_core_comment_reply_link();
}

WP_Plugin_Functions::add_action( 'init', 'register_block_core_comment_reply_link' );
