<?php
/**
 * Server-side rendering of the `core/tag-cloud` block.
 *
 * @package WordPress
 */

/**
 * Renders the `core/tag-cloud` block on server.
 *
 * @since 5.2.0
 *
 * @param array $attributes The block attributes.
 *
 * @return string Returns the tag cloud for selected taxonomy.
 */
function render_block_core_tag_cloud( $attributes ) {
	return WP_Blocks_Tag_Cloud_Functions::render_block_core_tag_cloud( $attributes );
}

/**
 * Registers the `core/tag-cloud` block on server.
 *
 * @since 5.2.0
 */
function register_block_core_tag_cloud() {
	return WP_Blocks_Tag_Cloud_Functions::register_block_core_tag_cloud();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_tag_cloud' );
