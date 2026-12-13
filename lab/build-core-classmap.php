<?php

use PhpParser\Node;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\ParserFactory;

require $argv[2];

/** Return whether loading the file only declares class-like symbols. */
function defines_only_classes( array $statements ): bool {
	foreach ( $statements as $statement ) {
		if ( $statement instanceof Node\Stmt\Namespace_ ) {
			if ( ! defines_only_classes( $statement->stmts ) ) {
				return false;
			}
		} elseif ( ! $statement instanceof Node\Stmt\ClassLike
			&& ! $statement instanceof Node\Stmt\Use_
			&& ! $statement instanceof Node\Stmt\GroupUse
			&& ! $statement instanceof Node\Stmt\Nop
			&& ! ( $statement instanceof Node\Stmt\Declare_ && null === $statement->stmts )
		) {
			return false;
		}
	}
	return true;
}

/** Return symbols PHP must already know to declare this class. */
function class_dependencies( Node\Stmt\ClassLike $class ): array {
	$names = array();
	if ( $class instanceof Node\Stmt\Class_ && $class->extends ) {
		$names[] = $class->extends;
	}
	if ( $class instanceof Node\Stmt\Class_ || $class instanceof Node\Stmt\Enum_ ) {
		array_push( $names, ...$class->implements );
	}
	if ( $class instanceof Node\Stmt\Interface_ ) {
		array_push( $names, ...$class->extends );
	}
	foreach ( $class->stmts as $statement ) {
		if ( $statement instanceof Node\Stmt\TraitUse ) {
			array_push( $names, ...$statement->traits );
		}
	}
	return array_map( static fn ( Node\Name $name ) => strtolower( $name->toString() ), $names );
}

$root        = rtrim( $argv[1], '/' );
$parser      = ( new ParserFactory() )->createForNewestSupportedVersion();
$traverser   = new NodeTraverser( new NameResolver() );
$finder      = new NodeFinder();
$definitions = array();
$vendor      = '~^wp-includes/(?:ID3|PHPMailer|Requests|SimplePie|Text|php-ai-client|sodium_compat)/'
	. '|^wp-includes/(?:atomlib|class-IXR|class-json|class-phpass|class-pop3|class-requests|class-simplepie|class-snoopy|rss)\.php$'
	. '|^wp-admin/includes/(?:class-ftp[^/]*|class-pclzip)\.php$~';

// These audited components can load on demand with their declaration dependencies.
$loadable_components = array(
	'wp-includes/Text/Diff.php',
	'wp-includes/Text/Diff/Renderer.php',
	'wp-includes/Text/Diff/Renderer/inline.php',
	'wp-includes/Text/Exception.php',
	'wp-includes/class-wp-text-diff-renderer-table.php',
	'wp-includes/class-wp-feed-cache.php',
	'wp-includes/class-wp-simplepie-sanitize-kses.php',
	'wp-includes/PHPMailer/PHPMailer.php',
	'wp-includes/PHPMailer/SMTP.php',
	'wp-includes/PHPMailer/Exception.php',
	'wp-includes/class-avif-info.php',
	'wp-includes/class-phpass.php',
	'wp-admin/includes/class-pclzip.php',
	// These files also support standalone callers before the full WordPress bootstrap.
	'wp-includes/class-wp-hook.php',
	'wp-includes/class-wp-matchesmapregex.php',
	'wp-includes/class-wp-page-response.php',
	'wp-includes/html-api/class-wp-html-doctype-info.php',
);

// The runtime class loader starts SimplePie's native autoloader for these adapters.
$simplepie_parents = array( 'simplepie\cache', 'simplepie\cache\base', 'simplepie\file', 'simplepie\sanitize' );

$files = new AppendIterator();
$files->append( new DirectoryIterator( $root ) );
foreach ( array( 'wp-admin', 'wp-includes' ) as $directory ) {
	$files->append( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( "$root/$directory", FilesystemIterator::SKIP_DOTS ) ) );
}

foreach ( $files as $file ) {
	if ( ! $file->isFile() || 'php' !== $file->getExtension() ) {
		continue;
	}
	$path = substr( $file->getPathname(), strlen( $root ) + 1 );
	$code = file_get_contents( $file->getPathname() );
	if ( false === $code ) {
		throw new RuntimeException( "Cannot read $path" );
	}
	$statements = $traverser->traverse( $parser->parse( $code ) ?? array() );
	$reason     = preg_match( $vendor, $path ) ? 'bundled library' : ( defines_only_classes( $statements ) ? '' : 'mixed or conditional definition' );
	if ( in_array( $path, $loadable_components, true ) ) {
		$reason = '';
	}
	foreach ( $finder->findInstanceOf( $statements, Node\Stmt\ClassLike::class ) as $class ) {
		if ( $class->name && isset( $class->namespacedName ) ) {
			$name = strtolower( $class->namespacedName->toString() );
			$definitions[ $name ][] = array( $path, $reason, class_dependencies( $class ) );
		}
	}
}

$map          = array();
$dependencies = array();
$deferred     = array();
ksort( $definitions );
foreach ( $definitions as $name => $entries ) {
	if ( count( $entries ) > 1 ) {
		$deferred[ $name ] = 'multiple definitions';
		continue;
	}
	list( $path, $reason, $parents ) = $entries[0];
	if ( 'wp_object_cache' === $name ) {
		// A site drop-in gets the first opportunity to define the cache class.
		$reason = 'loaded after object-cache drop-ins';
	}
	if ( $reason ) {
		$deferred[ $name ] = $reason;
		continue;
	}
	$map[ $name ]          = $path;
	$dependencies[ $name ] = $parents;
}

do {
	$previous_count = count( $map );
	foreach ( $map as $name => $path ) {
		foreach ( $dependencies[ $name ] as $parent ) {
			if ( ! isset( $map[ $parent ] ) && ! in_array( $parent, $simplepie_parents, true ) && ! class_exists( $parent, false ) && ! interface_exists( $parent, false ) && ! trait_exists( $parent, false ) ) {
				$deferred[ $name ] = "requires existing loader for $parent";
				unset( $map[ $name ] );
				break;
			}
		}
	}
} while ( count( $map ) < $previous_count );

fwrite( STDERR, sprintf( "Found %d named symbols, mapped %d, retained existing loading for %d.\n", count( $definitions ), count( $map ), count( $deferred ) ) );
foreach ( array_count_values( $deferred ) as $reason => $count ) {
	fwrite( STDERR, "$count $reason\n" );
}

if ( '--report' === ( $argv[3] ?? '' ) ) {
	ksort( $deferred );
	foreach ( $deferred as $name => $reason ) {
		printf( "%s\t%s\t%s\n", $name, implode( ', ', array_column( $definitions[ $name ], 0 ) ), $reason );
	}
	exit;
}

echo "<?php\n// Generated by lab/build-core-classmap.php.\n\nreturn array(\n";
foreach ( $map as $name => $path ) {
	printf( "\t%s => %s,\n", var_export( $name, true ), var_export( $path, true ) );
}
echo ");\n";
