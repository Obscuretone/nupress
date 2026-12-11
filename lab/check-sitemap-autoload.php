<?php

require '/var/www/html/wp-includes/sitemaps/autoload.php';

if ( class_exists( 'WP_Sitemaps_Registry', false ) ) {
	throw new RuntimeException( 'Registering the loader should leave the class unloaded.' );
}

if ( ! class_exists( 'wp_sitemaps_registry' ) || class_exists( 'WP_Sitemaps_Unmapped' ) ) {
	throw new RuntimeException( 'The sitemap autoloader did not restrict loading to its class.' );
}

$registry = new ReflectionClass( 'WP_Sitemaps_Registry' );
if ( '/var/www/html/wp-includes/sitemaps/class-wp-sitemaps-registry.php' !== $registry->getFileName() ) {
	throw new RuntimeException( 'The sitemap registry loaded from an unexpected file.' );
}

echo "PASS sitemap autoloader loads only the registry from its existing class file.\n";
