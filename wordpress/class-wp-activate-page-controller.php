<?php
/**
 * Handles account and site activation requests.
 *
 * @package WordPress
 */

class WP_Activate_Page_Controller {
	public function __construct(
		private array $query,
		private array $post,
		private array $cookies,
		private string $cookie_name,
		private string $cookie_path,
		private Closure $activate_signup
	) {}

	/**
	 * Returns the redirect after moving a query key into a cookie, or null to render the result.
	 */
	public function __invoke( array $valid_error_codes, &$key, &$result ): ?string {
		$key    = '';
		$result = null;

		if ( isset( $this->query['key'] ) && isset( $this->post['key'] ) && $this->query['key'] !== $this->post['key'] ) {
			\wp_die( __( 'A key value mismatch has been detected. Please follow the link provided in your activation email.' ), __( 'An error occurred during the activation' ), 400 );
		} elseif ( ! empty( $this->query['key'] ) ) {
			$key = WP_Formatting_Functions::sanitize_text_field( $this->query['key'] );
		} elseif ( ! empty( $this->post['key'] ) ) {
			$key = WP_Formatting_Functions::sanitize_text_field( $this->post['key'] );
		}

		if ( $key ) {
			$redirect_url = WP_Functions_Functions::remove_query_arg( 'key' );

			if ( WP_Functions_Functions::remove_query_arg( false ) !== $redirect_url ) {
				WP_Page_Response::for_headers(
					cookies: array( array( $this->cookie_name, $key, 0, $this->cookie_path, COOKIE_DOMAIN, \is_ssl(), true ) )
				)->send();
				return $redirect_url;
			} else {
				$result = ($this->activate_signup)( $key );
			}
		}

		if ( null === $result && isset( $this->cookies[ $this->cookie_name ] ) ) {
			$key    = $this->cookies[ $this->cookie_name ];
			$result = ($this->activate_signup)( $key );
			WP_Page_Response::for_headers(
				cookies: array( array( $this->cookie_name, ' ', time() - YEAR_IN_SECONDS, $this->cookie_path, COOKIE_DOMAIN, \is_ssl(), true ) )
			)->send();
		}

		if ( null === $result || ( WP_Load_Functions::is_wp_error( $result ) && 'invalid_key' === $result->get_error_code() ) ) {
			WP_Functions_Functions::status_header( 404 );
		} elseif ( WP_Load_Functions::is_wp_error( $result ) ) {
			$error_code = $result->get_error_code();

			if ( ! in_array( $error_code, $valid_error_codes, true ) ) {
				WP_Functions_Functions::status_header( 400 );
			}
		}

		return null;
	}
}
