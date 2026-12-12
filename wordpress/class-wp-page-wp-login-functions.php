<?php
/**
 * Implements functions declared in wp-login.php.
 *
 * @package WordPress
 */

class WP_Page_Wp_Login_Functions {
	/** @see login_header() */
	public static function login_header( &$error, &$interim_login, &$action, $title = null, $message = '', $wp_error = null, ?callable $create_error = null ) {
		$create_error ??= array( WP_Error_Factory::class, 'create' );

		if ( null === $title ) {
			$title = __( 'Log In' );
		}

		// Don't index any of these forms.
		\add_filter( 'wp_robots', 'wp_robots_sensitive_page' );
		WP_Plugin_Functions::add_action( 'login_head', 'wp_strict_cross_origin_referrer' );

		WP_Plugin_Functions::add_action( 'login_head', 'wp_login_viewport_meta' );

		if ( ! WP_Load_Functions::is_wp_error( $wp_error ) ) {
			$wp_error = $create_error();
		}

		// Shake it!
		$shake_error_codes = array( 'empty_password', 'empty_email', 'invalid_email', 'invalidcombo', 'empty_username', 'invalid_username', 'incorrect_password', 'retrieve_password_email_failure' );
		/**
		 * Filters the error codes array for shaking the login form.
		 *
		 * @since 3.0.0
		 *
		 * @param string[] $shake_error_codes Error codes that shake the login form.
		 */
		$shake_error_codes = apply_filters( 'shake_error_codes', $shake_error_codes );

		if ( $shake_error_codes && $wp_error->has_errors() && in_array( $wp_error->get_error_code(), $shake_error_codes, true ) ) {
			WP_Plugin_Functions::add_action( 'login_footer', 'wp_shake_js', 12 );
		}

		$login_title = \get_bloginfo( 'name', 'display' );

		/* translators: Login screen title. 1: Login screen name, 2: Network or site name. */
		$login_title = sprintf( __( '%1$s &lsaquo; %2$s &#8212; WordPress' ), $title, $login_title );

		if ( WP_Load_Functions::wp_is_recovery_mode() ) {
			/* translators: %s: Login screen title. */
			$login_title = sprintf( __( 'Recovery Mode &#8212; %s' ), $login_title );
		}

		/**
		 * Filters the title tag content for login page.
		 *
		 * @since 4.9.0
		 *
		 * @param string $login_title The page title, with extra context added.
		 * @param string $title       The original page title.
		 */
		$login_title = apply_filters( 'login_title', $login_title, $title );

		WP_Page_Response::for_view(
			ABSPATH . 'views/wp-login/header.php',
			array(
				'error'         => &$error,
				'interim_login' => &$interim_login,
				'action'        => &$action,
				'title'         => $title,
				'login_title'   => $login_title,
				'message'       => $message,
				'wp_error'      => $wp_error,
			)
		)->send();
	}

	/** @see login_footer() */
	public static function login_footer( &$interim_login, &$request_get, $input_id = '' ) {
		WP_Page_Response::for_view(
			ABSPATH . 'views/wp-login/footer.php',
			array(
				'interim_login' => &$interim_login,
				'request_get'   => &$request_get,
				'input_id'      => $input_id,
			)
		)->send();
	}

	/** @see wp_shake_js() */
	public static function wp_shake_js() {
		WP_Script_Loader_Functions::wp_print_inline_script_tag( "document.querySelector('form').classList.add('shake');" );
	}

	/** @see wp_login_viewport_meta() */
	public static function wp_login_viewport_meta() {
		?>
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<?php
	}
}
