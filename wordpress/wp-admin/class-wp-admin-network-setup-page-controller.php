<?php
/**
 * Handles the Network Setup installation request.
 *
 * @package WordPress
 * @subpackage Administration
 */

class WP_Admin_Network_Setup_Page_Controller {
	public function __construct(
		private Closure $network_domain_check,
		private Closure $get_clean_basedomain,
		private Closure $install_network,
		private Closure $populate_network
	) {}

	public function setup( bool $install_requested, array &$post ): array {
		if ( ! $install_requested ) {
			return array( WP_Load_Functions::is_multisite() || ($this->network_domain_check)(), false );
		}

		($this->install_network)();
		$base              = parse_url( WP_Formatting_Functions::trailingslashit( \get_option( 'home' ) ), PHP_URL_PATH );
		$subdomain_install = WP_Admin_Network_Functions::allow_subdomain_install() ? ! empty( $post['subdomain_install'] ) : false;
		if ( ($this->network_domain_check)() ) {
			return array( true, false );
		}

		$result = ($this->populate_network)(
			1,
			($this->get_clean_basedomain)(),
			WP_Formatting_Functions::sanitize_email( $post['email'] ),
			WP_Formatting_Functions::wp_unslash( $post['sitename'] ),
			$base,
			$subdomain_install
		);
		if ( WP_Load_Functions::is_wp_error( $result ) ) {
			return array( 1 === count( $result->get_error_codes() ) && 'no_wildcard_dns' === $result->get_error_code(), $result );
		}

		return array( true, false );
	}
}
