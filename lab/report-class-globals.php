<?php

use PhpParser\Node;
use PhpParser\NodeFinder;
use PhpParser\ParserFactory;

require $argv[2];

/** Inspect one method, including closures that execute in its class scope. */
function find_class_dependencies( array $nodes, array &$globals, array &$superglobals ): void {
	foreach ( $nodes as $node ) {
		if ( ! $node instanceof Node || $node instanceof Node\Stmt\Function_ || $node instanceof Node\Stmt\ClassLike ) {
			continue;
		}
		if ( $node instanceof Node\Stmt\Global_ ) {
			foreach ( $node->vars as $variable ) {
				$name = is_string( $variable->name ) ? '$' . $variable->name : 'dynamic variable';
				$globals[ $name ][] = $node->getStartLine();
			}
		}
		if ( $node instanceof Node\Expr\Variable && is_string( $node->name )
			&& in_array( $node->name, array( 'GLOBALS', '_COOKIE', '_ENV', '_FILES', '_GET', '_POST', '_REQUEST', '_SERVER', '_SESSION' ), true ) ) {
			$superglobals[ '$' . $node->name ][] = $node->getStartLine();
		}
		foreach ( $node->getSubNodeNames() as $field ) {
			$child = $node->$field;
			if ( is_array( $child ) || $child instanceof Node ) {
				find_class_dependencies( is_array( $child ) ? $child : array( $child ), $globals, $superglobals );
			}
		}
	}
}

$root = rtrim( $argv[1], '/' );
$parser = ( new ParserFactory() )->createForNewestSupportedVersion();
$finder = new NodeFinder();
$files = new AppendIterator();
$files->append( new DirectoryIterator( $root ) );
foreach ( array( 'wp-admin', 'wp-includes' ) as $directory ) {
	$files->append( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( "$root/$directory", FilesystemIterator::SKIP_DOTS ) ) );
}

$vendor = '~^wp-includes/(?:ID3|IXR|PHPMailer|Requests|SimplePie|Text|php-ai-client|sodium_compat)/'
	. '|^wp-includes/(?:atomlib|class-avif-info|class-IXR|class-json|class-phpass|class-pop3|class-requests|class-simplepie|class-snoopy|rss)\.php$'
	. '|^wp-admin/includes/(?:class-ftp[^/]*|class-pclzip)\.php$~';
$findings = array();
foreach ( $files as $file ) {
	if ( ! $file->isFile() || 'php' !== $file->getExtension() ) {
		continue;
	}
	$path = substr( $file->getPathname(), strlen( $root ) + 1 );
	if ( preg_match( $vendor, $path ) ) {
		continue;
	}
	$statements = $parser->parse( file_get_contents( $file->getPathname() ) ) ?? array();
	foreach ( $finder->findInstanceOf( $statements, Node\Stmt\ClassLike::class ) as $class ) {
		foreach ( $class->getMethods() as $method ) {
			$globals = array();
			$superglobals = array();
			find_class_dependencies( $method->stmts ?? array(), $globals, $superglobals );
			if ( $globals || $superglobals ) {
				$findings[] = array(
					'file' => $path,
					'class' => $class->name ? $class->name->toString() : 'anonymous class',
					'method' => $method->name->toString(),
					'line' => $method->getStartLine(),
					'static' => $method->isStatic(),
					'globals' => $globals,
					'superglobals' => $superglobals,
				);
			}
		}
	}
}

usort( $findings, static fn ( array $first, array $second ) => array( $first['file'], $first['line'] ) <=> array( $second['file'], $second['line'] ) );
echo json_encode( $findings, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT ), "\n";
