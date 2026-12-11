<?php
/**
 * Constructs response objects for REST controllers and dispatch.
 *
 * @package WordPress
 */

/** @internal */
final class WP_REST_Response_Factory {
	public static function create( $data = null, $status = 200, $headers = array() ): WP_REST_Response {
		return new WP_REST_Response( $data, $status, $headers );
	}
}
