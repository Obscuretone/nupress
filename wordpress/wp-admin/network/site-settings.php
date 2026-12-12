<?php
/**
 * Edit Site Settings Administration Screen
 *
 * @package WordPress
 * @subpackage Multisite
 * @since 3.1.0
 */

/** Load WordPress Administration Bootstrap */
require_once __DIR__ . '/admin.php';

if ( ! WP_Capabilities_Functions::current_user_can( 'manage_sites' ) ) {
	\wp_die( __( 'Sorry, you are not allowed to edit this site.' ) );
}

\get_current_screen()->add_help_tab( WP_Admin_MS_Functions::get_site_screen_help_tab_args() );
\get_current_screen()->set_help_sidebar( WP_Admin_MS_Functions::get_site_screen_help_sidebar_content() );

$id = isset( $_REQUEST['id'] ) ? (int) $_REQUEST['id'] : 0;

$controller = new WP_Admin_Network_Site_Settings_Page_Controller(
	check_admin_referer( ... ),
	WP_Settings_Transaction::save_site_settings( ... )
);
$details = $controller->site( $id );
$is_main_site = WP_Functions_Functions::is_main_site( $id );

if ( isset( $_REQUEST['action'] ) && 'update-site' === $_REQUEST['action'] && is_array( $_POST['option'] ) ) {
	wp_redirect( $controller->save( $id, $_POST['option'] ) );
	exit;
}

$messages = $controller->messages( $_GET['update'] ?? null );

// Used in the HTML title tag.
/* translators: %s: Site title. */
$title = sprintf( __( 'Edit Site: %s' ), WP_Formatting_Functions::esc_html( $details->blogname ) );

$parent_file  = 'sites.php';
$submenu_file = 'sites.php';

require_once ABSPATH . 'wp-admin/admin-header.php';

$response = $controller->form( $wpdb, $id, $is_main_site, $title, $messages );
return $response->finish( __FILE__ );
