<?php
/**
 * Updates the current user's primary site from the My Sites dashboard.
 *
 * @package WordPress
 * @subpackage Multisite
 */

class WP_Admin_My_Sites_Page_Controller {
	public function __construct(
		private Closure $check_referer,
		private Closure $get_site,
		private Closure $update_user_meta
	) {}

	public function update( $action, array &$post, &$current_user ): bool {
		if ( 'updateblogsettings' !== $action || ! isset( $post['primary_blog'] ) ) {
			return false;
		}

		($this->check_referer)( 'update-my-sites' );

		$blog = ($this->get_site)( (int) $post['primary_blog'] );
		if ( $blog && isset( $blog->domain ) ) {
			($this->update_user_meta)( $current_user->ID, 'primary_blog', (int) $post['primary_blog'] );
			return true;
		}

		\wp_die( __( 'The primary site you chose does not exist.' ) );

		return false;
	}
}
