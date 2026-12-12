<?php
/**
 * Constructs native exceptions for core services.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Exception_Factory {
	public static function create_exception( string $message ): Exception {
		return new Exception( $message );
	}

	public static function create_wp_exception( string $message ): WP_Exception {
		return new WP_Exception( $message );
	}

	public static function create_invalid_argument( string $message ): InvalidArgumentException {
		return new InvalidArgumentException( $message );
	}

	public static function create_logic_exception( string $message ): LogicException {
		return new LogicException( $message );
	}

	public static function create_bad_method_call( string $message ): BadMethodCallException {
		return new BadMethodCallException( $message );
	}

	public static function create_unexpected_value(): UnexpectedValueException {
		return new UnexpectedValueException();
	}
}
