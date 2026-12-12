<?php
/**
 * Constructs objects used by HTTP requests and responses.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Http_Factory {
	public static function create_proxy(): WP_HTTP_Proxy {
		return new WP_HTTP_Proxy();
	}

	public static function create_cookie( $data, $requested_url = '' ): WP_Http_Cookie {
		return new WP_Http_Cookie( $data, $requested_url );
	}

	public static function create_requests_hooks( $url, $args ): WP_HTTP_Requests_Hooks {
		return new WP_HTTP_Requests_Hooks( $url, $args );
	}

	public static function create_requests_response( WpOrg\Requests\Response $response, $filename = '' ): WP_HTTP_Requests_Response {
		return new WP_HTTP_Requests_Response( $response, $filename );
	}
}
