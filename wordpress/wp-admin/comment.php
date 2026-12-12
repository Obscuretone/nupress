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

		if ( ! $comment ) {
			WP_Admin_Comment_Functions::comment_footer_die( __( 'Invalid comment ID.' ) . sprintf( ' <a href="%s">' . __( 'Go back' ) . '</a>.', 'javascript:history.go(-1)' ) );
		}

		if ( ! WP_Capabilities_Functions::current_user_can( 'edit_comment', $comment_id ) ) {
			WP_Admin_Comment_Functions::comment_footer_die( __( 'Sorry, you are not allowed to edit this comment.' ) );
		}

		if ( 'trash' === $comment->comment_approved ) {
			WP_Admin_Comment_Functions::comment_footer_die( __( 'This comment is in the Trash. Please move it out of the Trash if you want to edit it.' ) );
		}

		$comment = WP_Admin_Comment_Functions::get_comment_to_edit( $comment_id );

		$response = WP_Page_Response::for_view( ABSPATH . 'wp-admin/edit-form-comment.php', array() );
		$response->send();

		break;

	case 'delete':
	case 'approve':
	case 'trash':
	case 'spam':
		// Used in the HTML title tag.
		$title = __( 'Moderate Comment' );

		if ( ! $comment ) {
			wp_redirect( WP_Link_Template_Functions::admin_url( 'edit-comments.php?error=1' ) );
			die();
		}

		if ( ! WP_Capabilities_Functions::current_user_can( 'edit_comment', $comment->comment_ID ) ) {
			wp_redirect( WP_Link_Template_Functions::admin_url( 'edit-comments.php?error=2' ) );
			die();
		}

		// No need to re-approve/re-trash/re-spam a comment.
		if ( str_replace( '1', 'approve', $comment->comment_approved ) === $action ) {
			wp_redirect( WP_Link_Template_Functions::admin_url( 'edit-comments.php?same=' . $comment_id ) );
			die();
		}

		require_once ABSPATH . 'wp-admin/admin-header.php';

		$formaction    = $action . 'comment';
		$nonce_action  = ( 'approve' === $action ) ? 'approve-comment_' : 'delete-comment_';
		$nonce_action .= $comment_id;

		$response = WP_Page_Response::for_view(
			ABSPATH . 'views/wp-admin/comment-moderation.php',
			array(
				'action'       => $action,
				'title'        => &$title,
				'comment'      => &$comment,
				'formaction'   => $formaction,
				'nonce_action' => $nonce_action,
				'post_id'      => &$post_id,
			)
		);
		$response->send();
		break;

	case 'deletecomment':
	case 'trashcomment':
	case 'untrashcomment':
	case 'spamcomment':
	case 'unspamcomment':
	case 'approvecomment':
	case 'unapprovecomment':
		$comment_id = WP_Load_Functions::absint( $_REQUEST['c'] );

		if ( in_array( $action, array( 'approvecomment', 'unapprovecomment' ), true ) ) {
			check_admin_referer( 'approve-comment_' . $comment_id );
		} else {
			check_admin_referer( 'delete-comment_' . $comment_id );
		}

		$noredir = isset( $_REQUEST['noredir'] );

		$comment = \get_comment( $comment_id );
		if ( ! $comment ) {
			WP_Admin_Comment_Functions::comment_footer_die( __( 'Invalid comment ID.' ) . sprintf( ' <a href="%s">' . __( 'Go back' ) . '</a>.', 'edit-comments.php' ) );
		}
		if ( ! WP_Capabilities_Functions::current_user_can( 'edit_comment', $comment->comment_ID ) ) {
			WP_Admin_Comment_Functions::comment_footer_die( __( 'Sorry, you are not allowed to edit comments on this post.' ) );
		}

		if ( \wp_get_referer() && ! $noredir && ! str_contains( \wp_get_referer(), 'comment.php' ) ) {
			$redir = \wp_get_referer();
		} elseif ( \wp_get_original_referer() && ! $noredir ) {
			$redir = \wp_get_original_referer();
		} elseif ( in_array( $action, array( 'approvecomment', 'unapprovecomment' ), true ) ) {
			$redir = WP_Link_Template_Functions::admin_url( 'edit-comments.php?p=' . WP_Load_Functions::absint( $comment->comment_post_ID ) );
		} else {
			$redir = WP_Link_Template_Functions::admin_url( 'edit-comments.php' );
		}

		$redir = WP_Functions_Functions::remove_query_arg( array( 'spammed', 'unspammed', 'trashed', 'untrashed', 'deleted', 'ids', 'approved', 'unapproved' ), $redir );

		switch ( $action ) {
			case 'deletecomment':
				\wp_delete_comment( $comment );
				$redir = \add_query_arg( array( 'deleted' => '1' ), $redir );
				break;
			case 'trashcomment':
				WP_Comment_Functions::wp_trash_comment( $comment );
				$redir = \add_query_arg(
					array(
						'trashed' => '1',
						'ids'     => $comment_id,
					),
					$redir
				);
				break;
			case 'untrashcomment':
				WP_Comment_Functions::wp_untrash_comment( $comment );
				$redir = \add_query_arg( array( 'untrashed' => '1' ), $redir );
				break;
			case 'spamcomment':
				WP_Comment_Functions::wp_spam_comment( $comment );
				$redir = \add_query_arg(
					array(
						'spammed' => '1',
						'ids'     => $comment_id,
					),
					$redir
				);
				break;
			case 'unspamcomment':
				WP_Comment_Functions::wp_unspam_comment( $comment );
				$redir = \add_query_arg( array( 'unspammed' => '1' ), $redir );
				break;
			case 'approvecomment':
				\wp_set_comment_status( $comment, 'approve' );
				$redir = \add_query_arg( array( 'approved' => 1 ), $redir );
				break;
			case 'unapprovecomment':
				\wp_set_comment_status( $comment, 'hold' );
				$redir = \add_query_arg( array( 'unapproved' => 1 ), $redir );
				break;
		}

		wp_redirect( $redir );
		die;

	case 'editedcomment':
		$comment_id      = WP_Load_Functions::absint( $_POST['comment_ID'] );
		$comment_post_id = WP_Load_Functions::absint( $_POST['comment_post_ID'] );

		check_admin_referer( 'update-comment_' . $comment_id );

		$updated = \edit_comment();
		if ( WP_Load_Functions::is_wp_error( $updated ) ) {
			\wp_die( $updated->get_error_message() );
		}

		$location = ( empty( $_POST['referredby'] ) ? "edit-comments.php?p=$comment_post_id" : $_POST['referredby'] ) . '#comment-' . $comment_id;

		/**
		 * Filters the URI the user is redirected to after editing a comment in the admin.
		 *
		 * @since 2.1.0
		 *
		 * @param string $location   The URI the user will be redirected to.
		 * @param int    $comment_id The ID of the comment being edited.
		 */
		$location = apply_filters( 'comment_edit_redirect', $location, $comment_id );

		wp_redirect( $location );
		exit;

	default:
		\wp_die( __( 'Unknown action.' ) );

} // End switch.

require_once ABSPATH . 'wp-admin/admin-footer.php';
