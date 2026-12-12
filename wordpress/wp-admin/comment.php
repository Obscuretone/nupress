<?php
/**
 * Comment Management Screen
 *
 * @package WordPress
 * @subpackage Administration
 */

/** Load WordPress Bootstrap */
require_once __DIR__ . '/admin.php';

$parent_file  = 'edit-comments.php';
$submenu_file = 'edit-comments.php';

/**
 * @global string $action
 */
global $action;

$action = ! empty( $_REQUEST['action'] ) ? WP_Formatting_Functions::sanitize_text_field( $_REQUEST['action'] ) : '';

if ( isset( $_POST['deletecomment'] ) ) {
	$action = 'deletecomment';
}

if ( 'cdc' === $action ) {
	$action = 'delete';
} elseif ( 'mac' === $action ) {
	$action = 'approve';
}

if ( isset( $_GET['dt'] ) ) {
	if ( 'spam' === $_GET['dt'] ) {
		$action = 'spam';
	} elseif ( 'trash' === $_GET['dt'] ) {
		$action = 'trash';
	}
}

if ( isset( $_REQUEST['c'] ) ) {
	$comment_id = WP_Load_Functions::absint( $_REQUEST['c'] );
	$comment    = \get_comment( $comment_id );

	// Prevent actions on a comment associated with a trashed post.
	if ( $comment && 'trash' === WP_Post_Functions::get_post_status( $comment->comment_post_ID ) ) {
		\wp_die(
			__( 'You cannot edit this comment because the associated post is in the Trash. Please restore the post first, then try again.' )
		);
	}
} else {
	$comment_id = 0;
	$comment    = null;
}

$controller = new WP_Admin_Comment_Page_Controller(
	$_REQUEST,
	$_POST,
	check_admin_referer( ... ),
	\get_comment( ... ),
	WP_Capabilities_Functions::current_user_can( ... ),
	\edit_comment( ... )
);

switch ( $action ) {

	case 'editcomment':
		// Used in the HTML title tag.
		$title = __( 'Edit Comment' );

		\get_current_screen()->add_help_tab(
			array(
				'id'      => 'overview',
				'title'   => __( 'Overview' ),
				'content' =>
					'<p>' . __( 'You can edit the information left in a comment if needed. This is often useful when you notice that a commenter has made a typographical error.' ) . '</p>' .
					'<p>' . __( 'You can also moderate the comment from this screen using the Status box, where you can also change the timestamp of the comment.' ) . '</p>',
			)
		);

		\get_current_screen()->set_help_sidebar(
			'<p><strong>' . __( 'For more information:' ) . '</strong></p>' .
			'<p>' . __( '<a href="https://wordpress.org/documentation/article/comments-screen/">Documentation on Comments</a>' ) . '</p>' .
			'<p>' . __( '<a href="https://wordpress.org/support/forums/">Support forums</a>' ) . '</p>'
		);

		WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'comment' );
		require_once ABSPATH . 'wp-admin/admin-header.php';

		$response = $controller->edit_form( $comment_id, $comment );
		global $hook_suffix;
		return WP_Admin_Template_Functions::with_admin_footer( $response, $hook_suffix )->finish( __FILE__ );

	case 'delete':
	case 'approve':
	case 'trash':
	case 'spam':
		// Used in the HTML title tag.
		$title = __( 'Moderate Comment' );

		$redirect = $controller->moderation_redirect( $action, $comment_id, $comment );
		if ( null !== $redirect ) {
			wp_redirect( $redirect );
			die();
		}

		require_once ABSPATH . 'wp-admin/admin-header.php';

		$response = $controller->moderation_form( $action, $comment_id, $title, $comment, $post_id );
		global $hook_suffix;
		return WP_Admin_Template_Functions::with_admin_footer( $response, $hook_suffix )->finish( __FILE__ );

	case 'deletecomment':
	case 'trashcomment':
	case 'untrashcomment':
	case 'spamcomment':
	case 'unspamcomment':
	case 'approvecomment':
	case 'unapprovecomment':
		$redir = $controller->moderate( $action, $comment_id, $comment );
		wp_redirect( $redir );
		die;

	case 'editedcomment':
		$location = $controller->save( $comment_id );
		wp_redirect( $location );
		exit;

	default:
		\wp_die( __( 'Unknown action.' ) );

} // End switch.

require_once ABSPATH . 'wp-admin/admin-footer.php';
