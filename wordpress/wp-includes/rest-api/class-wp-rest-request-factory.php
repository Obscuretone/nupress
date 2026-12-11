<?php
/**
 * Constructs requests for REST dispatch and internal callers.
 *
 * @package WordPress
 */

/** @internal */
final class WP_REST_Request_Factory {
	public static function create( $method = '', $route = '', $attributes = array() ): WP_REST_Request {
		return new WP_REST_Request( $method, $route, $attributes );
	}
}
