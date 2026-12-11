<?php
/**
 * Implements functions declared in http.php.
 *
 * @package WordPress
 */

class WP_HTTP_Functions {
	/** @see _wp_http_get_object() */
	public static function _wp_http_get_object() {
		static $http = null;

		if ( is_null( $http ) ) {
			$http = new WP_Http();
		}
		return $http;
	}

	/** @see wp_safe_remote_request() */
	public static function wp_safe_remote_request( $url, $args = array() ) {
		$args['reject_unsafe_urls'] = true;
		$http                       = _wp_http_get_object();
		return $http->request( $url, $args );
	}

	/** @see wp_safe_remote_get() */
	public static function wp_safe_remote_get( $url, $args = array() ) {
		$args['reject_unsafe_urls'] = true;
		$http                       = _wp_http_get_object();
		return $http->get( $url, $args );
	}

	/** @see wp_safe_remote_post() */
	public static function wp_safe_remote_post( $url, $args = array() ) {
		$args['reject_unsafe_urls'] = true;
		$http                       = _wp_http_get_object();
		return $http->post( $url, $args );
	}

	/** @see wp_safe_remote_head() */
	public static function wp_safe_remote_head( $url, $args = array() ) {
		$args['reject_unsafe_urls'] = true;
		$http                       = _wp_http_get_object();
		return $http->head( $url, $args );
	}

	/** @see wp_remote_request() */
	public static function wp_remote_request( $url, $args = array() ) {
		$http = _wp_http_get_object();
		return $http->request( $url, $args );
	}

	/** @see wp_remote_get() */
	public static function wp_remote_get( $url, $args = array() ) {
		$http = _wp_http_get_object();
		return $http->get( $url, $args );
	}

	/** @see wp_remote_post() */
	public static function wp_remote_post( $url, $args = array() ) {
		$http = _wp_http_get_object();
		return $http->post( $url, $args );
	}

	/** @see wp_remote_head() */
	public static function wp_remote_head( $url, $args = array() ) {
		$http = _wp_http_get_object();
		return $http->head( $url, $args );
	}

	/** @see wp_remote_retrieve_headers() */
	public static function wp_remote_retrieve_headers( $response ) {
		if ( is_wp_error( $response ) || ! isset( $response['headers'] ) ) {
			return array();
		}

		return $response['headers'];
	}

	/** @see wp_remote_retrieve_header() */
	public static function wp_remote_retrieve_header( $response, $header ) {
		if ( is_wp_error( $response ) || ! isset( $response['headers'] ) ) {
			return '';
		}

		return $response['headers'][ $header ] ?? '';
	}

	/** @see wp_remote_retrieve_response_code() */
	public static function wp_remote_retrieve_response_code( $response ) {
		if ( is_wp_error( $response ) || ! isset( $response['response'] ) || ! is_array( $response['response'] ) ) {
			return '';
		}

		return $response['response']['code'];
	}

	/** @see wp_remote_retrieve_response_message() */
	public static function wp_remote_retrieve_response_message( $response ) {
		if ( is_wp_error( $response ) || ! isset( $response['response'] ) || ! is_array( $response['response'] ) ) {
			return '';
		}

		return $response['response']['message'];
	}

	/** @see wp_remote_retrieve_body() */
	public static function wp_remote_retrieve_body( $response ) {
		if ( is_wp_error( $response ) || ! isset( $response['body'] ) ) {
			return '';
		}

		return $response['body'];
	}

	/** @see wp_remote_retrieve_cookies() */
	public static function wp_remote_retrieve_cookies( $response ) {
		if ( is_wp_error( $response ) || empty( $response['cookies'] ) ) {
			return array();
		}

		return $response['cookies'];
	}

	/** @see wp_remote_retrieve_cookie() */
	public static function wp_remote_retrieve_cookie( $response, $name ) {
		$cookies = wp_remote_retrieve_cookies( $response );

		if ( empty( $cookies ) ) {
			return '';
		}

		foreach ( $cookies as $cookie ) {
			if ( $cookie->name === $name ) {
				return $cookie;
			}
		}

		return '';
	}

	/** @see wp_remote_retrieve_cookie_value() */
	public static function wp_remote_retrieve_cookie_value( $response, $name ) {
		$cookie = wp_remote_retrieve_cookie( $response, $name );

		if ( ! ( $cookie instanceof WP_Http_Cookie ) ) {
			return '';
		}

		return $cookie->value ?? '';
	}

	/** @see wp_http_supports() */
	public static function wp_http_supports( $capabilities = array(), $url = null ) {
		$capabilities = wp_parse_args( $capabilities );

		$count = count( $capabilities );

		// If we have a numeric $capabilities array, spoof a wp_remote_request() associative $args array.
		if ( $count && count( array_filter( array_keys( $capabilities ), 'is_numeric' ) ) === $count ) {
			$capabilities = array_combine( array_values( $capabilities ), array_fill( 0, $count, true ) );
		}

		if ( $url && ! isset( $capabilities['ssl'] ) ) {
			$scheme = parse_url( $url, PHP_URL_SCHEME );
			if ( 'https' === $scheme || 'ssl' === $scheme ) {
				$capabilities['ssl'] = true;
			}
		}

		return WpOrg\Requests\Requests::has_capabilities( $capabilities );
	}

	/** @see get_http_origin() */
	public static function get_http_origin() {
		$origin = '';
		if ( ! empty( $_SERVER['HTTP_ORIGIN'] ) ) {
			$origin = $_SERVER['HTTP_ORIGIN'];
		}

		/**
		 * Changes the origin of an HTTP request.
		 *
		 * @since 3.4.0
		 *
		 * @param string $origin The HTTP origin for the request.
		 */
		return apply_filters( 'http_origin', $origin );
	}

	/** @see get_allowed_http_origins() */
	public static function get_allowed_http_origins() {
		$admin_origin = parse_url( admin_url() );
		$home_origin  = parse_url( home_url() );

		// @todo Preserve port?
		$allowed_origins = array_unique(
			array(
				'http://' . $admin_origin['host'],
				'https://' . $admin_origin['host'],
				'http://' . $home_origin['host'],
				'https://' . $home_origin['host'],
			)
		);

		/**
		 * Changes the origin types allowed for HTTP requests.
		 *
		 * @since 3.4.0
		 *
		 * @param string[] $allowed_origins Array of allowed HTTP origins.
		 */
		return apply_filters( 'allowed_http_origins', $allowed_origins );
	}

	/** @see is_allowed_http_origin() */
	public static function is_allowed_http_origin( $origin = null ) {
		$origin_arg = $origin;

		if ( null === $origin ) {
			$origin = get_http_origin();
		}

		if ( $origin && ! in_array( $origin, get_allowed_http_origins(), true ) ) {
			$origin = '';
		}

		/**
		 * Changes the allowed HTTP origin result.
		 *
		 * @since 3.4.0
		 *
		 * @param string $origin     Origin URL if allowed, empty string if not.
		 * @param string $origin_arg Original origin string passed into is_allowed_http_origin function.
		 */
		return apply_filters( 'allowed_http_origin', $origin, $origin_arg );
	}

	/** @see send_origin_headers() */
	public static function send_origin_headers() {
		$origin = get_http_origin();

		if ( is_allowed_http_origin( $origin ) ) {
			header( 'Access-Control-Allow-Origin: ' . $origin );
			header( 'Access-Control-Allow-Credentials: true' );
			if ( 'OPTIONS' === $_SERVER['REQUEST_METHOD'] ) {
				exit;
			}
			return $origin;
		}

		if ( 'OPTIONS' === $_SERVER['REQUEST_METHOD'] ) {
			status_header( 403 );
			exit;
		}

		return false;
	}

	/** @see wp_http_validate_url() */
	public static function wp_http_validate_url( $url ) {
		if ( ! is_string( $url ) || '' === $url || is_numeric( $url ) ) {
			return false;
		}

		$original_url = $url;
		$url          = wp_kses_bad_protocol( $url, array( 'http', 'https' ) );
		if ( ! $url || strtolower( $url ) !== strtolower( $original_url ) ) {
			return false;
		}

		$parsed_url = parse_url( $url );
		if ( ! $parsed_url || empty( $parsed_url['host'] ) ) {
			return false;
		}

		if ( isset( $parsed_url['user'] ) || isset( $parsed_url['pass'] ) ) {
			return false;
		}

		if ( false !== strpbrk( $parsed_url['host'], ':#?[]' ) ) {
			return false;
		}

		$parsed_home = parse_url( get_option( 'home' ) );
		$same_host   = isset( $parsed_home['host'] ) && strtolower( $parsed_home['host'] ) === strtolower( $parsed_url['host'] );
		$host        = trim( $parsed_url['host'], '.' );

		if ( ! $same_host ) {
			if ( preg_match( '#^(([1-9]?\d|1\d\d|25[0-5]|2[0-4]\d)\.){3}([1-9]?\d|1\d\d|25[0-5]|2[0-4]\d)$#', $host ) ) {
				$ip = $host;
			} else {
				$ip = gethostbyname( $host );
				if ( $ip === $host ) { // Error condition for gethostbyname().
					return false;
				}
			}
			if ( $ip ) {
				$parts = array_map( 'intval', explode( '.', $ip ) );

				/*
				 * These IP address ranges are not considered valid external hosts for HTTP requests.
				 *
				 * If the host resolves to an IP address in these ranges, the request will be rejected unless the 'http_request_host_is_external' filter allows it.
				 *
				 * References:
				 *
				 * - IPv4 Special-Purpose Address Space: https://www.iana.org/assignments/iana-ipv4-special-registry/iana-ipv4-special-registry.xhtml
				 * - IPv4 Multicast Address Assignments: https://www.rfc-editor.org/rfc/rfc5771.html
				 */
				if ( 127 === $parts[0] || 10 === $parts[0] || 0 === $parts[0]          // 127.0.0.0/8 (loopback), 10.0.0.0/8 (private), 0.0.0.0/8 (this network).
					|| ( 172 === $parts[0] && 16 <= $parts[1] && 31 >= $parts[1] )     // 172.16.0.0/12 (private).
					|| ( 192 === $parts[0] && 168 === $parts[1] )                      // 192.168.0.0/16 (private).
					|| ( 192 === $parts[0] && 0 === $parts[1] && 0 === $parts[2] )     // 192.0.0.0/24 (IETF protocol assignments).
					|| ( 192 === $parts[0] && 0 === $parts[1] && 2 === $parts[2] )     // 192.0.2.0/24 (TEST-NET-1).
					|| ( 192 === $parts[0] && 88 === $parts[1] && 99 === $parts[2] )   // 192.88.99.0/24 (6to4 relay anycast).
					|| ( 198 === $parts[0] && 51 === $parts[1] && 100 === $parts[2] )  // 198.51.100.0/24 (TEST-NET-2).
					|| ( 203 === $parts[0] && 0 === $parts[1] && 113 === $parts[2] )   // 203.0.113.0/24 (TEST-NET-3).
					|| ( 169 === $parts[0] && 254 === $parts[1] )                      // 169.254.0.0/16 (link-local and cloud metadata).
					|| ( 100 === $parts[0] && 64 <= $parts[1] && 127 >= $parts[1] )    // 100.64.0.0/10 (CGNAT).
					|| ( 198 === $parts[0] && 18 <= $parts[1] && 19 >= $parts[1] )     // 198.18.0.0/15 (benchmarking).
					|| ( 224 <= $parts[0] && 239 >= $parts[0] )                        // 224.0.0.0/4 (multicast).
					|| 240 <= $parts[0]                                                // 240.0.0.0/4 (reserved, includes 255.255.255.255 broadcast).
				) {
					// If host appears local, reject unless specifically allowed.
					/**
					 * Checks if HTTP request is external or not.
					 *
					 * Allows to change and allow external requests for the HTTP request.
					 *
					 * @since 3.6.0
					 *
					 * @param bool   $external Whether HTTP request is external or not.
					 * @param string $host     Host name of the requested URL.
					 * @param string $url      Requested URL.
					 */
					if ( ! apply_filters( 'http_request_host_is_external', false, $host, $url ) ) {
						return false;
					}
				}
			}
		}

		if ( empty( $parsed_url['port'] ) ) {
			return $url;
		}

		$port = $parsed_url['port'];

		/**
		 * Controls the list of ports considered safe in HTTP API.
		 *
		 * Allows to change and allow external requests for the HTTP request.
		 *
		 * @since 5.9.0
		 *
		 * @param int[]  $allowed_ports Array of integers for valid ports. Default allowed ports
		 *                              are 80, 443, and 8080.
		 * @param string $host          Host name of the requested URL.
		 * @param string $url           Requested URL.
		 */
		$allowed_ports = apply_filters( 'http_allowed_safe_ports', array( 80, 443, 8080 ), $host, $url );
		if ( is_array( $allowed_ports ) && in_array( $port, $allowed_ports, true ) ) {
			return $url;
		}

		if ( $parsed_home && $same_host && isset( $parsed_home['port'] ) && $parsed_home['port'] === $port ) {
			return $url;
		}

		return false;
	}

	/** @see allowed_http_request_hosts() */
	public static function allowed_http_request_hosts( $is_external, $host ) {
		if ( ! $is_external && wp_validate_redirect( 'http://' . $host ) ) {
			$is_external = true;
		}
		return $is_external;
	}

	/** @see ms_allowed_http_request_hosts() */
	public static function ms_allowed_http_request_hosts( $is_external, $host ) {
		global $wpdb;
		static $queried = array();
		if ( $is_external ) {
			return $is_external;
		}
		if ( get_network()->domain === $host ) {
			return true;
		}
		if ( isset( $queried[ $host ] ) ) {
			return $queried[ $host ];
		}
		$queried[ $host ] = (bool) $wpdb->get_var( $wpdb->prepare( "SELECT domain FROM $wpdb->blogs WHERE domain = %s LIMIT 1", $host ) );
		return $queried[ $host ];
	}

	/** @see wp_parse_url() */
	public static function wp_parse_url( $url, $component = -1 ) {
		$to_unset = array();
		$url      = (string) $url;

		if ( str_starts_with( $url, '//' ) ) {
			$to_unset[] = 'scheme';
			$url        = 'placeholder:' . $url;
		} elseif ( str_starts_with( $url, '/' ) ) {
			$to_unset[] = 'scheme';
			$to_unset[] = 'host';
			$url        = 'placeholder://placeholder' . $url;
		}

		$parts = parse_url( $url );

		if ( false === $parts ) {
			// Parsing failure.
			return $parts;
		}

		// Remove the placeholder values.
		foreach ( $to_unset as $key ) {
			unset( $parts[ $key ] );
		}

		return _get_component_from_parsed_url_array( $parts, $component );
	}

	/** @see _get_component_from_parsed_url_array() */
	public static function _get_component_from_parsed_url_array( $url_parts, $component = -1 ) {
		if ( -1 === $component ) {
			return $url_parts;
		}

		$key = _wp_translate_php_url_constant_to_key( $component );
		if ( false !== $key && is_array( $url_parts ) && isset( $url_parts[ $key ] ) ) {
			return $url_parts[ $key ];
		} else {
			return null;
		}
	}

	/** @see _wp_translate_php_url_constant_to_key() */
	public static function _wp_translate_php_url_constant_to_key( $constant ) {
		$translation = array(
			PHP_URL_SCHEME   => 'scheme',
			PHP_URL_HOST     => 'host',
			PHP_URL_PORT     => 'port',
			PHP_URL_USER     => 'user',
			PHP_URL_PASS     => 'pass',
			PHP_URL_PATH     => 'path',
			PHP_URL_QUERY    => 'query',
			PHP_URL_FRAGMENT => 'fragment',
		);

		return $translation[ $constant ] ?? false;
	}
}
