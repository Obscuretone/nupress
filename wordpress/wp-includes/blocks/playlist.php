<?php
/**
 * Server-side rendering of the `core/playlist` block.
 *
 * @package WordPress
 */

/**
 * Renders the `core/playlist` block on server.
 *
 * @since 7.1.0
 *
 * @param array    $attributes The block attributes.
 * @param string   $content    The block content.
 * @param WP_Block $block      The block instance.
 *
 * @return string Returns the Playlist.
 */
function render_block_core_playlist( $attributes, $content, $block ) {
	return WP_Blocks_Playlist_Functions::render_block_core_playlist( $attributes, $content, $block );
}

/**
 * Registers the `core/playlist` block on server.
 *
 * @since 7.1.0
 */
function register_block_core_playlist() {
	return WP_Blocks_Playlist_Functions::register_block_core_playlist();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_playlist' );
