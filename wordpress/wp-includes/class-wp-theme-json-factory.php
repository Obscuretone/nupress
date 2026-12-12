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
}
