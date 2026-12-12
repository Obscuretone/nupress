<?php
/**
 * Comments list administration view.
 *
 * @package WordPress
 * @subpackage Administration
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>

<div class="wrap">
<h1 class="wp-heading-inline">
<?php
if ( $post_id ) {
	printf(
		/* translators: %s: Link to post. */
		__( 'Comments on &#8220;%s&#8221;' ),
		sprintf(
			'<a href="%1$s">%2$s</a>',
			WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::get_edit_post_link( $post_id ) ),
			WP_Formatting_Functions::wp_html_excerpt( WP_Admin_Template_Functions::_draft_or_post_title( $post_id ), 50, '&hellip;' )
		)
	);
} else {
	_e( 'Comments' );
}
?>
</h1>

<?php
if ( $post_id ) {
	$post_type_object = \get_post_type_object( WP_Post_Functions::get_post_type( $post_id ) );

	if ( $post_type_object ) {
		printf(
			'<a href="%1$s" class="comments-view-item-link">%2$s</a>',
			WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::get_permalink( $post_id ) ),
			WP_Formatting_Functions::esc_html( $post_type_object->labels->view_item )
		);
	}
}

if ( isset( $list_request['s'] ) && strlen( $list_request['s'] ) ) {
	echo '<span class="subtitle">';
	printf(
		/* translators: %s: Search query. */
		__( 'Search results for: %s' ),
		'<strong>' . WP_Formatting_Functions::esc_html( WP_Formatting_Functions::wp_unslash( $list_request['s'] ) ) . '</strong>'
	);
	echo '</span>';
}
?>

<hr class="wp-header-end">

<?php
if ( isset( $list_request['error'] ) ) {
	$error     = (int) $list_request['error'];
	$error_msg = '';
	switch ( $error ) {
		case 1:
			$error_msg = __( 'Invalid comment ID.' );
			break;
		case 2:
			$error_msg = __( 'Sorry, you are not allowed to edit comments on this post.' );
			break;
	}
	if ( $error_msg ) {
		WP_Functions_Functions::wp_admin_notice(
			$error_msg,
			array(
				'id'                 => 'moderated',
				'additional_classes' => array( 'error' ),
			)
		);
	}
}

if ( isset( $list_request['approved'] )
	|| isset( $list_request['deleted'] )
	|| isset( $list_request['trashed'] )
	|| isset( $list_request['untrashed'] )
	|| isset( $list_request['spammed'] )
	|| isset( $list_request['unspammed'] )
	|| isset( $list_request['same'] )
) {
	$approved  = (int) ( $list_request['approved'] ?? 0 );
	$deleted   = (int) ( $list_request['deleted'] ?? 0 );
	$trashed   = (int) ( $list_request['trashed'] ?? 0 );
	$untrashed = (int) ( $list_request['untrashed'] ?? 0 );
	$spammed   = (int) ( $list_request['spammed'] ?? 0 );
	$unspammed = (int) ( $list_request['unspammed'] ?? 0 );
	$same      = (int) ( $list_request['same'] ?? 0 );

	if ( $approved > 0 || $deleted > 0 || $trashed > 0 || $untrashed > 0 || $spammed > 0 || $unspammed > 0 || $same > 0 ) {
		if ( $approved > 0 ) {
			$messages[] = sprintf(
				/* translators: %s: Number of comments. */
				_n( '%s comment approved.', '%s comments approved.', $approved ),
				$approved
			);
		}

		if ( $spammed > 0 ) {
			$ids = $list_request['ids'] ?? 0;

			$messages[] = sprintf(
				/* translators: %s: Number of comments. */
				_n( '%s comment marked as spam.', '%s comments marked as spam.', $spammed ),
				$spammed
			) . sprintf(
				' <a href="%1$s">%2$s</a><br />',
				WP_Formatting_Functions::esc_url( WP_Functions_Functions::wp_nonce_url( "edit-comments.php?doaction=undo&action=unspam&ids=$ids", 'bulk-comments' ) ),
				__( 'Undo' )
			);
		}

		if ( $unspammed > 0 ) {
			$messages[] = sprintf(
				/* translators: %s: Number of comments. */
				_n( '%s comment restored from the spam.', '%s comments restored from the spam.', $unspammed ),
				$unspammed
			);
		}

		if ( $trashed > 0 ) {
			$ids = $list_request['ids'] ?? 0;

			$messages[] = sprintf(
				/* translators: %s: Number of comments. */
				_n( '%s comment moved to the Trash.', '%s comments moved to the Trash.', $trashed ),
				$trashed
			) . sprintf(
				' <a href="%1$s">%2$s</a><br />',
				WP_Formatting_Functions::esc_url( WP_Functions_Functions::wp_nonce_url( "edit-comments.php?doaction=undo&action=untrash&ids=$ids", 'bulk-comments' ) ),
				__( 'Undo' )
			);
		}

		if ( $untrashed > 0 ) {
			$messages[] = sprintf(
				/* translators: %s: Number of comments. */
				_n( '%s comment restored from the Trash.', '%s comments restored from the Trash.', $untrashed ),
				$untrashed
			);
		}

		if ( $deleted > 0 ) {
			$messages[] = sprintf(
				/* translators: %s: Number of comments. */
				_n( '%s comment permanently deleted.', '%s comments permanently deleted.', $deleted ),
				$deleted
			);
		}

		if ( $same > 0 ) {
			$comment = \get_comment( $same );
			if ( $comment ) {
				switch ( $comment->comment_approved ) {
					case '1':
						$messages[] = __( 'This comment is already approved.' ) . sprintf(
							' <a href="%1$s">%2$s</a>',
							WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::admin_url( "comment.php?action=editcomment&c=$same" ) ),
							__( 'Edit comment' )
						);
						break;
					case 'trash':
						$messages[] = __( 'This comment is already in the Trash.' ) . sprintf(
							' <a href="%1$s">%2$s</a>',
							WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::admin_url( 'edit-comments.php?comment_status=trash' ) ),
							__( 'View Trash' )
						);
						break;
					case 'spam':
						$messages[] = __( 'This comment is already marked as spam.' ) . sprintf(
							' <a href="%1$s">%2$s</a>',
							WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::admin_url( "comment.php?action=editcomment&c=$same" ) ),
							__( 'Edit comment' )
						);
						break;
				}
			}
		}

		WP_Functions_Functions::wp_admin_notice(
			implode( "<br />\n", $messages ),
			array(
				'id'                 => 'moderated',
				'additional_classes' => array( 'updated' ),
				'dismissible'        => true,
			)
		);
	}
}
?>

<?php $wp_list_table->views(); ?>

<form id="comments-form" method="get">

<?php $wp_list_table->search_box( __( 'Search Comments' ), 'comment' ); ?>

<?php if ( $post_id ) : ?>
<input type="hidden" name="p" value="<?php echo WP_Formatting_Functions::esc_attr( (int) $post_id ); ?>" />
<?php endif; ?>
<input type="hidden" name="comment_status" value="<?php echo WP_Formatting_Functions::esc_attr( $comment_status ); ?>" />
<input type="hidden" name="pagegen_timestamp" value="<?php echo WP_Formatting_Functions::esc_attr( WP_Functions_Functions::current_time( 'mysql', true ) ); ?>" />

<input type="hidden" name="_total" value="<?php echo WP_Formatting_Functions::esc_attr( $wp_list_table->get_pagination_arg( 'total_items' ) ); ?>" />
<input type="hidden" name="_per_page" value="<?php echo WP_Formatting_Functions::esc_attr( $wp_list_table->get_pagination_arg( 'per_page' ) ); ?>" />
<input type="hidden" name="_page" value="<?php echo WP_Formatting_Functions::esc_attr( $wp_list_table->get_pagination_arg( 'page' ) ); ?>" />

<?php if ( isset( $list_request['paged'] ) ) { ?>
	<input type="hidden" name="paged" value="<?php echo WP_Formatting_Functions::esc_attr( WP_Load_Functions::absint( $list_request['paged'] ) ); ?>" />
<?php } ?>

<?php $wp_list_table->display(); ?>
</form>
</div>

<div id="ajax-response"></div>

<?php
\wp_comment_reply( '-1', true, 'detail' );
WP_Admin_Template_Functions::wp_comment_trashnotice();
require_once ABSPATH . 'wp-admin/admin-footer.php'; ?>
