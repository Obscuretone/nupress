<?php
/**
 * Add Link Administration Screen.
 *
 * @package WordPress
 * @subpackage Administration
 */

/** Load WordPress Administration Bootstrap */
require_once __DIR__ . '/admin.php';

if ( ! WP_Capabilities_Functions::current_user_can( 'manage_links' ) ) {
	WP_Functions_Functions::wp_die( __( 'Sorry, you are not allowed to add links to this site.' ) );
}

// Used in the HTML title tag.
$title       = __( 'Add Link' );
$parent_file = 'link-manager.php';

$action  = ! empty( $_REQUEST['action'] ) ? WP_Formatting_Functions::sanitize_text_field( $_REQUEST['action'] ) : '';
$cat_id  = ! empty( $_REQUEST['cat_id'] ) ? WP_Load_Functions::absint( $_REQUEST['cat_id'] ) : 0;
$link_id = ! empty( $_REQUEST['link_id'] ) ? WP_Load_Functions::absint( $_REQUEST['link_id'] ) : 0;

WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'link' );
WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'xfn' );

if ( WP_Vars_Functions::wp_is_mobile() ) {
	WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'jquery-touch-punch' );
}

$link = WP_Admin_Bookmark_Functions::get_default_link_to_edit();
require ABSPATH . 'wp-admin/edit-link-form.php';

require_once ABSPATH . 'wp-admin/admin-footer.php';
