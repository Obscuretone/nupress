<?php
/**
 * Constructs REST server and route registration components.
 *
 * @package WordPress
 */

/** @internal */
final class WP_REST_Bootstrap_Factory {
	public static function create( $class, ...$args ): object {
		return new $class( ...$args );
	}
}
