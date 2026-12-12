<?php
/**
 * Handles actions submitted to the post administration screen.
 *
 * @package WordPress
 * @subpackage Administration
 */

class WP_Admin_Post_Page_Controller {
	public function __construct( private Closure $check_referer ) {}

	public function create( &$action, &$post_type ) {
		($this->check_referer)( 'add-' . $post_type );
		return 'postajaxpost' === $action ? \edit_post() : WP_Admin_Post_Functions::write_post();
	}

	public function update_attachment( &$post_id, array &$post_data ): void {
		($this->check_referer)( 'update-post_' . $post_id );

		// Don't let these be changed.
		unset( $post_data['guid'] );
		$post_data['post_type'] = 'attachment';

		// Update the thumbnail filename.
		$newmeta          = WP_Post_Functions::wp_get_attachment_metadata( $post_id, true );
		$newmeta['thumb'] = WP_Formatting_Functions::wp_basename( $post_data['thumb'] );

		WP_Post_Functions::wp_update_attachment_metadata( $post_id, $newmeta );
	}

	public function save( &$post_id, array &$cookies ): void {
		($this->check_referer)( 'update-post_' . $post_id );

		$post_id = \edit_post();

		// Session cookie flag that the post was saved.
		if ( isset( $cookies['wp-saving-post'] ) && $cookies['wp-saving-post'] === $post_id . '-check' ) {
			WP_Page_Response::for_headers(
				cookies: array( array( 'wp-saving-post', $post_id . '-saved', time() + DAY_IN_SECONDS, ADMIN_COOKIE_PATH, COOKIE_DOMAIN, \is_ssl() ) )
			)->send();
		}
	}

	public function preview( &$post_id ) {
		($this->check_referer)( 'update-post_' . $post_id );

		return \post_preview();
	}

	public function toggle_custom_fields(): void {
		($this->check_referer)( 'toggle-custom-fields', 'toggle-custom-fields-nonce' );

		$current_user_id = WP_User_Functions::get_current_user_id();
		if ( $current_user_id ) {
			$enable_custom_fields = (bool) WP_User_Functions::get_user_meta( $current_user_id, 'enable_custom_fields', true );
			WP_User_Functions::update_user_meta( $current_user_id, 'enable_custom_fields', ! $enable_custom_fields );
		}
	}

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
