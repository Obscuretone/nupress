<?php
/**
 * Implements functions declared in shortcode.php.
 *
 * @package WordPress
 */

class WP_Blocks_Shortcode_Functions {
	/** @see render_block_core_shortcode() */
	public static function render_block_core_shortcode( $attributes, $content ) {
		return WP_Formatting_Functions::wpautop( $content );
	}

	/** @see register_block_core_shortcode() */
	public static function register_block_core_shortcode() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/shortcode',
			array(
				'render_callback' => 'render_block_core_shortcode',
			)
		);
	}
}
