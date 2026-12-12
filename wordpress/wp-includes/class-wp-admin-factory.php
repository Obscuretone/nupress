<?php
/**
 * Constructs components used by WordPress administration.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Admin_Factory {
	/** @param class-string|object $class */
	public static function create( $class, ...$args ): object {
		return new $class( ...$args );
	}

	public static function create_screen(): WP_Screen {
		// Only the screen registry should select when a screen is created.
		static $create = null;
		$create ??= Closure::bind(
			static function (): WP_Screen {
				return new WP_Screen();
			},
			null,
			WP_Screen::class
		);

		return $create();
	}

	public static function create_site_health(): WP_Site_Health {
		return new WP_Site_Health( _wp_compose_instance_dependencies( array( '@request', 'wp_filesystem', 'wpdb' ) ) );
	}

	public static function create_site_health_auto_updates(): WP_Site_Health_Auto_Updates {
		return new WP_Site_Health_Auto_Updates( _wp_compose_instance_dependencies( array( 'wp_filesystem' ) ) );
	}
}
