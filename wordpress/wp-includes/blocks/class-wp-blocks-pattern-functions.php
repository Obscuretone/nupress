<?php
/**
 * Implements functions declared in pattern.php.
 *
 * @package WordPress
 */

class WP_Blocks_Pattern_Functions {
	/** @see register_block_core_pattern() */
	public static function register_block_core_pattern() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/pattern',
			array(
				'render_callback' => 'render_block_core_pattern',
			)
		);
	}

	/** @see render_block_core_pattern() */
	public static function render_block_core_pattern( $attributes ) {
		static $seen_refs = array();

		$slug = $attributes['slug'] ?? null;
		if ( empty( $slug ) || ! is_string( $slug ) ) {
			return '';
		}

		$registry = WP_Block_Patterns_Registry::get_instance();

		if ( ! $registry->is_registered( $slug ) ) {
			return '';
		}

		if ( isset( $seen_refs[ $slug ] ) ) {
			// WP_DEBUG_DISPLAY must only be honored when WP_DEBUG. This precedent
			// is set in `wp_debug_mode()`.
			$is_debug = WP_DEBUG && WP_DEBUG_DISPLAY;

			return $is_debug ?
				// translators: Visible only in the front end, this warning takes the place of a faulty block. %s represents a pattern's slug.
				sprintf( __( '[block rendering halted for pattern "%s"]' ), $slug ) :
				'';
		}

		$pattern = $registry->get_registered( $slug );
		$content = $pattern['content'];

		$seen_refs[ $slug ] = true;

		global $wp_embed;
		$content = $wp_embed->autoembed( $content );

		$content = WP_Blocks_Functions::do_blocks( $content );

		unset( $seen_refs[ $slug ] );
		return $content;
	}
}
