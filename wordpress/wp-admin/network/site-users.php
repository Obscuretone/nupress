<?php
/**
 * Edit Site Users Administration Screen
 *
 * @package WordPress
 * @subpackage Multisite
 * @since 3.1.0
 */

/** Load WordPress Administration Bootstrap */
require_once __DIR__ . '/admin.php';

if ( ! WP_Capabilities_Functions::current_user_can( 'manage_sites' ) ) {
	\wp_die( __( 'Sorry, you are not allowed to edit this site.' ), 403 );
}

$wp_list_table = \_get_list_table( 'WP_Users_List_Table' );
$wp_list_table->prepare_items();

\get_current_screen()->add_help_tab( WP_Admin_MS_Functions::get_site_screen_help_tab_args() );
\get_current_screen()->set_help_sidebar( WP_Admin_MS_Functions::get_site_screen_help_sidebar_content() );

\get_current_screen()->set_screen_reader_content(
	array(
		'heading_views'      => __( 'Filter site users list' ),
		'heading_pagination' => __( 'Site users list navigation' ),
		'heading_list'       => __( 'Site users list' ),
	)
);

$_SERVER['REQUEST_URI'] = WP_Functions_Functions::remove_query_arg( 'update', $_SERVER['REQUEST_URI'] );
$referer                = WP_Functions_Functions::remove_query_arg( 'update', \wp_get_referer() );

if ( ! empty( $_REQUEST['paged'] ) ) {
	$referer = \add_query_arg( 'paged', (int) $_REQUEST['paged'], $referer );
}

$id = isset( $_REQUEST['id'] ) ? (int) $_REQUEST['id'] : 0;

if ( ! $id ) {
	\wp_die( __( 'Invalid site ID.' ) );
}

$details = WP_MS_Site_Functions::get_site( $id );
if ( ! $details ) {
	\wp_die( __( 'The requested site does not exist.' ) );
}

if ( ! WP_Admin_MS_Functions::can_edit_network( $details->site_id ) ) {
	\wp_die( __( 'Sorry, you are not allowed to access this page.' ), 403 );
}

$is_main_site = WP_Functions_Functions::is_main_site( $id );

\switch_to_blog( $id );

$action = $wp_list_table->current_action();

if ( $action ) {
	$controller = WP_Page_Controller_Factories::for_page( __FILE__, 'admin-network-site-users', $_lab_page_factory ?? null )();
	wp_safe_redirect( $controller->update( $id, $action, $referer, $_REQUEST, $_GET, $_POST ) );
	exit;
}

\restore_current_blog();

if ( isset( $_GET['action'] ) && 'update-site' === $_GET['action'] ) {
	wp_safe_redirect( $referer );
	exit;
}

WP_Admin_Screen_Functions::add_screen_option( 'per_page' );

// Used in the HTML title tag.
/* translators: %s: Site title. */
$title = sprintf( __( 'Edit Site: %s' ), WP_Formatting_Functions::esc_html( $details->blogname ) );

$parent_file  = 'sites.php';
$submenu_file = 'sites.php';

/**
 * Filters whether to show the Add Existing User form on the Multisite Users screen.
 *
 * @since 3.1.0
 *
 * @param bool $bool Whether to show the Add Existing User form. Default true.
 */
if ( ! WP_MS_Functions_Functions::wp_is_large_network( 'users' ) && apply_filters( 'show_network_site_users_add_existing_form', true ) ) {
	WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'user-suggest' );
}

require_once ABSPATH . 'wp-admin/admin-header.php';

$response = WP_Page_Response::for_view(
	ABSPATH . 'views/wp-admin/network/site-users.php',
	array(
		'title'         => &$title,
		'id'            => $id,
		'wp_list_table' => $wp_list_table,
		'update_notice' => $_GET['update'] ?? null,
	)
);
return $response->finish( __FILE__ );
