<?php
/**
 * Handles actions submitted to the post administration screen.
 *
 * @package WordPress
 * @subpackage Administration
 */

class WP_Admin_Post_Page_Controller {
	public function __construct( private Closure $check_referer ) {}

	public function trash( &$post_id, &$post, &$post_type_object, &$sendback ): string {
		($this->check_referer)( 'trash-post_' . $post_id );

		if ( ! $post ) {
			\wp_die( __( 'The item you are trying to move to the Trash no longer exists.' ), 410 );
		}

		if ( ! $post_type_object ) {
			\wp_die( __( 'Invalid post type.' ), 400 );
		}

		if ( ! WP_Capabilities_Functions::current_user_can( 'delete_post', $post_id ) ) {
			\wp_die( __( 'Sorry, you are not allowed to move this item to the Trash.' ), 403 );
		}

		$user_id = WP_Admin_Post_Functions::wp_check_post_lock( $post_id );
		if ( $user_id ) {
			$user = get_userdata( $user_id );
			/* translators: %s: User's display name. */
			\wp_die( sprintf( __( 'You cannot move this item to the Trash. %s is currently editing.' ), $user->display_name ), 409 );
		}

		if ( ! WP_Post_Functions::wp_trash_post( $post_id ) ) {
			\wp_die( __( 'Error in moving the item to Trash.' ), 500 );
		}

		return \add_query_arg(
			array(
				'trashed' => 1,
				'ids'     => $post_id,
			),
			$sendback
		);
	}

	public function untrash( &$post_id, &$post, &$post_type_object, &$sendback ): string {
		($this->check_referer)( 'untrash-post_' . $post_id );

		if ( ! $post ) {
			\wp_die( __( 'The item you are trying to restore from the Trash no longer exists.' ), 410 );
		}

		if ( ! $post_type_object ) {
			\wp_die( __( 'Invalid post type.' ), 400 );
		}

		if ( ! WP_Capabilities_Functions::current_user_can( 'delete_post', $post_id ) ) {
			\wp_die( __( 'Sorry, you are not allowed to restore this item from the Trash.' ), 403 );
		}

		if ( ! WP_Post_Functions::wp_untrash_post( $post_id ) ) {
			\wp_die( __( 'Error in restoring the item from Trash.' ), 500 );
		}

		$sendback = \add_query_arg(
			array(
				'untrashed' => 1,
				'ids'       => $post_id,
			),
			$sendback
		);
		return $sendback;
	}

	public function delete( &$post_id, &$post, &$post_type_object, &$sendback ): string {
		($this->check_referer)( 'delete-post_' . $post_id );

		if ( ! $post ) {
			\wp_die( __( 'This item has already been deleted.' ), 410 );
		}

		if ( ! $post_type_object ) {
			\wp_die( __( 'Invalid post type.' ), 400 );
		}

		if ( ! WP_Capabilities_Functions::current_user_can( 'delete_post', $post_id ) ) {
			\wp_die( __( 'Sorry, you are not allowed to delete this item.' ), 403 );
		}

		if ( 'attachment' === $post->post_type ) {
			$force = ( ! MEDIA_TRASH );
			if ( ! \wp_delete_attachment( $post_id, $force ) ) {
				\wp_die( __( 'Error in deleting the attachment.' ), 500 );
			}
		} else {
			if ( ! \wp_delete_post( $post_id, true ) ) {
				\wp_die( __( 'Error in deleting the item.' ), 500 );
			}
		}

		return \add_query_arg( 'deleted', 1, $sendback );
	}
}
