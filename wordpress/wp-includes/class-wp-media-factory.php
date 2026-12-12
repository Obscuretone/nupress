<?php
/**
 * Constructs image editors and media metadata readers.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Media_Factory {
	/** @param class-string $class */
	public static function create_image_editor( $class, $path ): object {
		return new $class( $path );
	}

	/** @param resource $file */
	public static function create_avif_parser( $file ): Avifinfo\Parser {
		return new Avifinfo\Parser( $file );
	}

	public static function create_metadata_reader(): getID3 {
		return new getID3();
	}
}
