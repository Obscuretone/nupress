<?php

define( 'ABSPATH', __DIR__ . '/build/' );
define( 'WP_DEFAULT_THEME', 'default' );
define( 'WP_DEBUG', true );
define( 'SCRIPT_DEBUG', true );

$fixture = getenv( 'WP_TEST_FIXTURE' );
if ( 'debug-log' === $fixture ) {
	define( 'WP_DEBUG_DISPLAY', true );
	define( 'WP_DEBUG_LOG', true );
} elseif ( 'unlimited-memory' === $fixture ) {
	define( 'WP_MAX_MEMORY_LIMIT', -1 );
} elseif ( 'subdomains' === $fixture && ! defined( 'WP_INSTALLING' ) ) {
	define( 'SUBDOMAIN_INSTALL', true );
}

define( 'DB_NAME', 'wordpress_test' );
define( 'DB_USER', 'wordpress_test' );
define( 'DB_PASSWORD', 'disposable-test-fixture' );
define( 'DB_HOST', 'mysql-test' );
define( 'DB_CHARSET', 'legacy-charset' === $fixture ? 'utf8mb3' : 'utf8mb4' );
define( 'DB_COLLATE', '' );
$table_prefix = 'wptests_';

define( 'AUTH_KEY', 'put your unique phrase here' );
define( 'SECURE_AUTH_KEY', 'put your unique phrase here' );
define( 'LOGGED_IN_KEY', 'put your unique phrase here' );
define( 'NONCE_KEY', 'put your unique phrase here' );
define( 'AUTH_SALT', 'put your unique phrase here' );
define( 'SECURE_AUTH_SALT', 'put your unique phrase here' );
define( 'LOGGED_IN_SALT', 'put your unique phrase here' );
define( 'NONCE_SALT', 'put your unique phrase here' );

define( 'WP_TESTS_DOMAIN', 'example.org' );
define( 'WP_TESTS_EMAIL', 'admin@example.org' );
define( 'WP_TESTS_TITLE', 'Test Blog' );
define( 'WP_PHP_BINARY', PHP_BINARY );
define( 'WPLANG', '' );
