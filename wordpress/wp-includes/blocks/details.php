<?php
/**
 * Server-side rendering of the `core/details` block.
 *
 * @package WordPress
 */

/**
 * Sets fetchpriority="low" on all IMG tags within the collapsed Details block.
 *
 * Images in a collapsed Details block are hidden until the block is expanded, so they should
 * not compete with any resources in the critical rendering path, such as the LCP element image.
 *
 * @since 7.0.0
 *
 * @param string $block_content The block content.
 * @param array  $block         The full block, including name and attributes.
 * @return string Modified HTML with fetchpriority="low" on all IMG tags when the showContent attribute is false.
 */
function block_core_details_set_img_fetchpriority_low( $block_content, array $block ): string {
	return WP_Blocks_Details_Functions::block_core_details_set_img_fetchpriority_low( $block_content, $block );
}

WP_Plugin_Functions::add_filter( 'render_block_core/details', 'block_core_details_set_img_fetchpriority_low', 10, 2 );

/**
 * Registers the `core/details` block on server.
 *
 * @since 7.0.0
 */
function register_block_core_details() {
	return WP_Blocks_Details_Functions::register_block_core_details();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_details' );
