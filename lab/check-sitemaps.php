<?php

// Register before wp-load.php to check what must already exist when plugins load.
$GLOBALS['wp_filter']['muplugins_loaded'][10][] = array(
	'function'      => static function () {
		if ( ! class_exists( 'WP_Sitemaps_Registry', false ) ) {
			throw new RuntimeException( 'The sitemap registry must be loaded before plugins.' );
		}
	},
	'accepted_args' => 0,
);

// Exercise the sitemap in this process while leaving the fixture site private.
$GLOBALS['wp_filter']['wp_sitemaps_enabled'][10][] = array(
	'function'      => '__return_true',
	'accepted_args' => 0,
);

require '/var/www/html/wp-load.php';

$providers = wp_get_sitemap_providers();
if ( array_keys( $providers ) !== array( 'posts', 'taxonomies', 'users' ) ) {
	throw new RuntimeException( 'The expected core sitemap providers are missing or out of order.' );
}

$fixture = get_page_by_path( 'defiant-baseline', OBJECT, 'post' );
if ( ! $fixture ) {
	throw new RuntimeException( 'The baseline post was not found.' );
}

$post_urls = array_column( $providers['posts']->get_url_list( 1, 'post' ), 'loc' );
if ( ! in_array( get_permalink( $fixture ), $post_urls, true ) ) {
	throw new RuntimeException( 'The sitemap provider did not list the published fixture.' );
}

echo "PASS sitemap class availability, provider order, and published fixture URL.\n";
