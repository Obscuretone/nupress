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

$action = $_GET['action'] ?? 'show';
$controller = new WP_Admin_Network_Upgrade_Page_Controller(
	$wp_db_version,
	WP_MS_Site_Functions::get_sites( ... ),
	WP_HTTP_Functions::wp_remote_get( ... )
);
$response = $controller( $action, $_GET, $upgrade_error );
$response->after_send( static function () use ( &$upgrade_error ) {
	if ( null !== $upgrade_error ) {
		\wp_die( $upgrade_error );
	}
} );
return $response->finish( __FILE__ );
