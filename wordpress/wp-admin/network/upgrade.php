<?php
/**
 * Multisite upgrade administration panel.
 *
 * @package WordPress
 * @subpackage Multisite
 * @since 3.0.0
 */

/** Load WordPress Administration Bootstrap */
require_once __DIR__ . '/admin.php';

WP_HTTP_Functions::register_legacy_functions();

/**
 * @global int $wp_db_version WordPress database version.
 */
global $wp_db_version;

// Used in the HTML title tag.
$title       = __( 'Upgrade Network' );
$parent_file = 'upgrade.php';

\get_current_screen()->add_help_tab(
	array(
		'id'      => 'overview',
		'title'   => __( 'Overview' ),
		'content' =>
			'<p>' . __( 'Only use this screen once you have updated to a new version of WordPress through Updates/Available Updates (via the Network Administration navigation menu or the Toolbar). Clicking the Upgrade Network button will step through each site in the network, five at a time, and make sure any database updates are applied.' ) . '</p>' .
			'<p>' . __( 'If a version update to core has not happened, clicking this button will not affect anything.' ) . '</p>' .
			'<p>' . __( 'If this process fails for any reason, users logging in to their sites will force the same update.' ) . '</p>',
	)
);

\get_current_screen()->set_help_sidebar(
	'<p><strong>' . __( 'For more information:' ) . '</strong></p>' .
	'<p>' . __( '<a href="https://developer.wordpress.org/advanced-administration/multisite/admin/#network-admin-updates-screen">Documentation on Upgrade Network</a>' ) . '</p>' .
	'<p>' . __( '<a href="https://wordpress.org/support/forums/">Support forums</a>' ) . '</p>'
);

require_once ABSPATH . 'wp-admin/admin-header.php';

if ( ! WP_Capabilities_Functions::current_user_can( 'upgrade_network' ) ) {
	\wp_die( __( 'Sorry, you are not allowed to access this page.' ), 403 );
}

$action             = $_GET['action'] ?? 'show';
$completed_sites    = array();
$next_offset        = null;
$upgrade_error      = null;
$db_update_required = false;

switch ( $action ) {
	case 'upgrade':
		$n = ( isset( $_GET['n'] ) ) ? (int) $_GET['n'] : 0;

		if ( $n < 5 ) {
			WP_Option_Functions::update_site_option( 'wpmu_upgrade_site', $wp_db_version );
		}

		$site_ids = WP_MS_Site_Functions::get_sites(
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

			$response = WP_HTTP_Functions::wp_remote_get(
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
		$db_update_required = (int) WP_Option_Functions::get_site_option( 'wpmu_upgrade_site' ) !== $wp_db_version;
		break;
}

$response = WP_Page_Response::for_view(
	ABSPATH . 'views/wp-admin/network/upgrade.php',
	array(
		'completed_sites'    => $completed_sites,
		'next_offset'        => $next_offset,
		'upgrade_failed'     => null !== $upgrade_error,
		'db_update_required' => $db_update_required,
	)
);
$response->send();

if ( null !== $upgrade_error ) {
	\wp_die( $upgrade_error );
}
