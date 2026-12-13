<?php

// Keep the upstream source-inspection assertions pointed at the moved implementations.
function replace_test_source( string $path, string $previous, string $replacement, int $occurrences = 1 ): void {
	$source = file_get_contents( $path );
	if ( false === $source || $occurrences !== substr_count( $source, $previous ) ) {
		throw new RuntimeException( "Unexpected upstream test source in $path" );
	}
	if ( false === file_put_contents( $path, str_replace( $previous, $replacement, $source ) ) ) {
		throw new RuntimeException( "Cannot update the isolated test copy at $path" );
	}
}

replace_test_source(
	'tests/phpunit/tests/theme.php',
	'$default_constants = file_get_contents( ABSPATH . WPINC . \'/default-constants.php\' );',
	'$default_constants = file_get_contents( ABSPATH . WPINC . \'/class-wp-default-constants-functions.php\' );'
);

$previous = <<<'PHP'
		$file   = file_get_contents( ABSPATH . WPINC . '/capabilities.php' );

		$matched = preg_match( '/^function map_meta_cap\((.*?)^\}/ms', $file, $function );
		$this->assertSame( 1, $matched );
		$this->assertNotEmpty( $function );

		$matched = preg_match_all( '/^[\t]{1,2}case \'([^\']+)/m', $function[0], $cases );
PHP;
$replacement = <<<'PHP'
		$method = new ReflectionMethod( WP_Capabilities_Functions::class, 'map_meta_cap' );
		$lines = file( $method->getFileName() );
		$function = implode( '', array_slice( $lines, $method->getStartLine() - 1, $method->getEndLine() - $method->getStartLine() + 1 ) );
		$this->assertNotEmpty( $function );

		$matched = preg_match_all( '/^[\t]{2,3}case \'([^\']+)/m', $function, $cases );
PHP;
replace_test_source( 'tests/phpunit/tests/user/capabilities.php', $previous, $replacement );

replace_test_source(
	'tests/phpunit/tests/template.php',
	'preg_quote( basename( __FILE__ ), \'#\' )',
	"'(?:' . preg_quote( basename( __FILE__ ), '#' ) . '|' . preg_quote( 'class-wp-template-functions.php', '#' ) . ')'",
	2
);

replace_test_source(
	'tests/phpunit/tests/pluggable/signatures.php',
	"'wp-includes/pluggable.php',",
	"'wp-includes/class-wp-pluggable-functions.php',"
);

replace_test_source(
	'tests/phpunit/tests/pluggable/signatures.php',
	'#^\t?function (\w+)#m',
	'#^\t{0,3}function (\w+)#m'
);

replace_test_source(
	'tests/phpunit/tests/pluggable/signatures.php',
	"\$test_files[] = 'wp-includes/cache.php';",
	"\$test_files[] = 'wp-includes/class-wp-cache-functions.php';"
);

// The rendered HTML generator uses NuPress branding. The getter and feed formats keep their upstream values.
replace_test_source(
	'tests/phpunit/tests/general/getTheGenerator.php',
	'$expected = get_the_generator( \'xhtml\' ) . "\n";',
	'$expected = sprintf( \'<meta name="generator" content="NuPress (WordPress base) %s" />\', get_bloginfo( \'version\' ) ) . "\n";',
	2
);
replace_test_source(
	'tests/phpunit/tests/general/getTheGenerator.php',
	'$expected = get_the_generator( \'html\' ) . "\n";',
	'$expected = sprintf( \'<meta name="generator" content="NuPress (WordPress base) %s">\', get_bloginfo( \'version\' ) ) . "\n";'
);

// Keep the upstream custom-icon cases and update only the expected fallback asset.
replace_test_source(
	'tests/phpunit/tests/general/template.php',
	"includes_url( 'images/w-logo-gray-white-bg.svg' )",
	"includes_url( 'images/nupress-icon.svg' )",
	2
);

// The sender display name changes. These tests still check the address and port handling.
replace_test_source(
	'tests/phpunit/tests/pluggable/wpMail.php',
	"\$expected = 'From: WordPress <wordpress@",
	"\$expected = 'From: NuPress <wordpress@",
	2
);
