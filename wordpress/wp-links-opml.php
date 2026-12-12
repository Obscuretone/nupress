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
$link_cat = '';
if ( ! empty( $_GET['link_cat'] ) ) {
	$link_cat = $_GET['link_cat'];
	if ( ! in_array( $link_cat, array( 'all', '0' ), true ) ) {
		$link_cat = WP_Load_Functions::absint( urldecode( $link_cat ) );
	}
}

$site_name = WP_Formatting_Functions::esc_attr( \get_bloginfo( 'name', 'display' ) );
/* translators: %s: Site title. */
$feed_title = sprintf( __( 'Links for %s' ), $site_name );
$created    = gmdate( 'D, d M Y H:i:s' );

ob_start();
/**
 * Fires in the OPML header.
 *
 * @since 3.0.0
 */
do_action( 'opml_head' );
$head = ob_get_clean();

if ( empty( $link_cat ) ) {
	$cats = WP_Category_Functions::get_categories(
		array(
			'taxonomy'     => 'link_category',
			'hierarchical' => 0,
		)
	);
} else {
	$cats = WP_Category_Functions::get_categories(
		array(
			'taxonomy'     => 'link_category',
			'hierarchical' => 0,
			'include'      => $link_cat,
		)
	);
}

$categories = array();
foreach ( (array) $cats as $cat ) {
	/** This filter is documented in wp-includes/bookmark-template.php */
	$catname   = apply_filters( 'link_category', $cat->name );
	$bookmarks = get_bookmarks( array( 'category' => $cat->term_id ) );
	$links     = array();

	foreach ( (array) $bookmarks as $bookmark ) {
		/**
		 * Filters the OPML outline link title text.
		 *
		 * @since 2.2.0
		 *
		 * @param string $title The OPML outline title text.
		 */
		$title = apply_filters( 'link_title', $bookmark->link_name );
		$links[] = array(
			'title'    => $title,
			'bookmark' => $bookmark,
		);
	}

	$categories[] = array(
		'name'  => $catname,
		'links' => $links,
	);
}

$response = WP_Page_Response::for_view(
	ABSPATH . 'views/wp-links-opml.php',
	array(
		'feed_title' => $feed_title,
		'created'    => $created,
		'head'       => $head,
		'categories' => $categories,
	)
);
$response->send();
