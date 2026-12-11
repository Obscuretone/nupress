<?php
/**
 * PHP request environment used by WordPress services.
 *
 * @package WordPress
 */

/** @internal Supplies named request data without tying consumers to PHP superglobals. */
final class WP_Request_Environment {
	/** @var array<string, callable> Late-bound request data providers. */
	private $providers;

	/** @param array<string, callable> $providers Providers that return request data by reference. */
	public function __construct( array $providers ) {
		$this->providers = $providers;
	}

	/**
	 * Gets the current data for one part of the PHP request environment.
	 *
	 * @param string $source The configured request data source.
	 * @return mixed The current data, by reference.
	 */
	public function &data( string $source ) {
		return ( $this->providers[ $source ] )();
	}
}
