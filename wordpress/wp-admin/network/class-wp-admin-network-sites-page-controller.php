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

	public function confirmation_messages(): array {
		// A list of valid actions and their associated messaging for confirmation output.
		return array(
			/* translators: %s: Site URL. */
			'activateblog'   => __( 'You are about to remove the deletion flag from the site %s.' ),
			/* translators: %s: Site URL. */
			'deactivateblog' => __( 'You are about to flag the site %s for deletion.' ),
			/* translators: %s: Site URL. */
			'unarchiveblog'  => __( 'You are about to unarchive the site %s.' ),
			/* translators: %s: Site URL. */
			'archiveblog'    => __( 'You are about to archive the site %s.' ),
			/* translators: %s: Site URL. */
			'unspamblog'     => __( 'You are about to unspam the site %s.' ),
			/* translators: %s: Site URL. */
			'spamblog'       => __( 'You are about to mark the site %s as spam.' ),
			/* translators: %s: Site URL. */
			'deleteblog'     => __( 'You are about to delete the site %s.' ),
			/* translators: %s: Site URL. */
			'unmatureblog'   => __( 'You are about to mark the site %s as mature.' ),
			/* translators: %s: Site URL. */
			'matureblog'     => __( 'You are about to mark the site %s as not mature.' ),
		);
	}

	public function confirmation( int $id, $site_action, array $manage_actions ): WP_Page_Response {
		if ( ! array_key_exists( $site_action, $manage_actions ) ) {
			\wp_die( __( 'The requested action is not valid.' ) );
		}

		// The mature/unmature UI exists only as external code. Check the "confirm" nonce for backward compatibility.
		if ( 'matureblog' === $site_action || 'unmatureblog' === $site_action ) {
			($this->check_referer)( 'confirm' );
		} else {
			($this->check_referer)( $site_action . '_' . $id );
		}

		if ( ! headers_sent() ) {
			WP_Functions_Functions::nocache_headers();
			WP_Page_Response::for_headers( array( 'Content-Type: text/html; charset=utf-8' ) )->send();
		}

		if ( WP_Functions_Functions::is_main_site( $id ) ) {
			\wp_die( __( 'Sorry, you are not allowed to change the current site.' ) );
		}

		$site_details = WP_MS_Site_Functions::get_site( $id );
		$site_address = WP_Formatting_Functions::untrailingslashit( $site_details->domain . $site_details->path );
		$submit       = __( 'Confirm' );


		return WP_Page_Response::for_view(
			ABSPATH . 'views/wp-admin/network/site-confirm.php',
			array(
				'site_action'          => $site_action,
				'id'                   => $id,
				'site_address'         => $site_address,
				'submit'               => $submit,
				'confirmation_message' => $manage_actions[ $site_action ],
			)
		);
	}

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

	public function bulk_action( int $id, array &$post ): array {
		if ( ! isset( $post['action'], $post['allblogs'] ) ) {
			return array(
				'location'      => WP_Functions_Functions::remove_query_arg(
					array( '_wp_http_referer', '_wpnonce' ),
					\add_query_arg( $post, WP_Link_Template_Functions::network_admin_url( 'sites.php' ) )
				),
				'safe_redirect' => false,
			);
		}

		$action         = $post['action'];
		$updated_action = '';
		foreach ( (array) $post['allblogs'] as $site_id ) {
			$site_id = (int) $site_id;
			if ( 0 === $site_id || WP_Functions_Functions::is_main_site( $site_id ) ) {
				\wp_die( __( 'Sorry, you are not allowed to change the current site.' ) );
				continue;
			}

			if ( 'delete' === $action ) {
				return array( 'confirm' => true );
			}

			if ( 'spam' === $action || 'notspam' === $action ) {
				$updated_action = 'spam' === $action ? 'all_spam' : 'all_notspam';
				($this->update_status)( $site_id, 'spam', 'spam' === $action ? '1' : '0' );
			}
		}

		if ( ! in_array( $action, array( 'delete', 'spam', 'notspam' ), true ) ) {
			$redirect_to = \wp_get_referer();
			$blogs       = (array) $post['allblogs'];

			/** This action is documented in wp-admin/network/site-themes.php */
			$redirect_to = apply_filters( 'handle_network_bulk_actions-' . \get_current_screen()->id, $redirect_to, $action, $blogs, $id ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores

			return array( 'location' => $redirect_to, 'safe_redirect' => true );
		}

		return array( 'updated_action' => $updated_action );
	}

	public function bulk_delete_form( array &$post ): WP_Page_Response {
		$sites_to_confirm = array();
		foreach ( $post['allblogs'] as $selected_site_id ) {
			$selected_site_id   = (int) $selected_site_id;
			$site               = WP_MS_Site_Functions::get_site( $selected_site_id );
			$sites_to_confirm[] = array(
				'id'      => $selected_site_id,
				'address' => WP_Formatting_Functions::untrailingslashit( $site->domain . $site->path ),
			);
		}

		return WP_Page_Response::for_view(
			ABSPATH . 'views/wp-admin/network/sites-confirm-delete.php',
			array( 'sites_to_confirm' => $sites_to_confirm )
		);
	}
}
