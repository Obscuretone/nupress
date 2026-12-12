<?php
/**
 * Builds the network database upgrade progress response.
 *
 * @package WordPress
 * @subpackage Multisite
 */

class WP_Admin_Network_Upgrade_Page_Controller {
	public function __construct(
		private int $db_version,
		private Closure $get_sites,
		private Closure $remote_get
	) {}

	public function __invoke( $action, array $query, &$upgrade_error ): WP_Page_Response {
		$completed_sites    = array();
		$next_offset        = null;
		$upgrade_error      = null;
		$db_update_required = false;

		switch ( $action ) {
			case 'upgrade':
				$n = ( isset( $query['n'] ) ) ? (int) $query['n'] : 0;

				if ( $n < 5 ) {
					WP_Option_Functions::update_site_option( 'wpmu_upgrade_site', $this->db_version );
				}

				$site_ids = ($this->get_sites)(
					array(
						'spam'                   => 0,
						'deleted'                => 0,
						'archived'               => 0,
						'network_id'             => WP_Load_Functions::get_current_network_id(),
						'number'                 => 5,
						'offset'                 => $n,
						'fields'                 => 'ids',
						'order'                  => 'DESC',
						'orderby'                => 'id',
						'update_site_meta_cache' => false,
					)
				);
				foreach ( (array) $site_ids as $site_id ) {
					\switch_to_blog( $site_id );
					$siteurl     = WP_Link_Template_Functions::site_url();
					$upgrade_url = WP_Link_Template_Functions::admin_url( 'upgrade.php?step=upgrade_db' );
					\restore_current_blog();

					$response = ($this->remote_get)(
						$upgrade_url,
						array(
							'timeout'     => 120,
							'httpversion' => '1.1',
							'sslverify'   => false,
						)
					);

					if ( WP_Load_Functions::is_wp_error( $response ) ) {
						$completed_sites[] = array(
							'url'         => $siteurl,
							'hook_output' => '',
						);
						$upgrade_error = sprintf(
							/* translators: 1: Site URL, 2: Server error message. */
							__( 'Warning! Problem updating %1$s. Your server may not be able to connect to sites running on it. Error message: %2$s' ),
							$siteurl,
							'<em>' . $response->get_error_message() . '</em>'
						);
						break;
					}

					ob_start();
					/**
					 * Fires after the Multisite DB upgrade for each site is complete.
					 *
					 * @since MU (3.0.0)
					 *
					 * @param array $response The upgrade response array.
					 */
					do_action( 'after_mu_upgrade', $response );

					/**
					 * Fires after each site has been upgraded.
					 *
					 * @since MU (3.0.0)
					 *
					 * @param int $site_id The Site ID.
					 */
					do_action( 'wpmu_upgrade_site', $site_id );
					$completed_sites[] = array(
						'url'         => $siteurl,
						'hook_output' => ob_get_clean(),
					);
				}
				$next_offset = $n + 5;
				break;
			case 'show':
			default:
				$db_update_required = (int) WP_Option_Functions::get_site_option( 'wpmu_upgrade_site' ) !== $this->db_version;
				break;
		}

		return WP_Page_Response::for_view(
			ABSPATH . 'views/wp-admin/network/upgrade.php',
			array(
				'completed_sites'    => $completed_sites,
				'next_offset'        => $next_offset,
				'upgrade_failed'     => null !== $upgrade_error,
				'db_update_required' => $db_update_required,
			)
		);
	}
}
