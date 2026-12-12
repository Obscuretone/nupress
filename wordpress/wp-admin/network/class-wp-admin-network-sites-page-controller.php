<?php
/**
 * Handles network administration actions on sites.
 *
 * @package WordPress
 * @subpackage Multisite
 */

class WP_Admin_Network_Sites_Page_Controller {
	public function __construct(
		private Closure $update_status,
		private Closure $check_referer,
		private Closure $delete_site
	) {}

	public function update_site( int $id, $action ): string {
		switch ( $action ) {
			case 'deleteblog':
				if ( ! WP_Capabilities_Functions::current_user_can( 'delete_sites' ) ) {
					\wp_die( __( 'Sorry, you are not allowed to access this page.' ), '', array( 'response' => 403 ) );
				}

				$updated_action = 'not_deleted';
				if ( 0 !== $id && ! WP_Functions_Functions::is_main_site( $id ) && WP_Capabilities_Functions::current_user_can( 'delete_site', $id ) ) {
					($this->delete_site)( $id, true );
					$updated_action = 'delete';
				}
				return $updated_action;

			case 'archiveblog':
			case 'unarchiveblog':
				($this->update_status)( $id, 'archived', ( 'archiveblog' === $action ) ? '1' : '0' );
				break;

			case 'activateblog':
				($this->update_status)( $id, 'deleted', '0' );

				/**
				 * Fires after a network site has its deletion flag removed.
				 *
				 * @since MU (3.0.0)
				 *
				 * @param int $id The ID of the reactivated site.
				 */
				do_action( 'activate_blog', $id );
				break;

			case 'deactivateblog':
				/**
				 * Fires before a network site is flagged for deletion.
				 *
				 * @since MU (3.0.0)
				 *
				 * @param int $id The ID of the site being flagged for deletion.
				 */
				do_action( 'deactivate_blog', $id );

				($this->update_status)( $id, 'deleted', '1' );
				break;

			case 'unspamblog':
			case 'spamblog':
				($this->update_status)( $id, 'spam', ( 'spamblog' === $action ) ? '1' : '0' );
				break;

			case 'unmatureblog':
			case 'matureblog':
				($this->update_status)( $id, 'mature', ( 'matureblog' === $action ) ? '1' : '0' );
				break;
		}

		return '';
	}
	public function delete_sites( array &$post ): string {
		$updated_action = '';
		($this->check_referer)( 'ms-delete-sites' );

		foreach ( (array) $post['site_ids'] as $site_id ) {
			$site_id = (int) $site_id;

			if ( WP_Functions_Functions::is_main_site( $site_id ) ) {
				continue;
			}

			if ( ! WP_Capabilities_Functions::current_user_can( 'delete_site', $site_id ) ) {
				$site         = WP_MS_Site_Functions::get_site( $site_id );
				$site_address = WP_Formatting_Functions::untrailingslashit( $site->domain . $site->path );

				\wp_die(
					sprintf(
						/* translators: %s: Site URL. */
						__( 'Sorry, you are not allowed to delete the site %s.' ),
						$site_address
					),
					403
				);
			}

			$updated_action = 'all_delete';
			($this->delete_site)( $site_id, true );
		}

		return $updated_action;
	}
}
