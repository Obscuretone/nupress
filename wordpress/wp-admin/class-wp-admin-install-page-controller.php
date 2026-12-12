<?php
/**
 * Validates and runs the WordPress installer submission.
 *
 * @package WordPress
 * @subpackage Administration
 */

class WP_Admin_Install_Page_Controller {
	public function __construct(
		private Closure $display_setup_form,
		private Closure $install
	) {}

	public function submit( array &$post, &$wpdb, &$loaded_language ): ?WP_Page_Response {
		// Fill in the data we gathered.
		$weblog_title         = isset( $post['weblog_title'] ) ? trim( WP_Formatting_Functions::wp_unslash( $post['weblog_title'] ) ) : '';
		$user_name            = isset( $post['user_name'] ) ? trim( WP_Formatting_Functions::wp_unslash( $post['user_name'] ) ) : '';
		$admin_password       = isset( $post['admin_password'] ) ? WP_Formatting_Functions::wp_unslash( $post['admin_password'] ) : '';
		$admin_password_check = isset( $post['admin_password2'] ) ? WP_Formatting_Functions::wp_unslash( $post['admin_password2'] ) : '';
		$admin_email          = isset( $post['admin_email'] ) ? trim( WP_Formatting_Functions::wp_unslash( $post['admin_email'] ) ) : '';
		$public               = isset( $post['blog_public'] ) ? (int) $post['blog_public'] : 1;

		// Check email address.
		$error = false;
		if ( empty( $user_name ) ) {
			// TODO: Poka-yoke.
			($this->display_setup_form)( __( 'Please provide a valid username.' ) );
			$error = true;
		} elseif ( WP_Formatting_Functions::sanitize_user( $user_name, true ) !== $user_name ) {
			($this->display_setup_form)( __( 'The username you provided has invalid characters.' ) );
			$error = true;
		} elseif ( $admin_password !== $admin_password_check ) {
			// TODO: Poka-yoke.
			($this->display_setup_form)( __( 'Your passwords do not match. Please try again.' ) );
			$error = true;
		} elseif ( empty( $admin_email ) ) {
			// TODO: Poka-yoke.
			($this->display_setup_form)( __( 'You must provide an email address.' ) );
			$error = true;
		} elseif ( ! WP_Formatting_Functions::is_email( $admin_email ) ) {
			// TODO: Poka-yoke.
			($this->display_setup_form)( __( 'Sorry, that is not a valid email address. Email addresses look like <code>username@example.com</code>.' ) );
			$error = true;
		}

		if ( false === $error ) {
			$wpdb->show_errors();
			$result = ($this->install)( $weblog_title, $user_name, $admin_email, $public, '', WP_Formatting_Functions::wp_slash( $admin_password ), $loaded_language );
			return WP_Page_Response::for_view(
				ABSPATH . 'views/wp-admin/install-success.php',
				array(
					'user_name'            => $user_name,
					'result'               => $result,
					'admin_password_check' => $admin_password_check,
				)
			);
		}

		return null;
	}
}
