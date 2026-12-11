<?php
/**
 * Implements functions declared in pluggable-deprecated.php.
 *
 * @package WordPress
 */

class WP_Pluggable_Deprecated_Functions {
	/** @see set_current_user() */
	public static function set_current_user($id, $name = '') {
		WP_Functions_Functions::_deprecated_function( 'set_current_user', '3.0.0', 'wp_set_current_user()' );
		return wp_set_current_user($id, $name);
	}

	/** @see get_currentuserinfo() */
	public static function get_currentuserinfo() {
		WP_Functions_Functions::_deprecated_function( 'get_currentuserinfo', '4.5.0', 'wp_get_current_user()' );

		return WP_User_Functions::_wp_get_current_user();
	}

	/** @see get_userdatabylogin() */
	public static function get_userdatabylogin($user_login) {
		WP_Functions_Functions::_deprecated_function( 'get_userdatabylogin', '3.3.0', "get_user_by('login')" );
		return get_user_by('login', $user_login);
	}

	/** @see get_user_by_email() */
	public static function get_user_by_email($email) {
		WP_Functions_Functions::_deprecated_function( 'get_user_by_email', '3.3.0', "get_user_by('email')" );
		return get_user_by('email', $email);
	}

	/** @see wp_setcookie() */
	public static function wp_setcookie(
		$username,
		#[\SensitiveParameter]
		$password = '',
		$already_md5 = false,
		$home = '',
		$siteurl = '',
		$remember = false
	) {
		WP_Functions_Functions::_deprecated_function( 'wp_setcookie', '2.5.0', 'wp_set_auth_cookie()' );
		$user = get_user_by('login', $username);
		wp_set_auth_cookie($user->ID, $remember);
	}

	/** @see wp_clearcookie() */
	public static function wp_clearcookie() {
		WP_Functions_Functions::_deprecated_function( 'wp_clearcookie', '2.5.0', 'wp_clear_auth_cookie()' );
		wp_clear_auth_cookie();
	}

	/** @see wp_get_cookie_login() */
	public static function wp_get_cookie_login() {
		WP_Functions_Functions::_deprecated_function( 'wp_get_cookie_login', '2.5.0' );
		return false;
	}

	/** @see wp_login() */
	public static function wp_login(
		$username,
		#[\SensitiveParameter]
		$password,
		$deprecated = ''
	) {
		WP_Functions_Functions::_deprecated_function( 'wp_login', '2.5.0', 'wp_signon()' );
		global $error;

		$user = wp_authenticate($username, $password);

		if ( ! WP_Load_Functions::is_wp_error($user) )
			return true;

		$error = $user->get_error_message();
		return false;
	}
}
