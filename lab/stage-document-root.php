<?php
/** Builds the lab document root from the front controller and public assets. */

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
    [$url, $page, $setup, $service] = array_pad(explode(' ', $route, 4), 4, '');
	if (! preg_match('~^/[A-Za-z0-9./-]+$~D', $url)
		|| ! preg_match('~^(?:[A-Za-z0-9-]+/)*[A-Za-z0-9-]+\.php$~D', $page)
        || ! is_file("$app/$page")
        || ($setup !== '' && $setup !== '-' && (! preg_match('~^(?:wp-load\.php|wp-admin/(?:(?:network|user)/)?admin\.php)$~D', $setup) || ! is_file("$app/$setup")))
        || ($service !== '' && ! preg_match('~^(?:factory:)?[a-z0-9]+(?:-[a-z0-9]+)*$~D', $service))
	) {
		throw new RuntimeException("Invalid public route: $route");
	}
}

$front_controller = "$public/index.php";
if (! copy(__DIR__ . '/front-controller.php', $front_controller) || ! chmod($front_controller, 0644)) {
	throw new RuntimeException('Cannot publish the front controller.');
}

$asset_directories = [
	'wp-admin/css', 'wp-admin/images', 'wp-admin/js',
	'wp-includes/blocks', 'wp-includes/build', 'wp-includes/css',
	'wp-includes/fonts', 'wp-includes/images', 'wp-includes/js',
	'wp-content/languages', 'wp-content/mu-plugins', 'wp-content/plugins', 'wp-content/themes',
];
$asset_extensions = [
	'avif', 'css', 'eot', 'gif', 'ico', 'jpeg', 'jpg', 'js', 'json', 'map',
	'mjs', 'mp3', 'mp4', 'ogg', 'otf', 'png', 'svg', 'ttf', 'wasm', 'wav',
	'webm', 'webp', 'woff', 'woff2',
];
$count = 0;
foreach ($asset_directories as $directory) {
	if (! is_dir("$app/$directory") || is_link("$app/$directory")) {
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
printf("Staged a front controller for %d PHP routes and %d static assets.\n", count($routes), $count);
