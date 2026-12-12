<?php
/**
 * Constructs theme JSON objects and their filter-facing wrappers.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Theme_JSON_Factory {
	public static function create( $data = array( 'version' => WP_Theme_JSON::LATEST_SCHEMA ), $origin = 'theme' ): WP_Theme_JSON {
		return new WP_Theme_JSON( $data, $origin );
	}

	public static function create_data( $data, $origin ): WP_Theme_JSON_Data {
		return new WP_Theme_JSON_Data( $data, $origin );
	}

	public static function create_json_files( $directory ): RegexIterator {
		$files = WP_Block_Template_Factory::create_theme_files( $directory );

		return new RegexIterator( $files, '/^.+\.json$/i', RecursiveRegexIterator::GET_MATCH );
	}
}
