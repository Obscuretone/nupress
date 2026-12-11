<?php
/**
 * Implements functions declared in playlist-track.php.
 *
 * @package WordPress
 */

class WP_Blocks_Playlist_Track_Functions {
	/** @see render_block_core_playlist_track() */
	public static function render_block_core_playlist_track( $attributes, $content = '', $block = null ) {
		// A track needs a source URL to be playable.
		if ( empty( $attributes['src'] ) ) {
			return '';
		}

		$wrapper_attributes = get_block_wrapper_attributes();
		$show_images        = true;
		if ( $block instanceof WP_Block && isset( $block->context['showImages'] ) ) {
			$show_images = $block->context['showImages'];
		}

		$track_image = $attributes['image'] ?? null;
		$image       = is_string( $track_image ) ? $track_image : '';
		$artist      = $attributes['artist'] ?? '';
		$alt         = $attributes['imageAlt'] ?? '';
		$length      = $attributes['length'] ?? '';
		$title       = isset( $attributes['title'] ) && ! empty( $attributes['title'] ) ? $attributes['title'] : __( 'Unknown title' );

		$html  = '<li ' . $wrapper_attributes . '>';
		$html .= '<button data-wp-on--click="actions.changeTrack" data-wp-bind--aria-current="state.isCurrentTrack" class="wp-block-playlist-track__button">';

		if ( $show_images && $image ) {
			$html .= '<img class="wp-block-playlist-track__image" src="' . WP_Formatting_Functions::esc_url( $image ) . '" alt="' . WP_Formatting_Functions::esc_attr( $alt ) . '" />';
		}

		$html .= '<span class="wp-block-playlist-track__content">';
		if ( $title ) {
			$html .= '<span class="wp-block-playlist-track__title">' . WP_Formatting_Functions::esc_html( $title ) . '</span>';
		}
		if ( $artist ) {
			$html .= '<span class="wp-block-playlist-track__artist">' . WP_Formatting_Functions::esc_html( $artist ) . '</span>';
		}
		$html .= '</span>';

		if ( $length ) {
			$html .= '<span class="wp-block-playlist-track__length">';
			$html .= '<span class="screen-reader-text">' . esc_html__( 'Duration:' ) . ' </span>';
			$html .= WP_Formatting_Functions::esc_html( $length );
			$html .= '</span>';
		}

		$html .= '<span class="screen-reader-text" data-wp-text="state.trackButtonActionLabel">';
		$html .= esc_html__( 'Play' );
		$html .= '</span>';
		$html .= '</button>';
		$html .= '</li>';

		return $html;
	}

	/** @see register_block_core_playlist_track() */
	public static function register_block_core_playlist_track() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/playlist-track',
			array(
				'render_callback' => 'render_block_core_playlist_track',
			)
		);
	}
}
