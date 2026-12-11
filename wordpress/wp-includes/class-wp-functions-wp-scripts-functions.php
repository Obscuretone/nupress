<?php
/**
 * Implements functions declared in functions.wp-scripts.php.
 *
 * @package WordPress
 */

class WP_Functions_Wp_Scripts_Functions {
	/** @see wp_scripts() */
	public static function wp_scripts() {
		global $wp_scripts;

		if ( ! ( $wp_scripts instanceof WP_Scripts ) ) {
			$wp_scripts = new WP_Scripts();
		}

		return $wp_scripts;
	}

	/** @see _wp_scripts_maybe_doing_it_wrong() */
	public static function _wp_scripts_maybe_doing_it_wrong( $function_name, $handle = '' ) {
		if ( did_action( 'init' ) || did_action( 'wp_enqueue_scripts' )
			|| did_action( 'admin_enqueue_scripts' ) || did_action( 'login_enqueue_scripts' )
		) {
			return;
		}

		$message = sprintf(
			/* translators: 1: wp_enqueue_scripts, 2: admin_enqueue_scripts, 3: login_enqueue_scripts */
			__( 'Scripts and styles should not be registered or enqueued until the %1$s, %2$s, or %3$s hooks.' ),
			'<code>wp_enqueue_scripts</code>',
			'<code>admin_enqueue_scripts</code>',
			'<code>login_enqueue_scripts</code>'
		);

		if ( $handle ) {
			$message .= ' ' . sprintf(
				/* translators: %s: Name of the script or stylesheet. */
				__( 'This notice was triggered by the %s handle.' ),
				'<code>' . $handle . '</code>'
			);
		}

		_doing_it_wrong(
			$function_name,
			$message,
			'3.3.0'
		);
	}

	/** @see wp_localize_script() */
	public static function wp_localize_script( $handle, $object_name, $l10n ) {
		$wp_scripts = wp_scripts();

		return $wp_scripts->localize( $handle, $object_name, $l10n );
	}

	/** @see wp_script_add_data() */
	public static function wp_script_add_data( $handle, $key, $value ) {
		return wp_scripts()->add_data( $handle, $key, $value );
	}
}
