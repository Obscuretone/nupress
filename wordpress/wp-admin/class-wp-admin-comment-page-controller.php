<?php
/**
 * Handles comment moderation and editing submissions.
 *
 * @package WordPress
 * @subpackage Administration
 */

class WP_Admin_Comment_Page_Controller {
	public function __construct(
		private array $request,
		private array $post,
		private Closure $check_referer,
		private Closure $get_comment,
		private Closure $current_user_can,
		private Closure $edit_comment,
		private ?Closure $read_post = null
	) {}

	public function edit_form( int $comment_id, &$comment ): WP_Page_Response {
		if ( ! $comment ) {
			WP_Admin_Comment_Functions::comment_footer_die( __( 'Invalid comment ID.' ) . sprintf( ' <a href="%s">' . __( 'Go back' ) . '</a>.', 'javascript:history.go(-1)' ) );
		}

		if ( ! ($this->current_user_can)( 'edit_comment', $comment_id ) ) {
			WP_Admin_Comment_Functions::comment_footer_die( __( 'Sorry, you are not allowed to edit this comment.' ) );
		}

		if ( 'trash' === $comment->comment_approved ) {
			WP_Admin_Comment_Functions::comment_footer_die( __( 'This comment is in the Trash. Please move it out of the Trash if you want to edit it.' ) );
		}

		$comment = WP_Admin_Comment_Functions::get_comment_to_edit( $comment_id );

		return WP_Page_Response::for_view( ABSPATH . 'wp-admin/edit-form-comment.php', array() );
	}

	public function moderation_redirect( string $action, int $comment_id, $comment ): ?string {
		if ( ! $comment ) {
			return WP_Link_Template_Functions::admin_url( 'edit-comments.php?error=1' );
		}

		if ( ! ($this->current_user_can)( 'edit_comment', $comment->comment_ID ) ) {
			return WP_Link_Template_Functions::admin_url( 'edit-comments.php?error=2' );
		}

		// No need to re-approve/re-trash/re-spam a comment.
		if ( str_replace( '1', 'approve', $comment->comment_approved ) === $action ) {
			return WP_Link_Template_Functions::admin_url( 'edit-comments.php?same=' . $comment_id );
		}

		return null;
	}

	public function moderation_form( string $action, int $comment_id, &$title, &$comment, &$post_id ): WP_Page_Response {
		$formaction    = $action . 'comment';
		$nonce_action  = ( 'approve' === $action ) ? 'approve-comment_' : 'delete-comment_';
		$nonce_action .= $comment_id;

		return WP_Page_Response::for_view(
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
	}

	public function moderate( string $action, &$comment_id, &$comment ) {
		$comment_id = WP_Load_Functions::absint( $this->request['c'] );

		if ( in_array( $action, array( 'approvecomment', 'unapprovecomment' ), true ) ) {
			($this->check_referer)( 'approve-comment_' . $comment_id );
		} else {
			($this->check_referer)( 'delete-comment_' . $comment_id );
		}

		$noredir = isset( $this->request['noredir'] );

		$comment = ($this->get_comment)( $comment_id );
		if ( ! $comment ) {
			WP_Admin_Comment_Functions::comment_footer_die( __( 'Invalid comment ID.' ) . sprintf( ' <a href="%s">' . __( 'Go back' ) . '</a>.', 'edit-comments.php' ) );
		}
		if ( ! ($this->current_user_can)( 'edit_comment', $comment->comment_ID ) ) {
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

		return $redir;
	}

	public function save( &$comment_id ) {
		$comment_id      = WP_Load_Functions::absint( $this->post['comment_ID'] );
		$comment_post_id = WP_Load_Functions::absint( $this->post['comment_post_ID'] );

		($this->check_referer)( 'update-comment_' . $comment_id );

		$updated = ($this->edit_comment)();
		if ( WP_Load_Functions::is_wp_error( $updated ) ) {
			\wp_die( $updated->get_error_message() );
		}

		$post     = $this->read_post ? ($this->read_post)() : $this->post;
		$location = ( empty( $post['referredby'] ) ? "edit-comments.php?p=$comment_post_id" : $post['referredby'] ) . '#comment-' . $comment_id;

		/**
		 * Filters the URI the user is redirected to after editing a comment in the admin.
		 *
		 * @since 2.1.0
		 *
		 * @param string $location   The URI the user will be redirected to.
		 * @param int    $comment_id The ID of the comment being edited.
		 */
		$location = apply_filters( 'comment_edit_redirect', $location, $comment_id );

		return $location;
	}
}
