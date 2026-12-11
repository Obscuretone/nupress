<?php
/**
 * Server-side rendering of the `core/playlist-track` block.
 *
 * @package WordPress
 */

/**
 * Renders the `core/playlist-track` block on server.
 *
 * @since 7.1.0
 *
 * @param array         $attributes The block attributes.
 * @param string        $content    The block content.
 * @param WP_Block|null $block      The block instance.
 *
 * @return string Returns the Playlist Track.
 */
function render_block_core_playlist_track( $attributes, $content = '', $block = null ) {
	return WP_Blocks_Playlist_Track_Functions::render_block_core_playlist_track( $attributes, $content, $block );
}

/**
 * Registers the `core/playlist-track` block on server.
 *
 * @since 7.1.0
 */
function register_block_core_playlist_track() {
	return WP_Blocks_Playlist_Track_Functions::register_block_core_playlist_track();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_playlist_track' );
