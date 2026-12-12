<?php
/**
 * Constructs block template results and their query objects.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Block_Template_Factory {
	public static function create_template(): WP_Block_Template {
		return new WP_Block_Template();
	}

	public static function create_theme_files( string $path ): RecursiveIteratorIterator {
		return new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator( $path ),
			RecursiveIteratorIterator::LEAVES_ONLY
		);
	}

	public static function create_template_files( string $path ): RegexIterator {
		return new RegexIterator( self::create_theme_files( $path ), '/^.+\.html$/i', RecursiveRegexIterator::GET_MATCH );
	}
}
