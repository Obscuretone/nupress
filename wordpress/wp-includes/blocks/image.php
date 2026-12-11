<?php
/**
 * Server-side rendering of the `core/image` block.
 *
 * @package WordPress
 */

/**
 * Renders the `core/image` block on the server,
 * adding a data-id attribute to the element if core/gallery has added on pre-render.
 *
 * @since 5.9.0
 *
 * @param array    $attributes The block attributes.
 * @param string   $content    The block content.
 * @param WP_Block $block      The block object.
 *
 * @return string The block content with the data-id attribute added.
 */
function render_block_core_image( $attributes, $content, $block ) {
	return WP_Blocks_Image_Functions::render_block_core_image( $attributes, $content, $block );
}

/**
 * Adds the lightboxEnabled flag to the block data.
 *
 * This is used to determine whether the lightbox should be rendered or not.
 *
 * @since 6.4.0
 *
 * @param array $block Block data.
 *
 * @return array|null Filtered block data.
 */
function block_core_image_get_lightbox_settings( $block ) {
	return WP_Blocks_Image_Functions::block_core_image_get_lightbox_settings( $block );
}

/**
 * Adds the directives and layout needed for the lightbox behavior.
 *
 * @since 6.4.0
 *
 * @param string   $block_content  Rendered block content.
 * @param array    $block          Block object.
 * @param WP_Block $block_instance Block instance.
 *
 * @return string Filtered block content.
 */
function block_core_image_render_lightbox( $block_content, array $block, WP_Block $block_instance ) {
	return WP_Blocks_Image_Functions::block_core_image_render_lightbox( $block_content, $block, $block_instance );
}

/**
 * @since 6.5.0
 */
function block_core_image_print_lightbox_overlay() {
	return WP_Blocks_Image_Functions::block_core_image_print_lightbox_overlay();
}

/**
 * Registers the `core/image` block on server.
 *
 * @since 5.9.0
 */
function register_block_core_image() {
	return WP_Blocks_Image_Functions::register_block_core_image();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_image' );
