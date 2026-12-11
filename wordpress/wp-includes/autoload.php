<?php
/**
 * Loads WordPress core classes from the generated class map.
 *
 * @package WordPress
 */

spl_autoload_register(
	static function ( $class_name ) {
		static $classmap;

		if ( ! isset( $classmap ) ) {
			$classmap = require __DIR__ . '/core-classmap.php';
		}

		$file = $classmap[ strtolower( $class_name ) ] ?? null;
		if ( null !== $file ) {
			require_once dirname( __DIR__ ) . '/' . $file;
		}
	}
);
