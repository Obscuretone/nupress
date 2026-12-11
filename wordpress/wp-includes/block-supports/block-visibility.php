<?php
/**
 * Block visibility block support flag.
 *
 * @package WordPress
 * @since 6.9.0
 */

/**
 * Render nothing if the block is hidden, or add viewport visibility styles.
 *
 * @since 6.9.0
 * @since 7.0.0 Added support for viewport visibility.
 * @access private
 *
 * @param string $block_content Rendered block content.
 * @param array  $block         Block object.
 * @return string Filtered block content.
 */
function wp_render_block_visibility_support( $block_content, $block ) {
	return WP_Block_Supports_Block_Visibility_Functions::wp_render_block_visibility_support( $block_content, $block );
}

WP_Plugin_Functions::add_filter( 'render_block', 'wp_render_block_visibility_support', 10, 2 );
