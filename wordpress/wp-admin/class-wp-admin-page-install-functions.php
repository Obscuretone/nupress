<?php
/**
 * Implements functions declared in install.php.
 *
 * @package WordPress
 */

class WP_Admin_Page_Install_Functions {
	/** @see display_header() */
	public static function display_header( $body_classes = '' ) {
		WP_Page_Response::for_headers( array( 'Content-Type: text/html; charset=utf-8' ) )->send();
		if ( \is_rtl() ) {
			$body_classes .= 'rtl';
		}
		if ( $body_classes ) {
			$body_classes = ' ' . $body_classes;
		}
		$response = WP_Page_Response::for_view(
			ABSPATH . 'views/wp-admin/install-header.php',
			array(
				'body_classes' => $body_classes,
			)
		);
		$response->send();
	}

	/** @see display_setup_form() */
	public static function display_setup_form( &$wpdb, &$wp_request_post, &$request_parameters, $error = null ) {
		$user_table = WP_Install_Schema_Transaction::has_user_table( $wpdb );

		// Ensure that sites appear in search engines by default.
		$blog_public = 1;
		if ( isset( $wp_request_post['weblog_title'] ) ) {
			$blog_public = isset( $wp_request_post['blog_public'] ) ? (int) $wp_request_post['blog_public'] : $blog_public;
		}

		$weblog_title = isset( $wp_request_post['weblog_title'] ) ? trim( WP_Formatting_Functions::wp_unslash( $wp_request_post['weblog_title'] ) ) : '';
		$user_name    = isset( $wp_request_post['user_name'] ) ? trim( WP_Formatting_Functions::wp_unslash( $wp_request_post['user_name'] ) ) : '';
		$admin_email  = isset( $wp_request_post['admin_email'] ) ? trim( WP_Formatting_Functions::wp_unslash( $wp_request_post['admin_email'] ) ) : '';

		$password_submitted = isset( $wp_request_post['admin_password'] );
		$initial_password   = '';
		if ( ! $user_table ) {
			$initial_password = $password_submitted ? stripslashes( $wp_request_post['admin_password'] ) : wp_generate_password( 18 );
		}

		$response = WP_Page_Response::for_view(
			ABSPATH . 'views/wp-admin/install-form.php',
			array(
				'error'              => $error,
				'user_table'         => $user_table,
				'blog_public'        => $blog_public,
				'weblog_title'       => $weblog_title,
				'user_name'          => $user_name,
				'admin_email'        => $admin_email,
				'password_submitted' => $password_submitted,
				'initial_password'   => $initial_password,
				'language'           => $request_parameters['language'] ?? '',
			)
		);
		$response->send();
	}
}
