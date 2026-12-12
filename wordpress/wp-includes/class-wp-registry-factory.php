<?php
/**
 * Constructs registry instances without managing their lifetime.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Registry_Factory {
	/** @param class-string $class */
	public static function create( string $class ): object {
		return new $class();
	}

	public static function create_icons_registry(): WP_Icons_Registry {
		// Keep the registry's protected constructor.
		$create = Closure::bind(
			static function (): WP_Icons_Registry {
				return new WP_Icons_Registry();
			},
			null,
			WP_Icons_Registry::class
		);

		return $create();
	}
}
