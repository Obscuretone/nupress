<?php
/**
 * Manage link administration actions.
 *
 * This page is accessed by the link management pages and handles the forms and
 * Ajax processes for link actions.
 *
 * @package WordPress
 * @subpackage Administration
 */

/** Load WordPress Administration Bootstrap */
require_once __DIR__ . '/admin.php';

$action  = ! empty( $_REQUEST['action'] ) ? WP_Formatting_Functions::sanitize_text_field( $_REQUEST['action'] ) : '';
$cat_id  = ! empty( $_REQUEST['cat_id'] ) ? WP_Load_Functions::absint( $_REQUEST['cat_id'] ) : 0;
$link_id = ! empty( $_REQUEST['link_id'] ) ? WP_Load_Functions::absint( $_REQUEST['link_id'] ) : 0;

if ( ! WP_Capabilities_Functions::current_user_can( 'manage_links' ) ) {
	\wp_link_manager_disabled_message();
}

if ( ! empty( $_POST['deletebookmarks'] ) ) {
	$action = 'deletebookmarks';
}
if ( ! empty( $_POST['move'] ) ) {
	$action = 'move';
}
if ( ! empty( $_POST['linkcheck'] ) ) {
	$linkcheck = $_POST['linkcheck'];
}

$this_file = WP_Link_Template_Functions::admin_url( 'link-manager.php' );

$controller = WP_Page_Controller_Factories::for_page( __FILE__, 'admin-link', $_lab_page_factory ?? null )( $action, $this_file, $_GET, $_POST );
$result = $controller( $link_id, $linkcheck ?? null );
if ( null !== $result ) {
	wp_redirect( $result['redirect'] );
	exit;
}

if ( 'edit' === $action ) {
	WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'link' );
	WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'xfn' );

	if ( \wp_is_mobile() ) {
		WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'jquery-touch-punch' );
	}

	$parent_file  = 'link-manager.php';
	$submenu_file = 'link-manager.php';
	// Used in the HTML title tag.
	$title = __( 'Edit Link' );

	$link_id = (int) $_GET['link_id'];

	$link = $controller->get_edit_link( $link_id );

	require ABSPATH . 'wp-admin/edit-link-form.php';
	require_once ABSPATH . 'wp-admin/admin-footer.php';
}
