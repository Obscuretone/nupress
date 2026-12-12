<?php
/**
 * Multisite sites administration panel.
 *
 * @package WordPress
 * @subpackage Multisite
 * @since 3.0.0
 */

/** Load WordPress Administration Bootstrap */
require_once __DIR__ . '/admin.php';

if ( ! WP_Capabilities_Functions::current_user_can( 'manage_sites' ) ) {
	\wp_die( __( 'Sorry, you are not allowed to access this page.' ), 403 );
}

$wp_list_table = \_get_list_table( 'WP_MS_Sites_List_Table' );
$pagenum       = $wp_list_table->get_pagenum();

// Used in the HTML title tag.
$title       = __( 'Sites' );
$parent_file = 'sites.php';

WP_Admin_Screen_Functions::add_screen_option( 'per_page' );

\get_current_screen()->add_help_tab(
	array(
		'id'      => 'overview',
		'title'   => __( 'Overview' ),
		'content' =>
		'<p>' . __( 'Add Site takes you to the screen for adding a new site to the network. You can search for a site by Name, ID number, or IP address. Screen Options allows you to choose how many sites to display on one page.' ) . '</p>' .
		'<p>' . __( 'This is the main table of all sites on this network.' ) . '</p>' .
			'<p>' . __( 'Hovering over each site reveals seven options (three for the primary site):' ) . '</p>' .
			'<ul><li>' . __( 'An Edit link to a separate Edit Site screen.' ) . '</li>' .
			'<li>' . __( 'Dashboard leads to the Dashboard for that site.' ) . '</li>' .
			'<li>' . __( 'Flag for Deletion, Archive, and Spam which lead to confirmation screens. These actions can be reversed later.' ) . '</li>' .
			'<li>' . __( 'Delete Permanently which is a permanent action after the confirmation screen.' ) . '</li>' .
			'<li>' . __( 'Visit to go to the front-end of the live site.' ) . '</li></ul>',
	)
);

\get_current_screen()->set_help_sidebar(
	'<p><strong>' . __( 'For more information:' ) . '</strong></p>' .
	'<p>' . __( '<a href="https://developer.wordpress.org/advanced-administration/multisite/admin/#network-admin-sites-screen">Documentation on Site Management</a>' ) . '</p>' .
	'<p>' . __( '<a href="https://wordpress.org/support/forum/multisite/">Support forums</a>' ) . '</p>'
);

\get_current_screen()->set_screen_reader_content(
	array(
		'heading_pagination' => __( 'Sites list navigation' ),
		'heading_list'       => __( 'Sites list' ),
	)
);

$id = isset( $_REQUEST['id'] ) ? (int) $_REQUEST['id'] : 0;

if ( isset( $_GET['action'] ) ) {
	/** This action is documented in wp-admin/network/edit.php */
	do_action( 'wpmuadminedit' );

	$controller = new WP_Admin_Network_Sites_Page_Controller(
		\update_blog_status( ... ),
		check_admin_referer( ... ),
		WP_Admin_MS_Functions::wpmu_delete_blog( ... )
	);

	$manage_actions = $controller->confirmation_messages();

	if ( 'confirm' === $_GET['action'] ) {
		// The action2 parameter contains the action being taken on the site.
		$site_action = $_GET['action2'];

		$response = $controller->confirmation( $id, $site_action, $manage_actions );
		require_once ABSPATH . 'wp-admin/admin-header.php';
		global $hook_suffix;
		return WP_Admin_Template_Functions::with_admin_footer( $response, $hook_suffix )->finish( __FILE__, true );
	} elseif ( array_key_exists( $_GET['action'], $manage_actions ) ) {
		$action = $_GET['action'];
		check_admin_referer( $action . '_' . $id );
	} elseif ( 'allblogs' === $_GET['action'] ) {
		check_admin_referer( 'bulk-sites' );
	}

	$updated_action = '';

	switch ( $_GET['action'] ) {

		case 'delete_sites':
			$updated_action = $controller->delete_sites( $_POST );
			break;

		case 'allblogs':
			$result = $controller->bulk_action( $id, $_POST );
			if ( isset( $result['confirm'] ) ) {
				require_once ABSPATH . 'wp-admin/admin-header.php';
				$response = $controller->bulk_delete_form( $_POST );
				global $hook_suffix;
				return WP_Admin_Template_Functions::with_admin_footer( $response, $hook_suffix )->finish( __FILE__, true );
			}

			if ( array_key_exists( 'location', $result ) ) {
				if ( $result['safe_redirect'] ) {
					wp_safe_redirect( $result['location'] );
				} else {
					wp_redirect( $result['location'] );
				}
				exit;
			}

			$updated_action = $result['updated_action'];
			break;

		default:
			$updated_action = $controller->update_site( $id, $_GET['action'] );
			break;
	}

	if ( empty( $updated_action ) && array_key_exists( $_GET['action'], $manage_actions ) ) {
		$updated_action = $_GET['action'];
	}

	if ( ! empty( $updated_action ) ) {
		wp_safe_redirect( \add_query_arg( array( 'updated' => $updated_action ), \wp_get_referer() ) );
		exit;
	}
}

$msg = '';
if ( isset( $_GET['updated'] ) ) {
	$action = $_GET['updated'];

	switch ( $action ) {
		case 'all_notspam':
			$msg = __( 'Sites removed from spam.' );
			break;
		case 'all_spam':
			$msg = __( 'Sites marked as spam.' );
			break;
		case 'all_delete':
			$msg = __( 'Sites permanently deleted.' );
			break;
		case 'delete':
			$msg = __( 'Site permanently deleted.' );
			break;
		case 'not_deleted':
			$msg = __( 'Sorry, you are not allowed to delete that site.' );
			break;
		case 'archiveblog':
			$msg = __( 'Site archived.' );
			break;
		case 'unarchiveblog':
			$msg = __( 'Site unarchived.' );
			break;
		case 'activateblog':
			$msg = __( 'Site deletion flag removed.' );
			break;
		case 'deactivateblog':
			$msg = __( 'Site flagged for deletion.' );
			break;
		case 'unspamblog':
			$msg = __( 'Site removed from spam.' );
			break;
		case 'spamblog':
			$msg = __( 'Site marked as spam.' );
			break;
		default:
			/**
			 * Filters a specific, non-default, site-updated message in the Network admin.
			 *
			 * The dynamic portion of the hook name, `$action`, refers to the non-default
			 * site update action.
			 *
			 * @since 3.1.0
			 *
			 * @param string $msg The update message. Default 'Settings saved'.
			 */
			$msg = apply_filters( "network_sites_updated_message_{$action}", __( 'Settings saved.' ) );
			break;
	}

	if ( ! empty( $msg ) ) {
		$msg = WP_Functions_Functions::wp_get_admin_notice(
			$msg,
			array(
				'type'        => 'success',
				'dismissible' => true,
				'id'          => 'message',
			)
		);
	}
}

$wp_list_table->prepare_items();

require_once ABSPATH . 'wp-admin/admin-header.php';

$response = WP_Page_Response::for_view(
	ABSPATH . 'views/wp-admin/network/sites.php',
	array(
		'has_search'    => isset( $_REQUEST['s'] ) && strlen( $_REQUEST['s'] ),
		's'             => $s ?? '',
		'msg'           => $msg,
		'wp_list_table' => $wp_list_table,
	)
);
return $response->finish( __FILE__ );
