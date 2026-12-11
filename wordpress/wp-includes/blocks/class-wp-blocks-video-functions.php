<?php
/**
 * Implements functions declared in video.php.
 *
 * @package WordPress
 */

class WP_Blocks_Video_Functions {
	/** @see render_block_core_video() */
	public static function render_block_core_video( array $attributes, string $content, ?callable $create_processor = null ): string {
		$create_processor ??= array( WP_Block_Factory::class, 'create_tag_processor' );

		// If the content lacks any video tag (either <video> or <VIDEO>), abort. Note that str_contains() is case-sensitive.
		if ( stripos( $content, '<video' ) === false ) {
			return $content;
		}

		/*
		 * Inspect the video to determine whether autoplay is enabled and, when it
		 * is, set the interactivity directives that stop playback for visitors who
		 * prefer reduced motion.
		 *
		 * The directives are added here rather than in the saved markup so existing
		 * content does not need a deprecation.
		 *
		 * `autoplay` is read from the markup rather than from `$attributes`, because
		 * it is sourced from the `video` element and so is never stored in the block
		 * comment delimiter the server parses.
		 */
		$autoplay_processor = $create_processor( $content );
		if (
			$autoplay_processor->next_tag( array( 'tag_name' => 'VIDEO' ) ) &&
			null !== $autoplay_processor->get_attribute( 'autoplay' )
		) {
			WP_Script_Modules_Functions::wp_enqueue_script_module( '@wordpress/block-library/video/view' );

			$autoplay_processor->set_attribute( 'data-wp-interactive', 'core/video' );
			$autoplay_processor->set_attribute( 'data-wp-init', 'callbacks.stopAutoplay' );

			$content = $autoplay_processor->get_updated_html();
		}

		// If the 'id' attribute is not populated for a video attachment, abort.
		if (
			! isset( $attributes['id'] ) ||
			! is_int( $attributes['id'] ) ||
			$attributes['id'] <= 0
		) {
			return $content;
		}

		// If the 'id' attribute wasn't for an attachment, abort.
		if ( WP_Post_Functions::get_post_type( $attributes['id'] ) !== 'attachment' ) {
			return $content;
		}

		// Get the width and height metadata for the video, and abort if absent or invalid.
		$metadata = WP_Post_Functions::wp_get_attachment_metadata( $attributes['id'] );
		if (
			! isset( $metadata['width'], $metadata['height'] ) ||
			! ( is_int( $metadata['width'] ) && is_int( $metadata['height'] ) ) ||
			! ( $metadata['width'] > 0 && $metadata['height'] > 0 )
		) {
			return $content;
		}

		// Locate the VIDEO tag to add the dimensions.
		$p = $create_processor( $content );
		if ( ! $p->next_tag( array( 'tag_name' => 'VIDEO' ) ) ) {
			return $content;
		}

		$p->set_attribute( 'width', (string) $metadata['width'] );
		$p->set_attribute( 'height', (string) $metadata['height'] );

		/*
		 * The aspect-ratio style is needed due to an issue with the CSS spec: <https://github.com/w3c/csswg-drafts/issues/7524>.
		 * Note that a style rule using attr() like the following cannot currently be used:
		 *
		 *     .wp-block-video video[width][height] {
		 *         aspect-ratio: attr(width type(<number>)) / attr(height type(<number>));
		 *     }
		 *
		 * This is because this attr() is yet only implemented in Chromium: <https://caniuse.com/css3-attr>.
		 */
		$style = $p->get_attribute( 'style' );
		if ( ! is_string( $style ) ) {
			$style = '';
		}
		$aspect_ratio_style = sprintf( 'aspect-ratio: %d / %d;', $metadata['width'], $metadata['height'] );
		$p->set_attribute( 'style', $aspect_ratio_style . $style );

		return $p->get_updated_html();
	}

	/** @see register_block_core_video() */
	public static function register_block_core_video(): void {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/video',
			array(
				'render_callback' => 'render_block_core_video',
			)
		);
	}
}
