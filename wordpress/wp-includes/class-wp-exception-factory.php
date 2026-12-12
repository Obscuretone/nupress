<?php
/**
 * Constructs native exceptions for core services.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Exception_Factory {
	public static function create_invalid_argument( string $message ): InvalidArgumentException {
		return new InvalidArgumentException( $message );
	}

	public static function create_logic_exception( string $message ): LogicException {
		return new LogicException( $message );
	}
}
