<?php
/**
 * Hydrates WordPress post objects from stored or prepared rows.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Post_Factory {
	public static function create( $data ): WP_Post {
		return new WP_Post( $data );
	}
}
