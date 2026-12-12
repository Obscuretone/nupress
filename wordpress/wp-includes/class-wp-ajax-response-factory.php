<?php
/**
 * Constructs XML responses for WordPress AJAX handlers.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Ajax_Response_Factory {
	public static function create( $args = '' ): WP_Ajax_Response {
		return new WP_Ajax_Response( $args, _wp_request_environment() );
	}
}
