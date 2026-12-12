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

	public static function create_requests_proxy( $address ): WpOrg\Requests\Proxy\Http {
		return new WpOrg\Requests\Proxy\Http( $address );
	}

	public static function create_requests_cookie_jar(): WpOrg\Requests\Cookie\Jar {
		return new WpOrg\Requests\Cookie\Jar();
	}

	public static function create_requests_cookie( $name, $value, $attributes, $flags ): WpOrg\Requests\Cookie {
		return new WpOrg\Requests\Cookie( $name, $value, $attributes, $flags );
	}

	public static function create_requests_exception( $message, $type ): WpOrg\Requests\Exception {
		return new WpOrg\Requests\Exception( $message, $type );
	}

	public static function create_requests_header_dictionary(): WpOrg\Requests\Utility\CaseInsensitiveDictionary {
		return new WpOrg\Requests\Utility\CaseInsensitiveDictionary();
	}

	public static function create_requests_headers( $headers ): WpOrg\Requests\Response\Headers {
		return new WpOrg\Requests\Response\Headers( $headers );
	}

	public static function create_transport( $class ): object {
		return new $class();
	}

	public static function create_http(): WP_Http {
		return new WP_Http();
	}
}
