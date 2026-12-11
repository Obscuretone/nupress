<?php

define( 'ABSPATH', '/var/www/html/' );
require ABSPATH . 'wp-includes/autoload.php';

if ( class_exists( 'WP_Sitemaps_Registry', false ) ) {
	throw new RuntimeException( 'Registering the autoloader loaded the sitemap registry eagerly.' );
}

$classmap = require ABSPATH . 'wp-includes/core-classmap.php';
if ( ! isset( $classmap['wp_sitemaps_registry'] ) || class_exists( 'WP_Classmap_Unmapped_Fixture' ) ) {
	throw new RuntimeException( 'The sitemap registry or unknown-symbol case is incorrect.' );
}

foreach ( $classmap as $symbol => $path ) {
	if ( ! class_exists( $symbol ) && ! interface_exists( $symbol ) && ! trait_exists( $symbol ) ) {
		throw new RuntimeException( "The autoloader could not declare $symbol." );
	}
	$reflection = new ReflectionClass( $symbol );
	if ( ABSPATH . $path !== $reflection->getFileName() ) {
		throw new RuntimeException( "$symbol loaded from an unexpected file." );
	}
}

printf( "PASS all %d mapped symbols load from the files in the class map.\n", count( $classmap ) );
