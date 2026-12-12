<?php
/**
 * Constructs the default WordPress database instance.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Database_Factory {
	/** Makes the database class and its legacy constants available to drop-ins. */
	public static function load_legacy_bindings(): void {
		static $loaded = false;

		if ( $loaded ) {
			return;
		}
		$loaded = true;

		/**
		 * @since 0.71
		 */
		define( 'EZSQL_VERSION', 'WP1.25' );

		/**
		 * @since 0.71
		 */
		define( 'OBJECT', 'OBJECT' );
		// phpcs:ignore Generic.NamingConventions.UpperCaseConstantName.ConstantNotUpperCase
		define( 'object', 'OBJECT' ); // Back compat.

		/**
		 * @since 2.5.0
		 */
		define( 'OBJECT_K', 'OBJECT_K' );

		/**
		 * @since 0.71
		 */
		define( 'ARRAY_A', 'ARRAY_A' );

		/**
		 * @since 0.71
		 */
		define( 'ARRAY_N', 'ARRAY_N' );

		class_exists( wpdb::class );
	}

	public static function create( $user, #[\SensitiveParameter] $password, $name, $host ): wpdb {
		return new wpdb( $user, $password, $name, $host, _wp_compose_instance_dependencies( array( 'EZSQL_ERROR', 'required_mysql_version' ) ) );
	}
}
