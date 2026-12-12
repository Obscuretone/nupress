<?php
/**
 * Handles the Site Health HTTPS migration request.
 *
 * @package WordPress
 * @subpackage Administration
 */

class WP_Admin_Site_Health_Action_Controller {
	public function update_https(): void {
		check_admin_referer( 'wp_update_https' );

		if ( ! WP_Capabilities_Functions::current_user_can( 'update_https' ) ) {
			\wp_die( __( 'Sorry, you are not allowed to update this site to HTTPS.' ), 403 );
		}

		if ( ! WP_HTTPS_Detection_Functions::wp_is_https_supported() ) {
			\wp_die( __( 'It looks like HTTPS is not supported for your website at this point.' ) );
		}

		$result = WP_HTTPS_Migration_Functions::wp_update_urls_to_https();

		wp_redirect( \add_query_arg( 'https_updated', (int) $result, \wp_get_referer() ) );
	}
}
