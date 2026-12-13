<?php
/**
 * Reject unsupported PHP versions before loading newer syntax.
 *
 * @package WordPress
 */

if ( version_compare( PHP_VERSION, $required_php_version, '<' ) ) {
	http_response_code( 500 );
	header( 'Content-Type: text/plain; charset=utf-8' );
	echo sprintf( 'NuPress requires PHP %s or newer. This server is running PHP %s.', $required_php_version, PHP_VERSION );
	exit( 1 );
}
