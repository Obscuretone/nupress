<?php
/**
 * Loads WordPress core classes from the generated class map.
 *
 * @package WordPress
 */

/** @internal Starts the bundled SimplePie autoloader on demand. */
function _wp_load_simplepie_library(): void {
	if ( ! class_exists( 'SimplePie\SimplePie', false ) ) {
		require_once __DIR__ . '/class-simplepie.php';
	}
}

spl_autoload_register(
	static function ( $class_name ) {
		static $classmap;

		if ( ! isset( $classmap ) ) {
			$classmap = require __DIR__ . '/core-classmap.php';
		}

		$file = $classmap[ strtolower( $class_name ) ] ?? null;
		if ( null !== $file ) {
			if ( in_array( $file, array(
				'wp-includes/class-wp-feed-cache.php',
				'wp-includes/class-wp-feed-cache-transient.php',
				'wp-includes/class-wp-simplepie-file.php',
				'wp-includes/class-wp-simplepie-sanitize-kses.php',
			), true ) ) {
				_wp_load_simplepie_library();
			}
			require_once dirname( __DIR__ ) . '/' . $file;
		}
	}
);
