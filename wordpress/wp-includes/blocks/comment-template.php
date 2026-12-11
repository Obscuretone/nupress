<?php
/**
 * Server-side rendering of the `core/comment-template` block.
 *
 * @package WordPress
 */

/**
 * Function that recursively renders a list of nested comments.
 *
 * @since 6.3.0 Changed render_block_context priority to `1`.
 *
 * @global int $comment_depth
 *
 * @param WP_Comment[] $comments The array of comments.
 * @param WP_Block     $block    Block instance.
 * @return string
 */
function block_core_comment_template_render_comments( $comments, $block ) {
	global $comment_depth;

	return WP_Blocks_Comment_Template_Functions::block_core_comment_template_render_comments( $comment_depth, $comments, $block );
}

/**
 * Renders the `core/comment-template` block on the server.
 *
 * @since 6.0.0
 *
 * @param array    $attributes Block attributes.
 * @param string   $content    Block default content.
 * @param WP_Block $block      Block instance.
 *
 * @return string Returns the HTML representing the comments using the layout
 * defined by the block's inner blocks.
 */
function render_block_core_comment_template( $attributes, $content, $block ) {
	return WP_Blocks_Comment_Template_Functions::render_block_core_comment_template( $attributes, $content, $block );
}

/**
 * Registers the `core/comment-template` block on the server.
 *
 * @since 6.0.0
 */
function register_block_core_comment_template() {
	return WP_Blocks_Comment_Template_Functions::register_block_core_comment_template();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_comment_template' );
