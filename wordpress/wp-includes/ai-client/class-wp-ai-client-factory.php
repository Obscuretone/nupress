<?php
/**
 * Constructs AI client adapters, SDK objects, and transport exceptions.
 *
 * @package WordPress
 * @subpackage AI
 */

use WordPress\AiClient\Providers\Http\Exception\NetworkException;

/** @internal */
final class WP_AI_Client_Factory {
	/** @param class-string $class */
	public static function create( string $class, ...$args ): object {
		return new $class( ...$args );
	}

	public static function create_network_exception( string $message, int $code = 0 ): NetworkException {
		return new NetworkException( $message, $code );
	}
}
