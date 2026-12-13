<?php
/** Dispatches requests from the lab's public document root. */

$_lab_services = require '/lab/services.php';
$_lab_router = $_lab_services->get( 'router' );

$_lab_route = $_lab_router->resolve( $_SERVER['REQUEST_URI'] ?? '/', file( '/lab/public-php-routes.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES ) );
if ( null === $_lab_route ) {
	http_response_code( 404 );
	header( 'Content-Type: text/html; charset=UTF-8' );
	echo '<!doctype html><html lang="en"><title>Page not found</title><h1>Page not found</h1></html>';
	return;
}

// Legacy bootstrap uses these values to identify the selected page script.
$_SERVER['SCRIPT_NAME']     = '/' . $_lab_route['page'];
$_SERVER['PHP_SELF']        = $_SERVER['SCRIPT_NAME'] . $_lab_route['path_info'];
$_SERVER['SCRIPT_FILENAME'] = '/var/www/html' . $_SERVER['SCRIPT_NAME'];
if ( '' !== $_lab_route['path_info'] ) {
	$_SERVER['PATH_INFO'] = $_lab_route['path_info'];
}
define( 'WP_PAGE_RESPONSE_TARGET', realpath( $_SERVER['SCRIPT_FILENAME'] ) );
if ( '' !== $_lab_route['setup'] ) {
	require_once '/var/www/html/' . $_lab_route['setup'];
}
if ( '' !== $_lab_route['service'] ) {
	if ( str_starts_with( $_lab_route['service'], 'factory:' ) ) {
		$_lab_page_factory = $_lab_services->for_page( $_SERVER['SCRIPT_FILENAME'], substr( $_lab_route['service'], strlen( 'factory:' ) ) );
	} else {
		$_lab_controller = $_lab_services->get( $_lab_route['service'] );
		$_lab_controller()?->send();
		return;
	}
}
unset( $_lab_route, $_lab_router, $_lab_services );

$_lab_response = require $_SERVER['SCRIPT_FILENAME'];
if ( $_lab_response instanceof WP_Page_Response ) {
	$_lab_response->send();
}
