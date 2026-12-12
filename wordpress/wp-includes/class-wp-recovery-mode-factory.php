<?php
/**
 * Constructs the recovery mode services and default fatal error handler.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Recovery_Mode_Factory {
	public static function create_mode(): WP_Recovery_Mode {
		return new WP_Recovery_Mode(
			_wp_compose_instance_dependencies( array( '@request', 'wp_theme_directories' ) ),
			self::create_services()
		);
	}

	/**
	 * @return array{cookie: WP_Recovery_Mode_Cookie_Service, key: WP_Recovery_Mode_Key_Service, link: WP_Recovery_Mode_Link_Service, email: WP_Recovery_Mode_Email_Service}
	 */
	public static function create_services( ?callable $create_error = null ): array {
		$request = _wp_request_environment();
		$cookie  = new WP_Recovery_Mode_Cookie_Service( $request, $create_error );
		$key     = new WP_Recovery_Mode_Key_Service( $create_error );
		$link    = new WP_Recovery_Mode_Link_Service( $cookie, $key, _wp_compose_instance_dependencies( array( '@has', '@read', '@request' ) ) );

		return array(
			'cookie' => $cookie,
			'key'    => $key,
			'link'   => $link,
			'email'  => new WP_Recovery_Mode_Email_Service( $link, $request, $create_error ),
		);
	}

	public static function create_paused_extensions_storage( $extension_type ): WP_Paused_Extensions_Storage {
		return new WP_Paused_Extensions_Storage( $extension_type );
	}

	public static function create_fatal_error_handler(): WP_Fatal_Error_Handler {
		return new WP_Fatal_Error_Handler( _wp_compose_instance_dependencies( array( '@has' ) ) );
	}
}
