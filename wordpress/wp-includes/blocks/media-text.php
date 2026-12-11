<?php
/**
 * Server-side rendering of the `core/media-text` block.
 *
 * @package WordPress
 */

/**
 * Renders the `core/media-text` block on server.
 *
 * @since 6.6.0
 *
 * @param array  $attributes The block attributes.
 * @param string $content    The block rendered content.
 *
 * @return string Returns the Media & Text block markup, if useFeaturedImage is true.
 */
function render_block_core_media_text( $attributes, $content ) {
	return WP_Blocks_Media_Text_Functions::render_block_core_media_text( $attributes, $content );
}

/**
 * Registers the `core/media-text` block renderer on server.
 *
 * @since 6.6.0
 */
function register_block_core_media_text() {
	return WP_Blocks_Media_Text_Functions::register_block_core_media_text();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_media_text' );
