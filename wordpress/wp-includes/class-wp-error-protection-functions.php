<?php
/**
 * Implements functions declared in error-protection.php.
 *
 * @package WordPress
 */

class WP_Error_Protection_Functions {
	/** @see wp_paused_plugins() */
	public static function wp_paused_plugins() {
		static $storage = null;

		if ( null === $storage ) {
			$storage = new WP_Paused_Extensions_Storage( 'plugin' );
		}

		return $storage;
	}

	/** @see wp_paused_themes() */
	public static function wp_paused_themes() {
		static $storage = null;

		if ( null === $storage ) {
			$storage = new WP_Paused_Extensions_Storage( 'theme' );
		}

		return $storage;
	}

	/** @see wp_get_extension_error_description() */
	public static function wp_get_extension_error_description( $error ) {
		$constants   = get_defined_constants( true );
		$constants   = $constants['Core'] ?? $constants['internal'];
		$core_errors = array();

		foreach ( $constants as $constant => $value ) {
			if ( str_starts_with( $constant, 'E_' ) ) {
				$core_errors[ $value ] = $constant;
			}
		}

		if ( isset( $core_errors[ $error['type'] ] ) ) {
			$error['type'] = $core_errors[ $error['type'] ];
		}

		/* translators: 1: Error type, 2: Error line number, 3: Error file name, 4: Error message. */
		$error_message = __( 'An error of type %1$s was caused in line %2$s of the file %3$s. Error message: %4$s' );

		return sprintf(
			$error_message,
			"<code>{$error['type']}</code>",
			"<code>{$error['line']}</code>",
			"<code>{$error['file']}</code>",
			"<code>{$error['message']}</code>"
		);
	}

	/** @see wp_is_fatal_error_handler_enabled() */
	public static function wp_is_fatal_error_handler_enabled() {
		$enabled = ! defined( 'WP_DISABLE_FATAL_ERROR_HANDLER' ) || ! WP_DISABLE_FATAL_ERROR_HANDLER;

		/**
		 * Filters whether the fatal error handler is enabled.
		 *
		 * **Important:** This filter runs before it can be used by plugins. It cannot
		 * be used by plugins, mu-plugins, or themes. To use this filter you must define
		 * a `$wp_filter` global before WordPress loads, usually in `wp-config.php`.
		 *
		 * Example:
		 *
		 *     $GLOBALS['wp_filter'] = array(
		 *         'wp_fatal_error_handler_enabled' => array(
		 *             10 => array(
		 *                 array(
		 *                     'accepted_args' => 0,
		 *                     'function'      => function() {
		 *                         return false;
		 *                     },
		 *                 ),
		 *             ),
		 *         ),
		 *     );
		 *
		 * Alternatively you can use the `WP_DISABLE_FATAL_ERROR_HANDLER` constant.
		 *
		 * @since 5.2.0
		 *
		 * @param bool $enabled True if the fatal error handler is enabled, false otherwise.
		 */
		return apply_filters( 'wp_fatal_error_handler_enabled', $enabled );
	}

	/** @see wp_recovery_mode() */
	public static function wp_recovery_mode() {
		static $wp_recovery_mode;

		if ( ! $wp_recovery_mode ) {
			$wp_recovery_mode = new WP_Recovery_Mode();
		}

		return $wp_recovery_mode;
	}

	/** @see wp_register_fatal_error_handler() */
	public static function wp_register_fatal_error_handler() {
		if ( ! wp_is_fatal_error_handler_enabled() ) {
			return;
		}

		$handler = null;
		if ( defined( 'WP_CONTENT_DIR' ) && is_readable( WP_CONTENT_DIR . '/fatal-error-handler.php' ) ) {
			$handler = include WP_CONTENT_DIR . '/fatal-error-handler.php';
		}

		if ( ! is_object( $handler ) || ! is_callable( array( $handler, 'handle' ) ) ) {
			$handler = new WP_Fatal_Error_Handler();
		}

		register_shutdown_function( array( $handler, 'handle' ) );
	}
}
