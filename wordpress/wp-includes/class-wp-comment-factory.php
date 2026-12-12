<?php
/**
 * Hydrates comment objects from stored or prepared rows.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Comment_Factory {
	public static function create( $data ): WP_Comment {
		return new WP_Comment( $data );
	}
}
