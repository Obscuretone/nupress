<?php
/**
 * Hydrates term objects from stored or prepared rows.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Term_Factory {
	public static function create( $data ): WP_Term {
		return new WP_Term( $data );
	}
}
