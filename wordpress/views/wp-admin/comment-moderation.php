<?php
/**
 * Comment moderation confirmation view.
 *
 * @package WordPress
 * @subpackage Administration
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


		?>
	<div class="wrap">

	<h1><?php echo WP_Formatting_Functions::esc_html( $title ); ?></h1>

		<?php
		switch ( $action ) {
			case 'spam':
				$caution_msg = __( 'You are about to mark the following comment as spam:' );
				$button      = _x( 'Mark as spam', 'comment' );
				break;
			case 'trash':
				$caution_msg = __( 'You are about to move the following comment to the Trash:' );
				$button      = __( 'Move to Trash' );
				break;
			case 'delete':
				$caution_msg = __( 'You are about to delete the following comment:' );
				$button      = __( 'Permanently delete comment' );
				break;
			default:
				$caution_msg = __( 'You are about to approve the following comment:' );
				$button      = __( 'Approve comment' );
				break;
		}

		if ( '0' !== $comment->comment_approved ) { // If not unapproved.
			$message = '';
			switch ( $comment->comment_approved ) {
				case '1':
					$message = __( 'This comment is currently approved.' );
					break;
				case 'spam':
					$message = __( 'This comment is currently marked as spam.' );
					break;
				case 'trash':
					$message = __( 'This comment is currently in the Trash.' );
					break;
			}
			if ( $message ) {
				WP_Functions_Functions::wp_admin_notice(
					$message,
					array(
						'type' => 'info',
						'id'   => 'message',
					)
				);
			}
		}
		WP_Functions_Functions::wp_admin_notice(
			'<strong>' . __( 'Caution:' ) . '</strong> ' . $caution_msg,
			array(
				'type' => 'warning',
				'id'   => 'message',
			)
		);
		?>

<table class="form-table comment-ays">
<tr>
	<th scope="row"><?php _e( 'Author' ); ?></th>
	<td><?php WP_Comment_Template_Functions::comment_author( $comment ); ?></td>
</tr>
		<?php if ( WP_Comment_Template_Functions::get_comment_author_email( $comment ) ) { ?>
<tr>
	<th scope="row"><?php _e( 'Email' ); ?></th>
	<td><?php WP_Comment_Template_Functions::comment_author_email( $comment ); ?></td>
</tr>
<?php } ?>
		<?php if ( WP_Comment_Template_Functions::get_comment_author_url( $comment ) ) { ?>
<tr>
	<th scope="row"><?php _e( 'URL' ); ?></th>
	<td><a href="<?php WP_Comment_Template_Functions::comment_author_url( $comment ); ?>"><?php WP_Comment_Template_Functions::comment_author_url( $comment ); ?></a></td>
</tr>
<?php } ?>
<tr>
	<th scope="row"><?php /* translators: Column name or table row header. */ _e( 'In response to' ); ?></th>
	<td>
		<?php
		$post_id = $comment->comment_post_ID;
		if ( WP_Capabilities_Functions::current_user_can( 'edit_post', $post_id ) ) {
			$post_link  = "<a href='" . WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::get_edit_post_link( $post_id ) ) . "'>";
			$post_link .= WP_Formatting_Functions::esc_html( WP_Post_Template_Functions::get_the_title( $post_id ) ) . '</a>';
		} else {
			$post_link = WP_Formatting_Functions::esc_html( WP_Post_Template_Functions::get_the_title( $post_id ) );
		}
		echo $post_link;

		if ( $comment->comment_parent ) {
			$parent      = \get_comment( $comment->comment_parent );
			$parent_link = WP_Formatting_Functions::esc_url( \get_comment_link( $parent ) );
			$name        = WP_Comment_Template_Functions::get_comment_author( $parent );
			printf(
				/* translators: %s: Comment link. */
				' | ' . __( 'In reply to %s.' ),
				'<a href="' . $parent_link . '">' . $name . '</a>'
			);
		}
		?>
	</td>
</tr>
<tr>
	<th scope="row"><?php _e( 'Submitted on' ); ?></th>
	<td>
		<?php
		$submitted = sprintf(
			/* translators: 1: Comment date, 2: Comment time. */
			__( '%1$s at %2$s' ),
			/* translators: Comment date format. See https://www.php.net/manual/datetime.format.php */
			WP_Comment_Template_Functions::get_comment_date( __( 'Y/m/d' ), $comment ),
			/* translators: Comment time format. See https://www.php.net/manual/datetime.format.php */
			WP_Comment_Template_Functions::get_comment_date( __( 'g:i a' ), $comment )
		);
		if ( 'approved' === WP_Comment_Functions::wp_get_comment_status( $comment ) && ! empty( $comment->comment_post_ID ) ) {
			echo '<a href="' . WP_Formatting_Functions::esc_url( \get_comment_link( $comment ) ) . '">' . $submitted . '</a>';
		} else {
			echo $submitted;
		}
		?>
	</td>
</tr>
<tr>
	<th scope="row"><?php /* translators: Field name in comment form. */ _ex( 'Comment', 'noun' ); ?></th>
	<td class="comment-content">
		<?php WP_Comment_Template_Functions::comment_text( $comment ); ?>
		<p class="edit-comment">
			<a href="<?php echo WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::admin_url( "comment.php?action=editcomment&c={$comment->comment_ID}" ) ); ?>"><?php esc_html_e( 'Edit' ); ?></a>
		</p>
	</td>
</tr>
</table>

<form action="comment.php" method="get" class="comment-ays-submit">
	<p>
		<?php WP_Admin_Template_Functions::submit_button( $button, 'primary', 'submit', false ); ?>
		<a href="<?php echo WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::admin_url( 'edit-comments.php' ) ); ?>" class="button-cancel"><?php esc_html_e( 'Cancel' ); ?></a>
	</p>

		<?php WP_Functions_Functions::wp_nonce_field( $nonce_action ); ?>
	<input type="hidden" name="action" value="<?php echo WP_Formatting_Functions::esc_attr( $formaction ); ?>" />
	<input type="hidden" name="c" value="<?php echo WP_Formatting_Functions::esc_attr( $comment->comment_ID ); ?>" />
	<input type="hidden" name="noredir" value="1" />
</form>

</div>
		<?php
