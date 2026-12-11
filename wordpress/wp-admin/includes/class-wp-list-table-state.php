<?php
/**
 * Request and application state for WordPress admin list tables.
 *
 * @package WordPress
 */

/** @internal Keeps the table's shared state at its composition boundary. */
final class WP_List_Table_State {
	/** @var WP_Request_Environment The table's request data. */
	public $request;

	/** @var callable Supplies one list table value by reference. */
	private $value;

	/** @var callable Checks whether a list table value is set. */
	private $has;

	/** @var callable Clears a list table value. */
	private $clear;

	public function __construct( WP_Request_Environment $request, callable $value, callable $has, callable $clear ) {
		$this->request = $request;
		$this->value   = $value;
		$this->has     = $has;
		$this->clear   = $clear;
	}

	public function &value( string $name ) {
		return ( $this->value )( $name );
	}

	public function has( string $name ): bool {
		return ( $this->has )( $name );
	}

	public function set( string $name, $value ): void {
		$slot =& $this->value( $name );
		$slot  = $value;
	}

	public function clear( string $name ): void {
		( $this->clear )( $name );
	}
}
