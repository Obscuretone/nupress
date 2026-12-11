<?php
/**
 * Server-side rendering of the `core/paragraph` block.
 *
 * @package WordPress
 */

/**
 * Append the `wp-block-paragraph` class before rendering the stored
 * `core/paragraph` block contents.
 *
 * For example, the following block content:
 *  <p class="align-left">Hello World</p>
 *
 * Would be transformed to:
 *  <p class="align-left wp-block-paragraph">Hello World</p>
 *
 * @since 7.0.0
 *
 * @param string $block_content The block content.
 *
 * @return string Filtered block content.
 */
function block_core_paragraph_add_class( $block_content ) {
	return WP_Blocks_Paragraph_Functions::block_core_paragraph_add_class( $block_content );
}

WP_Plugin_Functions::add_filter( 'render_block_core/paragraph', 'block_core_paragraph_add_class' );

/**
 * Registers the `core/paragraph` block on server.
 *
 * @since 7.0.0
 */
function register_block_core_paragraph() {
	return WP_Blocks_Paragraph_Functions::register_block_core_paragraph();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_paragraph' );
