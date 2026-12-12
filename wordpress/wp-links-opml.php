<?php
/**
 * Outputs the OPML XML format for getting the links defined in the link
 * administration. This can be used to export links from one blog over to
 * another. Links aren't exported by the WordPress export, so this file handles
 * that.
 *
 * This file is not added by default to WordPress theme pages when outputting
 * feed links. It will have to be added manually for browsers and users to pick
 * up that this file exists.
 *
 * @package WordPress
 */

require_once __DIR__ . '/wp-load.php';

WP_Page_Response::for_headers( array( 'Content-Type: text/xml; charset=' . \get_option( 'blog_charset' ) ) )->send();

$controller = new WP_Links_Opml_Page_Controller(
	$_GET,
	WP_Category_Functions::get_categories( ... ),
	get_bookmarks( ... )
);
$response = $controller();
return $response->finish( __FILE__ );
