<?php
/** Dispatches requests from the lab's public document root. */

use NuPress\Lab\Http\ResponseEmitter;
use Psr\Http\Server\RequestHandlerInterface;

$_lab_services = require '/lab/services.php';
$_lab_router = $_lab_services->get( 'router' );

$_lab_request_uri = $_SERVER['REQUEST_URI'] ?? '/';
$_lab_route = $_lab_router->resolve( $_lab_request_uri );
if ( null === $_lab_route ) {
	$_lab_handler = $_lab_services->get( 'not-found' );
	ResponseEmitter::emit( $_lab_handler->handle( $_lab_services->get( 'server-request' ) ) );
	return;
}

// Serve the site icon even when WordPress has no generated permalink rules.
if ( '/favicon.ico' === explode( '?', $_lab_request_uri, 2 )[0] ) {
	$_GET['favicon'] ??= '1';
}

// Legacy bootstrap uses these values to identify the selected page script.
$_SERVER['SCRIPT_NAME']     = '/' . $_lab_route['page'];
$_SERVER['PHP_SELF']        = $_SERVER['SCRIPT_NAME'] . $_lab_route['path_info'];
$_SERVER['SCRIPT_FILENAME'] = '/var/www/html' . $_SERVER['SCRIPT_NAME'];
if ( '' !== $_lab_route['path_info'] ) {
	$_SERVER['PATH_INFO'] = $_lab_route['path_info'];
}

// Only an upgraded network with legacy file rewriting enabled owns these URLs.
if ( 'index.php' === $_lab_route['page'] && preg_match( '~^(/(?:[_0-9A-Za-z-]+/)?)files/(.+)$~D', explode( '?', $_lab_request_uri, 2 )[0], $_lab_media ) ) {
	require_once '/var/www/html/wp-load.php';
	if ( is_multisite() && ( get_site()->path ?? null ) === $_lab_media[1] && get_site_option( 'ms_files_rewriting' ) ) {
		$_GET['file'] = rawurldecode( $_lab_media[2] );
		require '/var/www/html/wp-includes/ms-files.php';
		return;
	}
}
unset( $_lab_media );

define( 'WP_PAGE_RESPONSE_TARGET', realpath( $_SERVER['SCRIPT_FILENAME'] ) );
if ( '' !== $_lab_route['setup'] ) {
	require_once '/var/www/html/' . $_lab_route['setup'];
}
if ( '' !== $_lab_route['service'] ) {
	if ( str_starts_with( $_lab_route['service'], 'factory:' ) ) {
		$_lab_controller_path = $_SERVER['SCRIPT_FILENAME'];
		$_lab_page_factory = static fn ( string $page ): ?Closure =>
			$page === $_lab_controller_path ? $_lab_services->get( $_lab_route['service'] ) : null;
	} else {
		$_lab_controller = $_lab_services->get( $_lab_route['service'] );
		if ( $_lab_controller instanceof RequestHandlerInterface ) {
			ResponseEmitter::emit( $_lab_controller->handle( $_lab_services->get( 'server-request' ) ) );
		} else {
			$_lab_controller()?->send();
		}
		return;
	}
}
unset( $_lab_route, $_lab_router, $_lab_services, $_lab_controller_path, $_lab_request_uri );

$_lab_response = require $_SERVER['SCRIPT_FILENAME'];
if ( $_lab_response instanceof WP_Page_Response ) {
	$_lab_response->send();
}
