<?php

// Apply fixture-specific changes only to the disposable WordPress test tree.
function replace_fixture_statement( $file, $original, $replacement ) {
	$source = file_get_contents( $file );
	if ( false === $source || 1 !== substr_count( $source, $original ) ) {
		throw new RuntimeException( "Expected fixture statement missing or duplicated in $file" );
	}
	if ( false === file_put_contents( $file, str_replace( $original, $replacement, $source ) ) ) {
		throw new RuntimeException( "Could not configure fixture in $file" );
	}
}

switch ( getenv( 'WP_TEST_FIXTURE' ) ) {
	case 'subdomains':
		$installer = <<<'INSTALLER'
$subdomain_install = true;
	// The network installer probes a random wildcard host. The test network is offline.
	add_filter(
		'pre_http_request',
		static function ( $preempt, $args, $url ) {
			$probe = '#^http://[a-f0-9]{6}\.' . preg_quote( WP_TESTS_DOMAIN, '#' ) . '/?$#D';
			return preg_match( $probe, $url ) ? array( 'response' => array( 'code' => 200 ) ) : $preempt;
		},
		10,
		3
	);
INSTALLER;
		replace_fixture_statement( 'tests/phpunit/includes/install.php', '$subdomain_install = false;', $installer );

		// The upstream baseline reproduces this assertion failure: WP_Site::$blog_id is a numeric string.
		$factory_id = 'self::$site_ids[\'wordpress.org/\']';
		replace_fixture_statement(
			'tests/phpunit/tests/multisite/getBlogDetails.php',
			"assertSame( $factory_id, \$site->blog_id );",
			"assertSame( (string) $factory_id, \$site->blog_id );"
		);
		break;
	case 'unlimited-memory':
		$original = "define( 'WP_MAX_MEMORY_LIMIT', '-1' );";
		replace_fixture_statement(
			'tests/phpunit/includes/bootstrap.php',
			$original,
			"defined( 'WP_MAX_MEMORY_LIMIT' ) || $original"
		);
		break;
}
