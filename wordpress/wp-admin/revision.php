<?php
/**
 * Revisions administration panel
 *
 * Requires wp-admin/includes/revision.php.
 *
 * @package WordPress
 * @subpackage Administration
 * @since 2.6.0
 */

/** WordPress Administration Bootstrap */
require_once __DIR__ . '/admin.php';

WP_Admin_Revision_Functions::register_legacy_functions();

/**
 * @global int    $revision_id Optional. The revision ID.
 * @global string $action      The action to take. Accepts 'restore', 'view', or 'edit'.
 * @global int    $from        The revision to compare from.
 * @global int    $to          Optional, required if revision missing. The revision to compare to.
 */

$revision_id = ! empty( $_REQUEST['revision'] ) ? WP_Load_Functions::absint( $_REQUEST['revision'] ) : 0;
$action      = ! empty( $_REQUEST['action'] ) ? WP_Formatting_Functions::sanitize_text_field( $_REQUEST['action'] ) : '';
$from        = ! empty( $_REQUEST['from'] ) && is_numeric( $_REQUEST['from'] ) ? WP_Load_Functions::absint( $_REQUEST['from'] ) : null;
$to          = ! empty( $_REQUEST['to'] ) && is_numeric( $_REQUEST['to'] ) ? WP_Load_Functions::absint( $_REQUEST['to'] ) : null;

if ( ! $revision_id ) {
	$revision_id = $to;
}

$controller = new WP_Admin_Revision_Page_Controller(
	$revision_id,
	$action,
	WP_Revision_Functions::wp_get_post_revision( ... ),
	\get_post( ... ),
	WP_Capabilities_Functions::current_user_can( ... )
);
$redirect = $controller( $post, $revision );

if ( ! empty( $redirect ) ) {
	wp_redirect( $redirect );
	exit;
}

$post_edit_link = WP_Link_Template_Functions::get_edit_post_link();
$post_title     = '<a href="' . WP_Formatting_Functions::esc_url( $post_edit_link ) . '">' . WP_Admin_Template_Functions::_draft_or_post_title() . '</a>';
/* translators: %s: Post title. */
$h1             = sprintf( __( 'Compare Revisions of &#8220;%s&#8221;' ), $post_title );
$return_to_post = '<a href="' . WP_Formatting_Functions::esc_url( $post_edit_link ) . '">' . __( '&larr; Go to editor' ) . '</a>';
// Used in the HTML title tag.
$title = __( 'Revisions' );

// This is so that the correct "Edit" menu item is selected.
if ( ! empty( $post->post_type ) && 'post' !== $post->post_type ) {
	$parent_file = 'edit.php?post_type=' . $post->post_type;
} else {
	$parent_file = 'edit.php';
}
$submenu_file = $parent_file;

WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'revisions' );
WP_Functions_Wp_Scripts_Functions::wp_localize_script( 'revisions', '_wpRevisionsSettings', WP_Admin_Revision_Functions::wp_prepare_revisions_for_js( $post, $revision_id, $from ) );

/* Revisions Help Tab */

$revisions_overview  = '<p>' . __( 'This screen is used for managing your content revisions.' ) . '</p>';
$revisions_overview .= '<p>' . __( 'Revisions are saved copies of your post or page, which are periodically created as you update your content. The red text on the left shows the content that was removed. The green text on the right shows the content that was added.' ) . '</p>';
$revisions_overview .= '<p>' . __( 'From this screen you can review, compare, and restore revisions:' ) . '</p>';
$revisions_overview .= '<ul><li>' . __( 'To navigate between revisions, <strong>drag the slider handle left or right</strong> or <strong>use the Previous or Next buttons</strong>.' ) . '</li>';
$revisions_overview .= '<li>' . __( 'Compare two different revisions by <strong>selecting the &#8220;Compare any two revisions&#8221; box</strong> to the side.' ) . '</li>';
$revisions_overview .= '<li>' . __( 'To restore a revision, <strong>click Restore This Revision</strong>.' ) . '</li></ul>';

\get_current_screen()->add_help_tab(
	array(
		'id'      => 'revisions-overview',
		'title'   => __( 'Overview' ),
		'content' => $revisions_overview,
	)
);

$revisions_sidebar  = '<p><strong>' . __( 'For more information:' ) . '</strong></p>';
$revisions_sidebar .= '<p>' . __( '<a href="https://wordpress.org/documentation/article/revisions/">Revisions Management</a>' ) . '</p>';
$revisions_sidebar .= '<p>' . __( '<a href="https://wordpress.org/support/forums/">Support forums</a>' ) . '</p>';

\get_current_screen()->set_help_sidebar( $revisions_sidebar );

require_once ABSPATH . 'wp-admin/admin-header.php';

$response = WP_Page_Response::for_view(
	ABSPATH . 'views/wp-admin/revision.php',
	array(
		'h1'             => $h1,
		'return_to_post' => $return_to_post,
	)
);
return $response->finish( __FILE__ );
