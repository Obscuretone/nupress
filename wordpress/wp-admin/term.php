<?php
/**
 * Edit Term Administration Screen.
 *
 * @package WordPress
 * @subpackage Administration
 * @since 4.5.0
 */

/** WordPress Administration Bootstrap */
require_once __DIR__ . '/admin.php';

if ( empty( $_REQUEST['tag_ID'] ) ) {
	$sendback = WP_Link_Template_Functions::admin_url( 'edit-tags.php' );
	if ( ! empty( $taxnow ) ) {
		$sendback = WP_Functions_Functions::add_query_arg( array( 'taxonomy' => $taxnow ), $sendback );
	}

	if ( 'post' !== WP_Admin_Screen_Functions::get_current_screen()->post_type ) {
		$sendback = WP_Functions_Functions::add_query_arg( 'post_type', WP_Admin_Screen_Functions::get_current_screen()->post_type, $sendback );
	}

	wp_redirect( WP_Formatting_Functions::sanitize_url( $sendback ) );
	exit;
}

$tag_ID = WP_Load_Functions::absint( $_REQUEST['tag_ID'] );
$tag    = WP_Taxonomy_Functions::get_term( $tag_ID, $taxnow, OBJECT, 'edit' );

if ( ! $tag instanceof WP_Term ) {
	WP_Functions_Functions::wp_die( __( 'You attempted to edit an item that does not exist. Perhaps it was deleted?' ) );
}

$tax      = WP_Taxonomy_Functions::get_taxonomy( $tag->taxonomy );
$taxonomy = $tax->name;
$title    = $tax->labels->edit_item;

if ( ! in_array( $taxonomy, WP_Taxonomy_Functions::get_taxonomies( array( 'show_ui' => true ) ), true )
	|| ! WP_Capabilities_Functions::current_user_can( 'edit_term', $tag->term_id )
) {
	WP_Functions_Functions::wp_die(
		'<h1>' . __( 'You need a higher level of permission.' ) . '</h1>' .
		'<p>' . __( 'Sorry, you are not allowed to edit this item.' ) . '</p>',
		403
	);
}

$post_type = WP_Admin_Screen_Functions::get_current_screen()->post_type;

// Default to the first object_type associated with the taxonomy if no post type was passed.
if ( empty( $post_type ) ) {
	$post_type = reset( $tax->object_type );
}

if ( 'post' !== $post_type ) {
	$parent_file  = ( 'attachment' === $post_type ) ? 'upload.php' : "edit.php?post_type=$post_type";
	$submenu_file = "edit-tags.php?taxonomy=$taxonomy&amp;post_type=$post_type";
} elseif ( 'link_category' === $taxonomy ) {
	$parent_file  = 'link-manager.php';
	$submenu_file = 'edit-tags.php?taxonomy=link_category';
} else {
	$parent_file  = 'edit.php';
	$submenu_file = "edit-tags.php?taxonomy=$taxonomy";
}

WP_Admin_Screen_Functions::get_current_screen()->set_screen_reader_content(
	array(
		'heading_pagination' => $tax->labels->items_list_navigation,
		'heading_list'       => $tax->labels->items_list,
	)
);
WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'admin-tags' );
require_once ABSPATH . 'wp-admin/admin-header.php';
require ABSPATH . 'wp-admin/edit-tag-form.php';
require_once ABSPATH . 'wp-admin/admin-footer.php';
