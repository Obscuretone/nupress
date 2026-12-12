<?php
/** Builds the lab document root from explicit routes and public assets. */

if ($argc !== 4) {
	fwrite(STDERR, "Usage: stage-document-root.php application-root public-root php-routes\n");
	exit(2);
}

$app = realpath($argv[1]);
$public = realpath($argv[2]);
if ($app === false || $public === false || $app === $public
	|| str_starts_with($app . '/', $public . '/')
	|| str_starts_with($public . '/', $app . '/')
	|| (new FilesystemIterator($public))->valid()
) {
	throw new RuntimeException('Stage the public tree in an empty directory outside the application.');
}

function prepare_parent(string $destination): void {
	$parent = dirname($destination);
	if (! is_dir($parent) && ! mkdir($parent, 0755, true)) {
		throw new RuntimeException("Cannot create $parent");
	}
}

$routes = file($argv[3], FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
if ($routes === false) {
	throw new RuntimeException('Cannot read public PHP routes.');
}

foreach ($routes as $route) {
	if (! preg_match('~^(?:[A-Za-z0-9-]+/)*[A-Za-z0-9-]+\.php$~D', $route) || ! is_file("$app/$route")) {
		throw new RuntimeException("Invalid PHP route: $route");
	}
	$destination = "$public/$route";
	prepare_parent($destination);
	$source = var_export("$app/$route", true);
	if (file_put_contents($destination, "<?php\nrequire $source;\n") === false) {
		throw new RuntimeException("Cannot write $destination");
	}
}

$asset_directories = [
	'wp-admin/css', 'wp-admin/images', 'wp-admin/js',
	'wp-includes/blocks', 'wp-includes/build', 'wp-includes/css',
	'wp-includes/fonts', 'wp-includes/images', 'wp-includes/js',
	'wp-content/languages', 'wp-content/plugins', 'wp-content/themes',
];
$asset_extensions = [
	'avif', 'css', 'eot', 'gif', 'ico', 'jpeg', 'jpg', 'js', 'json', 'map',
	'mjs', 'mp3', 'mp4', 'ogg', 'otf', 'png', 'svg', 'ttf', 'wasm', 'wav',
	'webm', 'webp', 'woff', 'woff2',
];
$count = 0;
foreach ($asset_directories as $directory) {
	if (! is_dir("$app/$directory")) {
		continue;
	}
	$files = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator("$app/$directory", FilesystemIterator::SKIP_DOTS)
	);
	foreach ($files as $file) {
		$source = $file->getPathname();
		$relative = substr($source, strlen($app) + 1);
		if ($file->isLink() || ! $file->isFile() || preg_match('~(?:^|/)\.~', $relative)
			|| ! in_array(strtolower($file->getExtension()), $asset_extensions, true)
		) {
			continue;
		}
		$destination = "$public/$relative";
		prepare_parent($destination);
		if (! symlink($source, $destination)) {
			throw new RuntimeException("Cannot publish $relative");
		}
		++$count;
	}
}
printf("Staged %d PHP routes and %d static assets.\n", count($routes), $count);
