<?php
/**
 * Constructs the font library and its collections.
 *
 * @package    WordPress
 * @subpackage Fonts
 */

/** @internal */
final class WP_Font_Library_Factory {
	public static function create_library(): WP_Font_Library {
		return new WP_Font_Library();
	}

	public static function create_collection( string $slug, array $args ): WP_Font_Collection {
		return new WP_Font_Collection( $slug, $args );
	}

	public static function create_font_face(): WP_Font_Face {
		return new WP_Font_Face();
	}
}
