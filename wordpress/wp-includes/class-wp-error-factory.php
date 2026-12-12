<?php
/**
 * Constructs WordPress error objects.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Error_Factory {
	public static function create( $code = '', $message = '', $data = '' ): WP_Error {
		return new WP_Error( $code, $message, $data );
	}
}
