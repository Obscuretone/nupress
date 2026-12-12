<?php
/**
 * Handles network administration actions on individual sites.
 *
 * @package WordPress
 * @subpackage Multisite
 */

class WP_Admin_Network_Sites_Page_Controller {
	public function __construct( private Closure $update_status ) {}

	public function update_site( int $id, $action ): string {
		switch ( $action ) {
			case 'deleteblog':
				if ( ! WP_Capabilities_Functions::current_user_can( 'delete_sites' ) ) {
					\wp_die( __( 'Sorry, you are not allowed to access this page.' ), '', array( 'response' => 403 ) );
				}

				$updated_action = 'not_deleted';
				if ( 0 !== $id && ! WP_Functions_Functions::is_main_site( $id ) && WP_Capabilities_Functions::current_user_can( 'delete_site', $id ) ) {
					WP_Admin_MS_Functions::wpmu_delete_blog( $id, true );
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
}
